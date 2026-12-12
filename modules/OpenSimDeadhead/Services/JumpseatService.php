<?php
namespace Modules\OpenSimDeadhead\Services;
use App\Models\{Airport,User};
use Modules\OpenSimCore\Services\{TravelLedger,CapabilityRegistry};
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB,Schema,Log};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimDeadhead\Models\JumpseatTravel;
class JumpseatService
{
    public function __construct(private readonly JumpseatSchema $schema,private readonly JumpseatEligibility $eligibility,private readonly JumpseatPricing $pricing,private readonly TravelLedger $ledger){}
    public function pointsCost():int
    {
        if(!app(CapabilityRegistry::class)->resolve('pilot.points'))return 0;
        return Schema::hasTable('jetsgo_points_settings') ? max(0,(int)(DB::table('jetsgo_points_settings')->where('key','jumpseat_cost')->value('points')??15)) : 15;
    }
    public function fingerprint(array $policy):string{return hash('sha256',json_encode([$policy,$this->pointsCost()],JSON_THROW_ON_ERROR));}
    public function quote(User $pilot,string $destination):string
    {
        $policy=$this->schema->policy();if(!$policy['enabled'])$this->fail('JumpSeat travel is currently disabled.');
        $this->eligibility->assert($pilot,$destination);
        $price=$this->pricing->quote(Airport::findOrFail($this->eligibility->origin($pilot)),Airport::findOrFail($destination),$policy);
        $id=(string)Str::uuid();DB::table('jetsgo_jumpseat_quotes')->insert(['id'=>$id,'user_id'=>$pilot->id,'airline_id'=>$pilot->airline_id,'origin'=>$this->eligibility->origin($pilot),'destination'=>$destination,'amount_minor'=>$price['amount_minor'],'currency'=>$price['currency'],'pricing'=>json_encode($price,JSON_THROW_ON_ERROR),'fingerprint'=>$this->fingerprint($policy),'points_cost'=>$this->pointsCost(),'expires_at'=>now('UTC')->addMinutes(5),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);return $id;
    }
    public function confirm(User $actor,string $id):JumpseatTravel
    {
        $travel=DB::transaction(function()use($actor,$id){
            $quote=DB::table('jetsgo_jumpseat_quotes')->where('id',$id)->where('user_id',$actor->id)->lockForUpdate()->first();abort_unless($quote,404);
            if($quote->travel_id)return JumpseatTravel::where('id',$quote->travel_id)->where('user_id',$actor->id)->firstOrFail();
            if(Carbon::parse($quote->expires_at,'UTC')->lessThanOrEqualTo(now('UTC')))$this->fail('Your fare expired. Request a fresh quote.');
            $pilot=User::where('id',$actor->id)->lockForUpdate()->firstOrFail();
            $policy=$this->schema->policy();
            if(!$policy['enabled']||!hash_equals($quote->fingerprint,$this->fingerprint($policy)))$this->fail('The fare or points policy changed. Request a fresh quote.');
            if($this->eligibility->origin($pilot)!==$quote->origin||(int)$pilot->airline_id!==(int)$quote->airline_id)$this->fail('Your station or airline changed. Request a fresh quote.');
            $this->eligibility->assert($pilot,$quote->destination,true);
            $price=$this->pricing->quote(Airport::findOrFail($quote->origin),Airport::findOrFail($quote->destination),$policy);
            if((int)$quote->amount_minor!==$price['amount_minor']||json_encode($price,JSON_THROW_ON_ERROR)!==$quote->pricing)$this->fail('Airport or fare data changed. Request a fresh quote.');
            if($quote->currency!==setting('units.currency','USD'))$this->fail('The finance currency changed. Request a fresh quote.');
            $travel=JumpseatTravel::create(['quote_id'=>$quote->id,'user_id'=>$pilot->id,'airline_id'=>$pilot->airline_id,'origin'=>$quote->origin,'destination'=>$quote->destination,'amount_minor'=>$quote->amount_minor,'currency'=>$quote->currency,'pricing'=>$price,'points_cost'=>$quote->points_cost,'points_event_id'=>(string)Str::uuid(),'completed_at'=>now('UTC')]);
            $this->ledger->charge($pilot,$pilot->airline,$travel,'JumpSeat Travel','jumpseat');
            if(Carbon::parse($quote->expires_at,'UTC')->isPast())$this->fail('This fare expired. Request a fresh quote.');
            $pilot->curr_airport_id=$quote->destination;$pilot->save();
            $this->recordPoints($travel);$travel->save();
            DB::table('jetsgo_jumpseat_quotes')->where('id',$quote->id)->update(['travel_id'=>$travel->id,'updated_at'=>now('UTC')]);return $travel;
        },3);
        $this->syncPoints($travel->id);return $travel->fresh();
    }
    private function recordPoints(JumpseatTravel $travel):void
    {
        if(!app(CapabilityRegistry::class)->resolve('pilot.points')||$travel->points_recorded_at||!Schema::hasTable('jetsgo_point_spends'))return;
        DB::table('jetsgo_point_spends')->insertOrIgnore(['id'=>$travel->points_event_id,'user_id'=>$travel->user_id,'category'=>'jumpseat','subject_id'=>(string)$travel->id,'origin'=>$travel->origin,'destination'=>$travel->destination,'label'=>'JumpSeat #'.$travel->id.' · '.$travel->origin.' to '.$travel->destination,'occurred_at'=>$travel->completed_at,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
        if(!DB::table('jetsgo_point_spends')->where('id',$travel->points_event_id)->exists())throw new \RuntimeException('JumpSeat points event was not recorded.');$travel->points_recorded_at=now('UTC');
    }
    public function syncPoints(int $id):void
    {
        try{
            if(!app(CapabilityRegistry::class)->resolve('pilot.points')||!Schema::hasTable('jetsgo_point_spends'))return;
            $travel=DB::transaction(function()use($id){$t=JumpseatTravel::where('id',$id)->lockForUpdate()->firstOrFail();$this->recordPoints($t);$t->save();return $t;});
            if($travel->points_synced_at)return;
            app(CapabilityRegistry::class)->resolve('pilot.points')->syncUser((int)$travel->user_id);
            JumpseatTravel::where('id',$id)->update(['points_synced_at'=>now('UTC')]);
        }catch(\Throwable $e){Log::error('JumpSeat points pending retry',['travel_id'=>$id,'exception'=>$e]);}
    }
    public function retryPoints($event=null):void{if(!app(CapabilityRegistry::class)->resolve('pilot.points') || !$this->schema->ready())return;foreach(JumpseatTravel::whereNull('points_synced_at')->orderBy('id')->limit(100)->pluck('id') as $id)$this->syncPoints((int)$id);}
    private function fail(string $message):never{throw ValidationException::withMessages(['destination'=>$message]);}
}
