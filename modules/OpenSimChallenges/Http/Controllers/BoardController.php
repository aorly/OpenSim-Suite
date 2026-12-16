<?php
namespace Modules\OpenSimChallenges\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\OpenSimChallenges\Services\ChallengeService;

use Modules\OpenSimChallenges\Services\TourLegs;

class BoardController
{
    public function index(Request $request)
    {
        $pilot=$request->user()->id;
        $now=now('UTC');
        $entries=DB::table('event_registrations')->where('user_id',$pilot)->get()->keyBy('event_id');
        $query=DB::table('event_challenges')->where('is_public',true)->where('status','active')->where('end_date','>=',$now);
        $counts=[
            'all'=>(clone $query)->count(),
            'mine'=>(clone $query)->whereIn('id',$entries->keys())->count(),
            'upcoming'=>(clone $query)->where('start_date','>',$now)->count(),
        ];
        $tab=$request->query('view','all');
        if(!in_array($tab,['all','mine','upcoming'],true)) $tab='all';
        if($tab==='mine') $query->whereIn('id',$entries->keys());
        if($tab==='upcoming') $query->where('start_date','>',$now);
        if($request->integer('event')) $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END',[$request->integer('event')]);
        $events=$query->orderBy('start_date')->orderBy('id')->paginate(12)->withQueryString();
        $legs=DB::table('event_legs')->whereIn('event_id',$events->pluck('id'))->orderBy('leg_number')->get()->groupBy('event_id');
        return view('opensimchallenges::index',compact('events','legs','entries','counts','tab','now'));
    }

    public function submit(Request $request,ChallengeService $service)
    {
        $id=$request->validate(['event'=>'required|integer'])['event'];
        $service->join($id,$request->user()->id);
        $service->refresh($request->user()->id);
        return back()->with('status','Registration and progress updated.');
    }

    public function admin(Request $request,TourLegs $legs)
    {
        $events=DB::table('event_challenges')->orderByDesc('id')->paginate(20);
        $totals=DB::table('event_registrations')->selectRaw('event_id,count(*) as total')->groupBy('event_id')->pluck('total','event_id');
        $source=$request->integer('edit') ?: $request->integer('copy');
        $item=$source ? DB::table('event_challenges')->find($source) : null;
        abort_if($source && !$item,404);
        $editing=$item && $request->integer('edit');
        $locked=$editing && ($totals->get($source) || !in_array($item->status,['draft','active'],true));
        $rows=$item ? $legs->read($source) : [];
        $awards=\App\Models\Award::orderBy('name')->pluck('name','id');
        return view('opensimchallenges::admin',compact('events','totals','item','editing','locked','rows','awards'));
    }

    public function preview(Request $request,TourLegs $legs)
    {
        $request->validate(['csv'=>'required|file|max:1024']);
        $file=fopen($request->file('csv')->getRealPath(),'rb');
        try { return response()->json(['legs'=>$legs->parse($file)]); }
        finally { fclose($file); }
    }

