<?php
namespace Modules\OpenSimDeadhead\Services;
use App\Models\{Airport,User};
use Modules\OpenSimCore\Services\{TravelLedger,CapabilityRegistry};
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB,Log};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimDeadhead\Models\JumpseatTravel;
class JumpseatService
{
    public function __construct(private readonly JumpseatSchema $schema,private readonly JumpseatEligibility $eligibility,private readonly JumpseatPricing $pricing,private readonly TravelLedger $ledger){}
    public function pointsCost():int
    {
        return app(CapabilityRegistry::class)->resolve('points.travel')?->jumpseatCost() ?? 0;
    }
    public function fingerprint(array $policy):string{return hash('sha256',json_encode([$policy,$this->pointsCost()],JSON_THROW_ON_ERROR));}
    public function quote(User $pilot,string $destination):string
    {
        $policy=$this->schema->policy();if(!$policy['enabled'])$this->fail('JumpSeat travel is currently disabled.');
        $destination=strtoupper(trim($destination));
        $target=$this->eligibility->assert($pilot,$destination);
        $price=$this->pricing->quote(Airport::findOrFail($this->eligibility->origin($pilot)),$target,$policy);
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
            $target=$this->eligibility->assert($pilot,$quote->destination,true);
            $price=$this->pricing->quote(Airport::findOrFail($quote->origin),$target,$policy);
            if((int)$quote->amount_minor!==$price['amount_minor']||json_encode($price,JSON_THROW_ON_ERROR)!==$quote->pricing)$this->fail('Airport or fare data changed. Request a fresh quote.');
            if($quote->currency!==setting('units.currency','USD'))$this->fail('The finance currency changed. Request a fresh quote.');
            if (!$target->exists) {
                $saved=app(CapabilityRegistry::class)->resolve('flight.airports')->persist($target->id,'destination');
                if (abs($saved->lat-$target->lat)>0.0001 || abs($saved->lon-$target->lon)>0.0001) {
                    $this->fail('Destination coordinates changed. Request a fresh quote.');
                }
            }
            $travel=JumpseatTravel::create(['quote_id'=>$quote->id,'user_id'=>$pilot->id,'airline_id'=>$pilot->airline_id,'origin'=>$quote->origin,'destination'=>$quote->destination,'amount_minor'=>$quote->amount_minor,'currency'=>$quote->currency,'pricing'=>$price,'points_cost'=>$quote->points_cost,'points_event_id'=>(string)Str::uuid(),'completed_at'=>now('UTC')]);
            $this->ledger->charge($pilot,$pilot->airline,$travel,'JumpSeat Travel','jumpseat');
            if(Carbon::parse($quote->expires_at,'UTC')->isPast())$this->fail('This fare expired. Request a fresh quote.');
            $pilot->curr_airport_id=$quote->destination;$pilot->save();
            $this->recordPoints($travel);$travel->save();
            DB::table('jetsgo_jumpseat_quotes')->where('id',$quote->id)->update(['travel_id'=>$travel->id,'updated_at'=>now('UTC')]);return $travel;
        },3);
        $this->syncPoints($travel->id);return $travel->fresh();
    }
    private function recordPoints(JumpseatTravel $row): void
    {
        $points = app(CapabilityRegistry::class)->resolve('points.travel');
        if (!$points || $row->points_recorded_at) return;
        $points->record($row->points_event_id, (int) $row->user_id, 'jumpseat',
            (string) $row->id, $row->origin, $row->destination,
            'JumpSeat #'.$row->id.' · '.$row->origin.' to '.$row->destination, Carbon::parse($row->completed_at, 'UTC'));
        $row->points_recorded_at = now('UTC');
    }

    public function syncPoints(int $id): void
    {
        try {
            $points = app(CapabilityRegistry::class)->resolve('points.travel');
            if (!$points) return;
            $row = JumpseatTravel::findOrFail($id);
            if (!$row->points_recorded_at || $row->points_synced_at) return;
            if ($points->sync((int) $row->user_id)) {
                JumpseatTravel::whereKey($id)->update(['points_synced_at'=>now('UTC')]);
            }
        } catch (\Throwable $error) {
            Log::error('Deadhead points pending retry', ['id'=>$id, 'exception'=>$error]);
        }
    }

    public function retryPoints($event = null): void
    {
        if (!app(CapabilityRegistry::class)->resolve('points.travel')) return;
        app(\Modules\OpenSimCore\Services\CronMonitor::class)->track('jumpseat', function () {
            if (!$this->schema->ready()) return 'Run the travel migrations.';
            $pending = JumpseatTravel::whereNotNull('points_recorded_at')->whereNull('points_synced_at');
            $ids = (clone $pending)->orderBy('id')->limit(100)->pluck('id');
            foreach ($ids as $id) $this->syncPoints((int)$id);
            return $pending->whereIn('id',$ids)->exists() ? 'Some receipts still need points reconciliation.' : null;
        });
    }

    private function fail(string $message):never{throw ValidationException::withMessages(['destination'=>$message]);}
}
