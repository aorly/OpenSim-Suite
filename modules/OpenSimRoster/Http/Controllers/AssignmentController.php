<?php
namespace Modules\OpenSimRoster\Http\Controllers;
use App\Contracts\Controller;
use App\Models\{User,Flight};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Modules\OpenSimRoster\Services\{AssignmentSchema,AssignmentService};

class AssignmentController extends Controller
{
 private function month(Request $r):string {$r->validate(['month'=>'nullable|date_format:Y-m']);return $r->input('month',now('UTC')->format('Y-m')).'-01';}
 private function rows(string $month,?int $pilot=null) { $q=DB::table('jetsgo_assignments')->where('period',$month);if($pilot)$q->where('user_id',$pilot);return $q; }
 public function index(Request $r,AssignmentSchema $schema) {
  $month=$this->month($r);$ready=$schema->ready();$policy=$ready?$schema->policy():[];
  $rows=$ready?$this->rows($month,(int)$r->user()->id)->orderBy('slot')->get():collect();
  $flights=Flight::with('airline')->whereIn('id',$rows->pluck('flight_id'))->get()->keyBy('id');
  $eligible=app(AssignmentService::class)->flights($r->user())->whereIn('id',$rows->pluck('flight_id'))->pluck('id')->all();
  $months=$ready?DB::table('jetsgo_assignments')->where('user_id',$r->user()->id)->orderByDesc('period')->distinct()->pluck('period'):collect();
  if ($r->boolean('preview_data')) {
   return response()->json([
    'month' => substr($month, 0, 7),
    'ready' => $ready,
    'can_generate' => $ready && $policy['self_service'] && $rows->isEmpty() && $month === now('UTC')->format('Y-m-01'),
    'csrf' => csrf_token(),
    'assignments' => $rows->map(function ($assignment) use ($flights, $eligible) {
     $due = \Carbon\Carbon::parse($assignment->ends_at, 'UTC');
     $open = $assignment->status === 'assigned' && !$due->isPast();
     return [
      'id' => $assignment->id,
      'slot' => $assignment->slot,
      'ident' => $assignment->flight_ident,
      'departure' => $assignment->departure,
      'arrival' => $assignment->arrival,
      'due' => $due->toIso8601String(),
      'status' => $assignment->status === 'assigned' && !$open ? 'expired' : $assignment->status,
      'flight' => $open && $flights->has($assignment->flight_id) ? $assignment->flight_id : null,
      'eligible' => in_array($assignment->flight_id, $eligible, true),
      'report' => $assignment->status === 'completed' ? $assignment->pirep_id : null,
      'notes' => $assignment->notes,
     ];
    })->values(),
   ])->header('Cache-Control', 'private, no-store');
  }
  return view('opensimroster::index',compact('month','ready','policy','rows','flights','eligible','months'));
 }
 public function generate(Request $r, AssignmentSchema $schema, AssignmentService $service)
 {
  abort_unless($schema->ready(), 409);
  abort_unless($schema->policy()['self_service'], 403);
  $count = $service->generate($r->user(), (int) $r->user()->id);
  $message = $count ? $count.' monthly sectors assigned. No flight was reserved.' : 'A roster already exists, or no eligible connected routes operate from your station today.';
  if ($r->boolean('preview_data')) {
   return response()->json(['message' => $message])->header('Cache-Control', 'private, no-store');
  }
  return back()->with('success', $message);
 }
 public function admin(Request $r,AssignmentSchema $schema){$month=$this->month($r);$r->validate(['pilot'=>'nullable|integer|min:1']);$ready=$schema->ready();$policy=$ready?$schema->policy():[];$rows=$ready?$this->rows($month,$r->integer('pilot')?:null)->orderBy('user_id')->orderBy('slot')->paginate(30)->withQueryString():null;$pilots=User::where('state',\App\Models\Enums\UserState::ACTIVE)->orderBy('name')->get();$audit=$ready?DB::table('jetsgo_assignment_audit')->orderByDesc('id')->limit(20)->get():collect();return view('opensimroster::admin',compact('month','ready','policy','rows','pilots','audit'));}
 public function install(Request $r,AssignmentSchema $schema){$schema->install();return back()->with('success','Assignment storage installed. Disposable modules remain disabled.');}
 public function import(Request $r,AssignmentSchema $schema,AssignmentService $service){abort_unless($schema->ready(),409);$count=$service->importLegacy((int)$r->user()->id);return back()->with('success',$count.' historical assignments imported. Source records retained.');}
 public function adminGenerate(Request $r,AssignmentSchema $schema,AssignmentService $service){abort_unless($schema->ready(),409);$v=$r->validate(['user_id'=>'required|integer|exists:users,id']);$count=$service->generate(User::findOrFail($v['user_id']),(int)$r->user()->id);return back()->with('success',$count.' assignments generated; existing rosters are not overwritten.');}
 public function settings(Request $r,AssignmentSchema $schema){abort_unless($schema->ready(),409);$v=$r->validate(['count'=>'required|integer|min:1|max:10','max_minutes'=>'required|integer|min:30|max:1440','self_service'=>'nullable|boolean']);$v['self_service']=$r->boolean('self_service');DB::transaction(function() use($schema,$v,$r){DB::table('jetsgo_assignment_settings')->where('key','policy')->update(['value'=>json_encode($v),'updated_at'=>now('UTC')]);$schema->audit(null,(int)$r->user()->id,'policy-updated',json_encode($v));});return back()->with('success','Assignment policy saved. Existing assignments are unchanged.');}
 public function cancel(Request $r,AssignmentService $service,int $id){$v=$r->validate(['reason'=>'required|string|min:5|max:1000']);$service->cancel($id,(int)$r->user()->id,$v['reason']);return back()->with('success','Assignment cancelled; history retained.');}
}
