<?php
namespace Modules\OpenSimCharter\Services;

use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

final class AirportRunwayPanel
{
    public function compose(View $view): void
    {
        if (!auth()->user()?->hasRole('admin') || !Schema::hasTable('opensim_charter_runways')) {
            return;
        }
        $data = $view->getData();
        $editing = $data['airport'] ?? null;
        if (!$editing && request('scope') !== 'airline' && !request()->has('icao')
            && DB::table('opensim_charter_runways')->exists()) {
            $this->directory($view);
            return;
        }
        $airports = $editing ? collect([$editing]) : collect($data['airports']->items());
        $airports = $airports->filter(fn($a)=>preg_match('/^[A-Z0-9]{4}$/D', $a->id));
        if ($editing && $airports->isEmpty()) return;

        $directions = DB::table('opensim_charter_runways')
            ->whereIn('airport_id', $airports->pluck('id'))
            ->orderBy('designator')->get()->groupBy('airport_id');

        // Prepend to the stock content section while retaining phpVMS's entire form/table.
        $factory = view();
        $panel = $factory->make('opensimcharter::admin.airport-runways',
            compact('airports','directions','editing'))->render();
        $factory->startSection('content',new HtmlString($panel.$factory::parentPlaceholder('content')));
    }

    public function prefill(View $view): void
    {
        $code = request('icao');
        if (!is_string($code) || !preg_match('/^[A-Z0-9]{4}$/D',$code) || session()->hasOldInput('icao')) return;
        $point = Schema::hasTable('opensim_charter_coordinates')
            ? DB::table('opensim_charter_coordinates')->where('airport_id',$code)->first() : null;
        $factory = view();
        $script = $factory->make('opensimcharter::admin.airport-prefill',compact('code','point'))->render();
        $factory->startSection('content',new HtmlString($script.$factory::parentPlaceholder('content')));
    }

    private function directory(View $view): void
    {
        $search = strtoupper(trim((string) request()->string('code')->limit(5,'')));
        $ids = DB::table('opensim_charter_runways')->select('airport_id as code')
            ->union(DB::table('airports')->whereNull('deleted_at')->select('id as code'));
        $codes = DB::query()->fromSub($ids,'directory')
            ->when($search !== '',fn($q)=>$q->where('code','like',addcslashes($search,'\\%_').'%'))
            ->orderBy('code')->paginate(50)->withQueryString();
        $page = $codes->pluck('code');
        $registered = DB::table('airports')->whereNull('deleted_at')->whereIn('id',$page)
            ->get(['id','name','iata'])->keyBy('id');
        $directions = DB::table('opensim_charter_runways')->whereIn('airport_id',$page)
            ->orderBy('designator')->get()->groupBy('airport_id');
        $points = Schema::hasTable('opensim_charter_coordinates')
            ? DB::table('opensim_charter_coordinates')->whereIn('airport_id',$page)->get()->keyBy('airport_id')
            : collect();
        $view->setPath(view()->getFinder()->find('opensimcharter::admin.airport-directory'));
        $view->with(compact('search','codes','registered','directions','points'));
    }
}
