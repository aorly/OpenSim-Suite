<?php
namespace Modules\OpenSimLoadsheet\Http\Controllers;

use Illuminate\Http\Request;
use Modules\OpenSimCore\Services\{PilotBookings, CapabilityRegistry};
use Modules\OpenSimLoadsheet\Services\LoadService;

class LoadsheetController
{
    public function index(Request $request, PilotBookings $bookings, LoadService $loads, CapabilityRegistry $registry)
    {
        $pilot = auth()->id();
        $bids = $bookings->available($pilot);
        $bid = $bids->firstWhere('id', $request->integer('bid')) ?? $bids->first();
        return view('opensimloadsheet::index', [
            'bids'=>$bids, 'selected'=>$bid?->id, 'history'=>$loads->history($pilot),
            'gates'=>$registry->resolve('ground.gates')?->forPilot($pilot),
        ]);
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
