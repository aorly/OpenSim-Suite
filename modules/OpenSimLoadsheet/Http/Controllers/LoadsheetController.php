<?php
namespace Modules\OpenSimLoadsheet\Http\Controllers;

use Illuminate\Http\Request;
use Modules\OpenSimCore\Services\{PilotBookings, CapabilityRegistry};
use Modules\OpenSimLoadsheet\Services\LoadService;

use Modules\OpenSimLoadsheet\Services\{LoadSimulation, CargoGeneratorService};
use App\Models\{Aircraft, Flight};

class LoadsheetController
{
    public function index(Request $request, PilotBookings $bookings, LoadService $loads, CapabilityRegistry $registry)
    {
        $pilot = auth()->id();
        $bids = $bookings->available($pilot);
        $bid = $bids->firstWhere('id', $request->integer('bid')) ?? $bids->first();
        $profiles = CargoGeneratorService::PROFILES;
        $profile = (string) $request->string('profile');
        $operation = $request->input('operation') === 'H' ? 'H' : 'C';
        $assigned = $bid?->aircraft && (!$bid->flight->user_id || $bid->flight->route_code==='FREE');
        $simulation = app(LoadSimulation::class);
        $sample = $assigned
            ? $simulation->make($bid->aircraft,$bid->flight->flight_type,$bid->flight)
            : $simulation->make(null,$operation,null,(string) \Illuminate\Support\Str::uuid(),$profile);
        return view('opensimloadsheet::index', [
            'sample'=>$sample,'assigned'=>$assigned,'profiles'=>$profiles,'profile'=>$profile,
            'operation'=>$operation,'current'=>$bid,'bids'=>$bids, 'selected'=>$bid?->id, 'history'=>$loads->history($pilot),
            'gates'=>$registry->resolve('ground.gates')?->forPilot($pilot),
        ]);
    }

    public function preview(Request $request, LoadSimulation $simulation)
    {
        $data = $request->validate([
            'aircraft_id'=>'required|integer','flight_id'=>'nullable|string|max:36',
            'flight_type'=>'required_without:flight_id|in:C,H,P,K',
            'request_key'=>'required_without:flight_id|uuid',
        ]);
        $aircraft = Aircraft::findOrFail($data['aircraft_id']);
        $flight = isset($data['flight_id']) ? Flight::findOrFail($data['flight_id']) : null;
        if ($flight) abort_unless(($flight->visible && !$flight->user_id) ||
            ($flight->route_code==='FREE' && $flight->user_id==auth()->id()),404);
        $load = $simulation->make($aircraft,$flight?->flight_type ?? $data['flight_type'],$flight,$data['request_key'] ?? '');
        return response()->view('opensimloadsheet::summary',compact('load'))->header('Cache-Control','private, no-store');
    }

    public function store(Request $request, LoadService $loads)
    {
        $data = $request->validate([
            'bid'=>'required|integer','action'=>'required|in:calculate,save',
            'pax_count'=>'required|integer|between:0,1500','bag_count'=>'required|integer|between:0,5000',
            'cargo_kg'=>'required|integer|between:0,500000','fuel_kg'=>'required|integer|between:0,500000',
            'pax_weight_kg'=>'required|integer|between:1,500','bag_weight_kg'=>'required|integer|between:0,500',
        ]);
        $result = $loads->plan(auth()->id(),$data['bid'],$data,$data['action']==='save');
        return redirect()->route('loadsheet.index',['bid'=>$data['bid']])->withInput($data)
            ->with('load_result',$result)->with('message',$data['action']==='save' ? 'Manifest saved.' : 'Preview only.');
    }
}
