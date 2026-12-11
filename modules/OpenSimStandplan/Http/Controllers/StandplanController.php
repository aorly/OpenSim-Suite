<?php
namespace Modules\OpenSimStandplan\Http\Controllers;

use App\Models\Airport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimCore\Services\PilotBookings;
use Modules\OpenSimStandplan\Models\AirportGate;
use Modules\OpenSimStandplan\Services\GateService;

class StandplanController
{
    public function index(PilotBookings $bookings, GateService $gates)
    {
        return view('opensimstandplan::index', [
            'bids'=>$bookings->available(auth()->id()), 'assignments'=>$gates->forPilot(auth()->id()),
        ]);
    }

    public function store(Request $request, GateService $gates)
    {
        $data = $request->validate(['bid'=>'required|integer','action'=>'required|in:assign,release']);
        $gates->assign(auth()->id(),$data['bid'],$data['action']==='release');
        return redirect()->route('standplan.index');
    }

    public function manage()
    {
        return view('opensimstandplan::manage',['gates'=>AirportGate::orderBy('airport_id')->orderBy('gate_number')->paginate(40)]);
    }

    public function configure(Request $request)
    {
        $data = $request->validate([
            'airport_id'=>'required|string|max:5|exists:airports,id', 'gate_number'=>'required|string|max:50',
            'allowed_sizes'=>'required|in:all,turboprop,narrowbody,widebody','is_active'=>'required|boolean',
        ]);
        DB::transaction(function () use ($data) {
            $airport = Airport::lockForUpdate()->findOrFail($data['airport_id']);
            AirportGate::updateOrCreate(['airport_id'=>$airport->id,'gate_number'=>strtoupper(trim($data['gate_number']))],
                ['allowed_sizes'=>$data['allowed_sizes'],'is_active'=>$data['is_active']]);
        });
        return redirect()->route('standplan.manage');
    }
}
