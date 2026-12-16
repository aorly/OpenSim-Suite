<?php
namespace Modules\OpenSimDispatch\Http\Controllers;

use Illuminate\Http\Request;

final class PreviousDispatchController
{
    public function index(Request $request)
    {
        $values = $request->only(['dpt_airport_id','arr_airport_id','flight_type','aircraft_id']);
        foreach (['dep_icao'=>'dpt_airport_id','arr_icao'=>'arr_airport_id'] as $old=>$key) {
            if (!isset($values[$key]) && $request->filled($old)) $values[$key]=$request->input($old);
        }
        return redirect()->route('opensimdispatch.index', $values);
    }

    public function store(Request $request)
    {
        return $this->index($request)->withInput($request->only([
            'dpt_airport_id','arr_airport_id','alt_airport_id','aircraft_id','flight_type','route','notes',
        ]));
    }

    public function calculate(Request $request, DispatchController $dispatch)
    {
        $request->merge(['from'=>$request->input('dpt_airport_id'), 'to'=>$request->input('arr_airport_id')]);
        return $dispatch->preview($request);
    }
}
