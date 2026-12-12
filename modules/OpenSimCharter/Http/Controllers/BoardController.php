<?php
namespace Modules\OpenSimCharter\Http\Controllers;

use Modules\OpenSimCharter\Models\CharterRequest;
use Modules\OpenSimCharter\Services\CharterBooking;

class BoardController
{
    public function index()
    {
        return view('opensimcharter::board',[
            'missions'=>CharterRequest::open()->with('aircraft.subfleet.fares')->orderBy('expires_at')->paginate(18),
            'mine'=>CharterRequest::where('accepted_by_user_id',auth()->id())->whereIn('status',['accepted','flying'])->get(),
        ]);
    }

    public function show(int $id)
    {
        $mission=CharterRequest::where(fn($q)=>$q->open()->orWhere('accepted_by_user_id',auth()->id()))->findOrFail($id);
        return view('opensimcharter::show',compact('mission'));
    }

    public function accept(int $id, CharterBooking $booking)
    {
        $booking->accept(auth()->user(),$id);
        return redirect()->route('frontend.flights.bids');
    }

    public function cancel(int $id, CharterBooking $booking)
    {
        $booking->cancel(auth()->user(),$id);
        return redirect()->route('opensimcharter.index');
    }
}
