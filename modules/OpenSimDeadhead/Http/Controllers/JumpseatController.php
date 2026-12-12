<?php
namespace Modules\OpenSimDeadhead\Http\Controllers;
use App\Models\Airport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimDeadhead\Models\JumpseatTravel;
use Modules\OpenSimDeadhead\Services\{JumpseatSchema,JumpseatService,JumpseatEligibility};
class JumpseatController
{
    public function index(Request $request,JumpseatSchema $schema,JumpseatEligibility $eligibility,JumpseatService $service)
    {
        $ready=$schema->ready();$policy=$ready?$schema->policy():JumpseatSchema::DEFAULTS;$pilot=$request->user();$origin=$eligibility->origin($pilot);$blocker=$eligibility->reason($pilot);$pointsCost=$service->pointsCost();
        $request->validate(['q'=>'nullable|string|max:100','destination'=>'nullable|string|max:12']);$search=trim((string)$request->input('q',''));
        $destinations=$search!==''?$this->airportQuery($search)->where('id','!=',$origin)->orderBy('id')->paginate(20,['*'],'airports_page')->withQueryString():null;
        $history=$ready?JumpseatTravel::where('user_id',$pilot->id)->latest('id')->paginate(10,['*'],'history_page')->withQueryString():null;

        if ($request->boolean('preview_data') && $request->expectsJson()) {
            return response()->json([
                'ready' => $ready,
                'policy' => $policy,
                'pilot' => [
                    'id' => $pilot->id,
                    'name' => $pilot->name_private,
                    'ident' => $pilot->ident,
                    'home_airport' => $pilot->home_airport_id,
                    'current_airport' => $pilot->curr_airport_id ?? $pilot->home_airport_id,
                    'balance' => (float) $pilot->balance,
                ],
                'origin' => $origin,
                'blocker' => $blocker,
                'points_cost' => $pointsCost,
                'search' => $search,
                'destinations' => $destinations ? collect($destinations->items())->map(fn ($a) => [
                    'id' => $a->id,
                    'icao' => $a->id,
                    'iata' => $a->iata,
                    'name' => $a->name,
                    'location' => $a->location ?? $a->display_location,
                ])->values() : [],
                'history' => $history ? collect($history->items())->map(fn ($h) => [
                    'id' => $h->id,
                    'origin' => $h->origin,
                    'destination' => $h->destination,
                    'amount_minor' => $h->amount_minor,
                    'amount' => number_format($h->amount_minor / 100, 2),
                    'currency' => $h->currency,
                    'points_cost' => $h->points_cost,
                    'completed_at' => $h->completed_at ? \Carbon\Carbon::parse($h->completed_at)->format('d M Y H:i') : null,
                ])->values() : [],
                'csrf' => csrf_token(),
            ])->header('Cache-Control', 'private, no-store');
        }

        return view('opensimdeadhead::index',compact('ready','policy','pilot','origin','blocker','pointsCost','search','destinations','history'));
    }
    public function airports(Request $request)
    {
        $request->validate(['q'=>'nullable|string|max:100','page'=>'nullable|integer|min:1|max:1000']);$q=trim((string)$request->input('q',''));if(mb_strlen($q)<2)return response()->json(['results'=>[],'pagination'=>['more'=>false]]);
        $rows=$this->airportQuery($q)->where('id','!=',($request->user()->curr_airport_id?:$request->user()->home_airport_id))->orderBy('id')->paginate(20);
        return response()->json([
            'results'=>$rows->map(fn($a)=>[
                'id'=>$a->id,
                'icao'=>$a->id,
                'iata'=>$a->iata,
                'name'=>$a->name,
                'location'=>$a->location ?? $a->display_location,
                'text'=>$a->id.($a->iata?' / '.$a->iata:'').' · '.$a->name.($a->display_location?' · '.$a->display_location:''),
            ]),
            'pagination'=>['more'=>$rows->hasMorePages()]
        ]);
    }
    private function airportQuery(string $q){return Airport::where(function($match)use($q){foreach(['id','icao','iata','name','location'] as $key)$match->orWhere($key,'like','%'.$q.'%');});}
    public function quote(Request $request,JumpseatSchema $schema,JumpseatService $service)
    {
        abort_unless($schema->ready(),503,'JumpSeat is awaiting installation by the airline.');$data=$request->validate(['destination'=>'required|string|max:12']);
        $destination = strtoupper(trim($data['destination']));
        $quoteId = $service->quote($request->user(), $destination);

        if ($request->boolean('preview_data') || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'quote_id' => $quoteId,
                'review_url' => route('opensimdeadhead.review', ['quote' => $quoteId]),
                'preview_url' => '/explore-preview/?page=jumpseat&quote=' . $quoteId,
            ]);
        }

        return redirect()->route('opensimdeadhead.review',['quote'=>$quoteId]);
    }
    public function review(Request $request,string $quote,JumpseatSchema $schema)
    {
        abort_unless($schema->ready(),503);$quoteRow=DB::table('jetsgo_jumpseat_quotes')->where('id',$quote)->where('user_id',$request->user()->id)->first();abort_unless($quoteRow,404);
        $pricing=json_decode($quoteRow->pricing,true,512,JSON_THROW_ON_ERROR);$expired=\Carbon\Carbon::parse($quoteRow->expires_at,'UTC')->lessThanOrEqualTo(now('UTC'));

        if ($request->boolean('preview_data') && $request->expectsJson()) {
            return response()->json([
                'quote' => [
                    'id' => $quoteRow->id,
                    'origin' => $quoteRow->origin,
                    'destination' => $quoteRow->destination,
                    'amount_minor' => (int) $quoteRow->amount_minor,
                    'amount' => number_format($quoteRow->amount_minor / 100, 2),
                    'currency' => $quoteRow->currency,
                    'points_cost' => (int) $quoteRow->points_cost,
                    'expires_at' => $quoteRow->expires_at,
                    'expired' => $expired,
                    'pricing' => $pricing,
                ],
                'csrf' => csrf_token(),
            ])->header('Cache-Control', 'private, no-store');
        }

        return view('opensimdeadhead::review',['quote'=>$quoteRow,'pricing'=>$pricing,'expired'=>$expired]);
    }
    public function confirm(Request $request,string $quote,JumpseatSchema $schema,JumpseatService $service)
    {
        abort_unless($schema->ready(),503);$request->validate(['confirmed'=>'accepted']);$travel=$service->confirm($request->user(),$quote);

        if ($request->boolean('preview_data') || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'You are now at '.$travel->destination.'. JumpSeat receipt #'.$travel->id.'.',
                'travel' => [
                    'id' => $travel->id,
                    'origin' => $travel->origin,
                    'destination' => $travel->destination,
                    'amount_minor' => $travel->amount_minor,
                    'currency' => $travel->currency,
                    'completed_at' => $travel->completed_at,
                ],
            ]);
        }

        flash()->success('You are now at '.$travel->destination.'. JumpSeat receipt #'.$travel->id.'.');return redirect()->route('opensimdeadhead.index');
    }
    public function admin(JumpseatSchema $schema)
    {
        $ready=$schema->ready();$policy=$ready?$schema->policy():JumpseatSchema::DEFAULTS;$history=$ready?JumpseatTravel::with('pilot')->latest('id')->paginate(25):null;$pending=$ready?JumpseatTravel::whereNotNull('points_recorded_at')->whereNull('points_synced_at')->count():0;
        return view('opensimdeadhead::admin',compact('ready','policy','history','pending'));
    }
    public function install(JumpseatSchema $schema){$schema->install();flash()->success('JumpSeat settings, fare quotes and travel ledger are installed.');return redirect()->route('opensimdeadhead.admin.index');}
    public function settings(Request $request,JumpseatSchema $schema)
    {
        abort_unless($schema->ready(),503);$data=$request->validate(['enabled'=>'nullable|boolean','mode'=>'required|in:distance,fixed,free','rate'=>'required|numeric|min:0|max:10000','unit'=>'required|in:nmi,km,mi,m','fixed'=>'required|numeric|min:0|max:100000000','discount'=>'required|numeric|min:0|max:100']);
        $data['enabled']=$request->boolean('enabled');$data['rate']=(string)$data['rate'];$data['fixed']=(string)$data['fixed'];$data['discount']=(float)$data['discount'];
        DB::table('jetsgo_jumpseat_settings')->where('key','policy')->update(['value'=>json_encode($data,JSON_THROW_ON_ERROR),'updated_at'=>now('UTC')]);flash()->success('JumpSeat policy saved. Unconfirmed quotes must be requested again.');return redirect()->route('opensimdeadhead.admin.index');
    }
    public function retry(JumpseatService $service){$service->retryPoints();flash()->success('Pending JumpSeat points checked. Failures remain queued for hourly retry.');return redirect()->route('opensimdeadhead.admin.index');}
}
