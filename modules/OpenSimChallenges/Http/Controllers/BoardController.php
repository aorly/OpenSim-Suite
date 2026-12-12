<?php
namespace Modules\OpenSimChallenges\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimChallenges\Services\ChallengeService;

class BoardController
{
    public function index(Request $request)
    {
        $pilot=$request->user()->id;
        $events=DB::table('event_challenges')->where('is_public',true)->where('status','active')
            ->where('end_date','>=',now('UTC'))->orderBy('start_date')->paginate(20);
        $legs=DB::table('event_legs')->whereIn('event_id',$events->pluck('id'))->orderBy('leg_number')->get()->groupBy('event_id');
        $entries=DB::table('event_registrations')->where('user_id',$pilot)->get()->keyBy('event_id');
        return view('opensimchallenges::index',compact('events','legs','entries'));
    }

    public function submit(Request $request,ChallengeService $service)
    {
        $id=$request->validate(['event'=>'required|integer'])['event'];
        $service->join($id,$request->user()->id);
        $service->refresh($request->user()->id);
        return back()->with('status','Registration and progress updated.');
    }

    public function admin()
    {
        $events=DB::table('event_challenges')->orderByDesc('id')->paginate(20);
        $totals=DB::table('event_registrations')->selectRaw('event_id,count(*) as total')->groupBy('event_id')->pluck('total','event_id');
        return view('opensimchallenges::admin',compact('events','totals'));
    }

    public function save(Request $request)
    {
        $data=$request->validate(['title'=>'required|string|max:150','description'=>'nullable|string|max:4000',
            'type'=>'required|in:tour,group_flight,target_hours,target_flights',
            'target_value'=>'nullable|required_if:type,target_hours,target_flights|integer|min:1|max:10000',
            'route'=>'nullable|required_if:type,tour,group_flight|string|max:500',
            'award_id'=>'nullable|integer|exists:awards,id',
            'start_date'=>'required|date_format:Y-m-d\TH:i','end_date'=>'required|date_format:Y-m-d\TH:i|after:start_date']);
        $stations=[];
        if (in_array($data['type'],['tour','group_flight'],true)) {
            $stations=preg_split('/[\s,>-]+/',strtoupper(trim($data['route'])), -1,PREG_SPLIT_NO_EMPTY);
            if (count($stations)<2 || count($stations)>100 || ($data['type']==='group_flight' && count($stations)!==2))
                throw ValidationException::withMessages(['route'=>'Enter at least two airports. Group flights use exactly two.']);
            foreach ($stations as $i=>$station) {
                if (!preg_match('/^[A-Z0-9]{3,4}$/D',$station) || ($stations[$i-1]??null)===$station || !\App\Models\Airport::find($station))
                    throw ValidationException::withMessages(['route'=>'Check the airport codes and remove consecutive duplicates.']);
            }
        }
        unset($data['route']);
        $data['target_value']=$stations?count($stations)-1:$data['target_value'];
        foreach (['start_date','end_date'] as $date) $data[$date]=str_replace('T',' ',$data[$date]).':00';
        DB::transaction(function () use ($data,$stations,$request) {
            $id=DB::table('event_challenges')->insertGetId($data+['created_by_user_id'=>$request->user()->id,
                'slug'=>Str::uuid()->toString(),'created_at'=>now(),'updated_at'=>now()]);
            for ($i=1;$i<count($stations);$i++) DB::table('event_legs')->insert([
                'event_id'=>$id,'leg_number'=>$i,'dpt_airport_id'=>$stations[$i-1],'arr_airport_id'=>$stations[$i],
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
        return back()->with('status','Challenge published.');
    }

    public function archive(Request $request)
    {
        DB::table('event_challenges')->where('id',$request->validate(['event'=>'required|integer'])['event'])
            ->update(['status'=>'archived','updated_at'=>now()]);
        return back()->with('status','Challenge archived.');
    }
}
