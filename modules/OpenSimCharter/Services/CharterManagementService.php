<?php
namespace Modules\OpenSimCharter\Services;
use App\Models\Aircraft;
use Modules\OpenSimCharter\Models\CharterRequest;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;
class CharterManagementService
{
    public function save(int $actor,array $input,?int $id=null):CharterRequest
    {
        foreach(['dpt_airport_id','arr_airport_id'] as $key)$input[$key]=strtoupper(trim((string)($input[$key]??'')));
        $v=Validator::make($input,['title'=>'required|string|min:3|max:120','description'=>'nullable|string|max:10000','dpt_airport_id'=>'required|regex:/^[A-Z0-9]{4}$/','arr_airport_id'=>'required|regex:/^[A-Z0-9]{4}$/|different:dpt_airport_id','aircraft_id'=>'required|integer|min:1','pax_count'=>'required|integer|min:0|max:1000','cargo_kg'=>'required|integer|min:0|max:200000','priority'=>'required|in:low,normal,urgent','status'=>'required|in:open,cancelled','expires_at'=>'nullable|date_format:Y-m-d\TH:i'])->validate();
        return DB::transaction(function()use($actor,$v,$id){
            $mission=$id?CharterRequest::where('id',$id)->lockForUpdate()->firstOrFail():new CharterRequest();
            if($id&&!in_array($mission->status,['open','cancelled'],true))$this->fail('This mission is assigned or completed. Its route and assignment are locked.');
            $before=$id?$mission->getAttributes():null;
            $aircraft=Aircraft::with('subfleet.fares')->where('id',$v['aircraft_id'])->lockForUpdate()->firstOrFail();
            if($v['status']==='open'){
                if ($other = CharterValidationService::openAssignment($aircraft->id, $id)) {
                    $this->fail("{$aircraft->registration} is already assigned to open charter #{$other}. Choose another aircraft.");
                }
                $issues=CharterValidationService::issues($v['dpt_airport_id'],$v['arr_airport_id'],$v['pax_count'],$v['cargo_kg'],$aircraft);
                if($issues)$this->fail(implode(' ',$issues));
            }
            $expires=!empty($v['expires_at'])?\Carbon\Carbon::createFromFormat('Y-m-d\TH:i',$v['expires_at'],'UTC')->second(0):null;
            if($v['status']==='open'&&$expires&&$expires->isPast())$this->fail('Choose a future expiry time before publishing.');
            $v['expires_at']=$expires;$v['aircraft_type']=$aircraft->registration.' • '.$aircraft->icao.' ('.optional($aircraft->subfleet)->name.')';
            if(!$id)$v['posted_by_user_id']=$actor;
            $mission->fill($v);$mission->save();app(CharterPolicyService::class)->audit($actor,$id?'mission.updated':'mission.created',(string)$mission->id,$before,$mission->getAttributes());return $mission;
        }, 3);
    }
    public function withdraw(int $actor,int $id):void
    {
        DB::transaction(function()use($actor,$id){$m=CharterRequest::where('id',$id)->lockForUpdate()->firstOrFail();if($m->status==='cancelled')return;if($m->status!=='open')$this->fail('Assigned or completed missions cannot be withdrawn here.');$before=$m->getAttributes();$m->status='cancelled';$m->save();app(CharterPolicyService::class)->audit($actor,'mission.withdrawn',(string)$id,$before,$m->getAttributes());});
    }
    private function fail(string $message):never{throw ValidationException::withMessages(['mission'=>$message]);}
}
