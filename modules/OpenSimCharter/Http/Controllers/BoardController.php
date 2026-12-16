<?php
namespace Modules\OpenSimCharter\Http\Controllers;

use Modules\OpenSimCharter\Models\CharterRequest;
use Modules\OpenSimCharter\Services\CharterBooking;

class BoardController
{
    public function index()
    {
        $request=request();
        $request->validate(['from'=>'nullable|string|max:5','q'=>'nullable|string|max:64']);
        $from=strtoupper(trim((string)$request->input('from')));
        $query=trim((string)$request->input('q'));
        $station=auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id;
        $board=CharterRequest::open()->with('aircraft.subfleet.fares');
        if ($from!=='') $board->where('dpt_airport_id',$from);
        if ($query!=='') {
            $like='%'.$query.'%';
            $board->where(fn($q)=>$q->where('title','like',$like)
                ->orWhere('dpt_airport_id','like',$like)->orWhere('arr_airport_id','like',$like)
                ->orWhereHas('aircraft',fn($a)=>$a->where(fn($fields)=>
                    $fields->where('registration','like',$like)->orWhere('icao','like',$like))));
        }
        $mapView=$request->query('view')==='map';
        $missions=$board->orderBy('expires_at')->orderBy('id')->paginate(18)->withQueryString();
        $coordinates=[];
        if ($mapView) {
            $codes=$missions->getCollection()->flatMap(fn($item)=>[$item->dpt_airport_id,$item->arr_airport_id])->unique();
            foreach (\App\Models\Airport::whereIn('id',$codes)->get(['id','lat','lon']) as $airport) {
                if (is_numeric($airport->lat) && is_numeric($airport->lon)
                    && abs($airport->lat)<=90 && abs($airport->lon)<=180) {
                    $coordinates[$airport->id]=[(float)$airport->lat,(float)$airport->lon];
                }
            }
        }
        return view('opensimcharter::board',[
            'from'=>$from,'query'=>$query,'station'=>$station,
            'missions'=>$missions,'mapView'=>$mapView,'coordinates'=>$coordinates,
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