    public function export(TourLegs $legs,?int $id=null)
    {
        $rows=$id===null ? [] : $legs->read($id);
        abort_if($id!==null && !$rows,404);
        return response()->streamDownload(function () use ($legs,$rows) {
            $legs->write(fopen('php://output','wb'),$rows);
        },$id ? "tour-$id-legs.csv" : 'tour-template.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    public function art(string $name)
    {
        $path=storage_path('app/opensim/challenges/'.$name);
        abort_unless(is_file($path),404);
        return response()->file($path,['Cache-Control'=>'private, max-age=86400','X-Content-Type-Options'=>'nosniff']);
    }

    private function images(Request $request): array
    {
        $rules=[];
        foreach (['banner','badge_image'] as $name) {
            $rules[$name.'_file']='nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096';
            $rules[$name.'_url']=['nullable','string','max:255',function ($key,$url,$fail) {
                if (str_starts_with($url,url('/challenges/art').'/') && preg_match('~/[a-f0-9]{64}\.(jpg|png|webp)$~D',$url)) return;
                if (!filter_var($url,FILTER_VALIDATE_URL) || !str_starts_with($url,'https://')) $fail('Use an HTTPS image URL or upload an image.');
            }];
        }
        $request->validate($rules);
        $out=[];
        foreach (['banner','badge_image'] as $name) {
            $key=$name.'_url';
            if ($request->has($key)) $out[$key]=$request->input($key);
            if ($file=$request->file($name.'_file')) {
                $filename=hash_file('sha256',$file->getRealPath()).'.'.$file->extension();
                $folder=storage_path('app/opensim/challenges');
                if (!is_file($folder.'/'.$filename)) $file->move($folder,$filename);
                $out[$key]=route('opensimchallenges.art',$filename);
            }
        }
        return $out;
    }

    public function artwork(Request $request)
    {
        $id=$request->validate(['event'=>'required|integer|exists:event_challenges,id'])['event'];
        DB::table('event_challenges')->where('id',$id)->update($this->images($request)+['updated_at'=>now()]);
        return back()->with('status','Challenge artwork updated.');
    }

    public function save(Request $request,TourLegs $legs)
    {
        $data=$request->validate(['title'=>'required|string|max:150','description'=>'nullable|string|max:4000',
            'type'=>'required|in:tour,group_flight,target_hours,target_flights',
            'target_value'=>'nullable|required_if:type,target_hours,target_flights|integer|min:1|max:10000',
            'route'=>'nullable|string|max:500','legs'=>'nullable|string|max:2000000',
            'award_id'=>'nullable|integer|exists:awards,id','event'=>'nullable|integer|min:1',
            'status'=>'sometimes|in:draft,active','route_code'=>'nullable|alpha_dash:ascii|max:10',

            'start_date'=>'required|date_format:Y-m-d\TH:i','end_date'=>'required|date_format:Y-m-d\TH:i|after:start_date']);
        $rows=[];
        if (in_array($data['type'],['tour','group_flight'],true)) {
            if ($request->filled('legs')) {
                $rows=json_decode($data['legs'],true,8);
            } else {
                $stations=preg_split('/[\s,>\-]+/',trim($data['route']??''),-1,PREG_SPLIT_NO_EMPTY);
                for ($i=1;$i<count($stations);$i++) $rows[]=['dpt_airport_id'=>$stations[$i-1],'arr_airport_id'=>$stations[$i]];
            }
            $rows=$legs->validate($rows,$data['type']==='group_flight');
            $data['target_value']=count($rows);
        }
        $data+=$this->images($request);
        $id=$data['event']??null;
        unset($data['route'],$data['legs'],$data['event']);
        $data['route_code']=strtoupper($data['route_code']??'EVNT');
        $data['status']??='active';
        foreach (['start_date','end_date'] as $date) $data[$date]=str_replace('T',' ',$data[$date]).':00';
        DB::transaction(function () use ($data,$rows,$request,$id) {
            if ($id) {
                $query=DB::table('event_challenges')->where('id',$id);
                $event=$query->lockForUpdate()->first();
                if (!$event || !in_array($event->status,['draft','active'],true)
                    || DB::table('event_registrations')->where('event_id',$id)->exists())
                    throw ValidationException::withMessages(['event'=>'This challenge is locked. Copy it to start a new edition.']);
                $query->update($data+['updated_at'=>now()]);
                DB::table('event_legs')->where('event_id',$id)->delete();
            } else {
                $id=DB::table('event_challenges')->insertGetId($data+['created_by_user_id'=>$request->user()->id,
                    'slug'=>Str::uuid()->toString(),'created_at'=>now(),'updated_at'=>now()]);
            }
            foreach ($rows as $i=>$row) DB::table('event_legs')->insert($row+[
                'event_id'=>$id,'leg_number'=>$i+1,'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
        return redirect()->route('opensimchallenges.admin.index')->with('status',$data['status']==='draft'?'Draft saved.':'Challenge published.');
    }

    public function archive(Request $request)
    {
        DB::table('event_challenges')->where('id',$request->validate(['event'=>'required|integer'])['event'])
            ->update(['status'=>'archived','updated_at'=>now()]);
        return back()->with('status','Challenge archived.');
    }
}
