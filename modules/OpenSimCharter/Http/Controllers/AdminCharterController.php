<?php
namespace Modules\OpenSimCharter\Http\Controllers;
use App\Contracts\Controller;
use Modules\OpenSimCharter\Services\RunwayCsv;
use App\Models\Aircraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimCharter\Models\CharterRequest;
use Modules\OpenSimCharter\Services\{CharterPolicyService,CharterManagementService,CharterGeneratorService,CharterRunwayService,CharterRangeService};
class AdminCharterController extends Controller
{
    public function __construct(private readonly CharterPolicyService $policies){}
    public function runways(Request $request)
    {
        $request->validate(['airport'=>'nullable|alpha_num|max:4']);
        $airport=strtoupper((string)$request->input('airport'));
        return view('opensimcharter::admin.runways',[
            'airport'=>$airport,
            'rows'=>DB::table('opensim_charter_runways')->when($airport!=='',fn($q)=>$q->where('airport_id','like',$airport.'%'))
                ->when($request->boolean('review'),fn($q)=>$q->where('surface','UNKNOWN'))
                ->orderBy('airport_id')->orderBy('designator')->paginate(40)->withQueryString(),
        ]);
    }

    public function importRunways(Request $request,RunwayCsv $csv)
    {
        $this->ready();
        $request->validate(['runways'=>'required|file|max:8192']);
        $result=$csv->import($request->file('runways')->getRealPath(),$request->user()->id,[],$request->boolean('directory'));
        return back()->with('success',sprintf(
            '%d airport coordinates processed. %d added for review. Skipped %d existing or repeated directions, %d unknown airports and %d invalid rows.',
            $result['coordinates'],$result['added'],$result['existing'],$result['unmatched'],$result['invalid']
        ));
    }

    public function saveRunway(Request $request)
    {
        $request->merge(['airport_id'=>strtoupper(trim((string)$request->input('airport_id'))),
            'designator'=>strtoupper(trim((string)$request->input('designator')))]);
        $values=$request->validate([
            'airport_id'=>'required|alpha_num|size:4|exists:airports,id',
            'designator'=>'required|regex:/^[A-Z0-9]{1,8}$/D',
            'length_m'=>'required|integer|between:1,10000',
            'width_m'=>'required|integer|between:1,300',
            'tora_m'=>'nullable|integer|min:0|lte:length_m',
            'lda_m'=>'nullable|integer|min:0|lte:length_m',
            'surface'=>'required|in:PAVED,UNPAVED','closed'=>'required|boolean',
        ]);
        DB::transaction(function () use ($values,$request) {
            $key=collect($values)->only(['airport_id','designator'])->all();
            $before=DB::table('opensim_charter_runways')->where($key)->lockForUpdate()->first();
            DB::table('opensim_charter_runways')->updateOrInsert($key,$values+[
                'created_at'=>$before->created_at ?? now(),'updated_at'=>now(),
            ]);
            $this->policies->audit($request->user()->id,'runway.saved',implode('/',$key),$before,$values);
        });
        return back()->with('success','Runway saved.');
    }

