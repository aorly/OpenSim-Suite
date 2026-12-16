<?php
namespace Modules\OpenSimOperations\Services;
use App\Models\Aircraft;
use App\Models\Enums\AircraftStatus;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
class MaintenanceOperationsService
{
    public function report($airlines,MaintenanceService $service,array $policy): array
    {
        $start=now('UTC')->startOfMonth(); $end=now('UTC'); $finance=[];
        $returns=DB::table('jetsgo_maintenance_jobs as j')->join('aircraft as a','a.id','=','j.aircraft_id')->where('j.status','in_progress')->whereNull('j.cancelled_at')
            ->select('j.*','a.registration','a.airport_id')->orderBy('j.ends_at')->get();
        $queue=DB::table('jetsgo_maintenance_checks as c')->join('aircraft as a','a.id','=','c.aircraft_id')->whereIn('c.result',['blocked','attention','error'])->select('c.*','a.subfleet_id')->get();
        $costs=[]; foreach ($queue as $row) { if ($row->required_kind) { $costs[$row->aircraft_id]=$service->settings($row->subfleet_id)['jobs'][$row->required_kind]['cost'] ?? 0; } }
        foreach ($airlines as $airline) {
            $fleet=Aircraft::whereHas('subfleet',function ($q) use ($airline) { $q->where('airline_id',$airline->id); })->whereIn('status',[AircraftStatus::ACTIVE,AircraftStatus::MAINTENANCE])->get();
            $available=$fleet->where('status',AircraftStatus::ACTIVE)->count(); $offline=$fleet->where('status',AircraftStatus::MAINTENANCE)->count();
            $groups=collect();
            if ($airline->journal) {
                $groups=DB::table('journal_transactions')->where('journal_id',$airline->journal->id)->whereBetween('post_date',[$start,$end])
                    ->selectRaw('transaction_group, SUM(COALESCE(credit,0)) as credits, SUM(COALESCE(debit,0)) as debits, COUNT(*) as postings')->groupBy('transaction_group')->get();
            }
            $operating=$groups->reject(function ($g) { return $g->transaction_group==='Virtual airline capital'; });
            $income=(float)$operating->sum('credits'); $expense=(float)$operating->sum('debits');
            $finance[]=['airline'=>$airline,'available'=>$available,'offline'=>$offline,'total'=>$fleet->count(),
                'funds'=>$airline->journal ? $service->availableFunds($airline->journal) : null,
                'spendable'=>$airline->journal ? max(0,(float)$service->availableFunds($airline->journal)->getValue()-$policy['cash_reserve']) : 0,
                'income'=>new Money($income),'expense'=>new Money($expense),'result'=>new Money($income-$expense),
                'groups'=>$groups->sortByDesc('debits'),'break_even'=>$income>0 && $expense>$income ? round(($expense/$income-1)*100,1) : null];
        }
        [$legacyPresent,$legacyBridge]=app()->bound("opensim.maintenance.billing") ? app("opensim.maintenance.billing") : [false,false];
        return ['legacyPresent'=>$legacyPresent,'legacyBridge'=>$legacyBridge,'returns'=>$returns,'queueCount'=>$queue->count(),'quotedQueueCost'=>array_sum($costs),'finance'=>$finance,'month'=>$start->format('F Y')];
    }
}