    private function ready():void{abort_unless($this->policies->ready(),503,'Install charter management tables from the manager overview.');}
    public function index(Request $request)
    {
        $v=$request->validate(['status'=>'nullable|in:open,accepted,flying,completed,cancelled','q'=>'nullable|string|max:100']);
        $query=CharterRequest::with('aircraft.subfleet','pilot');
        if(($v['status']??null)==='open')$query->open();elseif(!empty($v['status']))$query->where('status',$v['status']);
        if(!empty($v['q']))$query->where(fn($q)=>$q->where('title','like','%'.$v['q'].'%')->orWhere('dpt_airport_id','like','%'.$v['q'].'%')->orWhere('arr_airport_id','like','%'.$v['q'].'%'));
        $missions=$query->orderByDesc('created_at')->paginate(20)->withQueryString();$counts=CharterRequest::selectRaw('status,COUNT(*) AS total')->groupBy('status')->pluck('total','status');$counts['open']=CharterRequest::open()->count();$ready=$this->policies->ready();
        return view('opensimcharter::admin.index',compact('missions','counts','ready'));
    }
    public function install(){ $this->policies->install();return redirect()->route('opensimcharter.manage.index')->with('success','Charter management database installed.'); }
    public function form(?int $id=null)
    {
        $mission=$id?CharterRequest::findOrFail($id):new CharterRequest(['status'=>'open','priority'=>'normal','pax_count'=>0,'cargo_kg'=>0]);$fleet=CharterGeneratorService::getFleetAircraft();if($mission->aircraft&&!$fleet->contains('id',$mission->aircraft_id))$fleet->push($mission->aircraft);$ready=$this->policies->ready();
        return view('opensimcharter::admin.mission',compact('mission','fleet','ready'));
    }
    public function create(){return $this->form();}
    public function edit(int $id){return $this->form($id);}
    public function store(Request $request,CharterManagementService $service){$this->ready();$m=$service->save($request->user()->id,$request->all());return redirect()->route('opensimcharter.manage.edit',$m->id)->with('success','Mission saved.');}
    public function update(Request $request,int $id,CharterManagementService $service){$this->ready();$service->save($request->user()->id,$request->all(),$id);return redirect()->route('opensimcharter.manage.edit',$id)->with('success','Mission saved.');}
    public function withdraw(Request $request,int $id,CharterManagementService $service){$this->ready();$service->withdraw($request->user()->id,$id);return back()->with('success','Mission withdrawn; history retained.');}
    public function generateForm(){ $fleet=CharterGeneratorService::getFleetAircraft();$categories=CharterGeneratorService::getCategories();return view('opensimcharter::admin.generate',compact('fleet','categories')); }
    public function generate(Request $request)
    {
        $this->ready();$v=$request->validate(['count'=>'required|integer|min:1|max:20','origin'=>'nullable|regex:/^[A-Za-z0-9]{4}$/','destination'=>'nullable|regex:/^[A-Za-z0-9]{4}$/','category'=>'nullable|in:all,vip,sports,medical,cargo,leisure,acmi','priority'=>'nullable|in:all,low,normal,urgent','aircraft_id'=>'nullable|integer|min:1']);
        $options=array_filter($v,fn($x)=>$x!==null&&$x!==''&&$x!=='all');unset($options['count']);$created=[];$failure=null;
        for($i=0;$i<$v['count'];$i++){
            try{$m=DB::transaction(function()use($request,$options){$m=CharterGeneratorService::generateRandom($options+['posted_by_user_id'=>$request->user()->id]);$this->policies->audit($request->user()->id,'mission.generated',(string)$m->id,null,$m->getAttributes());return $m;});$created[]=$m->id;}
            catch(\Throwable $e){\Illuminate\Support\Facades\Log::warning('Admin charter generation failed',['error'=>$e->getMessage()]);$failure=$e instanceof \RuntimeException&&!$e instanceof \Illuminate\Database\QueryException?$e->getMessage():'Generation could not be completed. Review the application log.';break;}
        }
        if(!$created)return back()->withInput()->withErrors(['generation'=>$failure?:'No suitable mission was generated.']);
        return redirect()->route('opensimcharter.manage.index',['status'=>'open'])->with('success',count($created).' mission(s) generated.'.($failure?' Generation stopped: '.$failure:''));
    }
    public function profiles(Request $request)
    {
        $request->validate(['q'=>'nullable|string|max:4']);$search=strtoupper(trim((string)$request->input('q','')));$defaults=require __DIR__.'/../../Config/range_profiles.php';$saved=$this->policies->overrides();$fleet=CharterGeneratorService::getFleetAircraft()->groupBy(fn($a)=>strtoupper($a->icao?:optional($a->subfleet)->type));
        $types=collect(array_unique(array_merge(array_keys($defaults),array_keys($saved),$fleet->keys()->all())))->sort()->filter(fn($t)=>!$search||str_contains($t,$search));
        $rows=$types->map(function($type)use($defaults,$saved,$fleet){$sample=$fleet->get($type,collect())->first();$range=$sample?app(CharterRangeService::class)->profile($sample):$this->policies->range($type,$defaults[$type]??null);$runway=$sample?app(CharterRunwayService::class)->profile($sample):$this->policies->runway($type,null);return compact('type','range','runway')+['count'=>$fleet->get($type,collect())->count(),'custom'=>isset($saved[$type])];});
        return view('opensimcharter::admin.profiles',compact('rows','search'));
    }
    public function profile(string $icao)
    {
        $icao=strtoupper($icao);abort_unless(preg_match('/^[A-Z0-9]{3,4}$/',$icao),404);$defaults=require __DIR__.'/../../Config/range_profiles.php';$saved=$this->policies->overrides()[$icao]??null;$sample=Aircraft::with('subfleet')->where('icao',$icao)->first();$range=$sample?app(CharterRangeService::class)->profile($sample):$this->policies->range($icao,$defaults[$icao]??null);$runway=$sample?app(CharterRunwayService::class)->profile($sample):$this->policies->runway($icao,null);$ready=$this->policies->ready();return view('opensimcharter::admin.profile',compact('icao','saved','range','runway','ready'));
    }
    public function saveProfile(Request $request,string $icao){$this->ready();$this->policies->saveProfile($request->user()->id,strtoupper($icao),$request->all());return back()->with('success','Aircraft policy saved. New generation and acceptance use it immediately.');}
    public function resetProfile(Request $request,string $icao){$this->ready();$this->policies->resetProfile($request->user()->id,strtoupper($icao));return back()->with('success','Override reset to packaged policy; previous values remain in audit history.');}
    public function settings(){ $policy=$this->policies->policy();$ready=$this->policies->ready();return view('opensimcharter::admin.settings',compact('policy','ready')); }
    public function saveSettings(Request $request){$this->ready();$v=$request->validate(['range_margin_percent'=>'required|numeric|min:10|max:50','routing_percent'=>'required|numeric|min:5|max:50']);$this->policies->savePolicy($request->user()->id,array_replace($request->only(['active_target','stale_hours']),['range_margin'=>$v['range_margin_percent']/100,'range_route_factor'=>1+$v['routing_percent']/100]));return back()->with('success','Board settings saved.');}
    public function audit(){ $ready=$this->policies->ready();$audit=$ready?DB::table('jetsgo_charter_audit')->orderByDesc('id')->paginate(25):null;return view('opensimcharter::admin.audit',compact('ready','audit')); }
    public function review(Request $request)
    {
        $this->ready();
        $actor = $request->user()->id;
        $retired = CharterGeneratorService::cleanInvalidOrExpired($actor);
        $target = (int) $this->policies->policy()['active_target'];
        $needed = min($retired, max(0, $target - CharterRequest::open()->count()));
        $created = $needed ? CharterGeneratorService::generateBatch($needed, ['posted_by_user_id'=>$actor])->count() : 0;
        $this->policies->audit($actor,'board.reviewed','board',null,compact('retired','created'));
        return back()->with('success',"$retired expired or unsuitable missions retired. $created replacements generated. Accepted missions retained.");
    }
}
