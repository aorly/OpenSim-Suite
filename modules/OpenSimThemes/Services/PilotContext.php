<?php
namespace Modules\OpenSimThemes\Services;

use App\Models\{Airport, Flight, Pirep, User};
use Modules\OpenSimAcars\Models\AcarsFlightTelemetry;
use Modules\OpenSimCabin\Models\PaxFlightReview;
use Illuminate\Support\Facades\Schema;

final class PilotContext
{
    /** Only build links from named read-only routes. The destination still owns authorization. */
    public function navigation(string $page, User $pilot, array $view): array
    {
        $desk = app('horizon.desk');
        $groups = $desk->groups();
        $actions = [];
        $metrics = [];
        $cabin = null;
        $description = '';
        $add = function ($route, $label, $icon, $params = []) use (&$actions, $page) {
            if ($route !== $page && app('router')->has($route)) {
                $actions[$route] = [route($route, $params), $label, $icon];
            }
        };
        $tools = function (array $names) use ($groups, $add) {
            foreach ($names as $name) {
                foreach ($groups as $links) {
                    if (isset($links[$name])) $add($name, ...$links[$name]);
                }
            }
        };
        $station = $pilot->curr_airport_id ?: $pilot->home_airport_id;
        $bookings = fn() => $add('frontend.flights.bids', 'My bookings', 'bookmark');
        $reports = fn() => $add('frontend.pireps.index', 'My reports', 'journal-text');
        $map = fn() => $add('frontend.livemap.index', 'Live map', 'geo-alt');
        $airport = fn($id) => $id && $add('frontend.airports.show', $id, 'pin-map', [$id]);
        $flight = $view['flight'] ?? null;
        $report = $view['pirep'] ?? null;

        switch ($page) {
            case 'frontend.airports.show':
                $place = $view['airport'] ?? null;
                if (!$place instanceof Airport) break;
                $id = $place->id;
                $description = $station === $id ? 'Your station' : ($station ? "Current station $station" : '');
                $add('frontend.flights.search', "From $id", 'airplane-engines', ['dep_icao'=>$id]);
                $params = ['dpt_airport_id'=>$id];
                if ($station && $station !== $id) {
                    $add('opensimdeadhead.index', "Jumpseat to $id", 'ticket', ['destination'=>$id]);
                    $params = ['dpt_airport_id'=>$station,'arr_airport_id'=>$id];
                }
                $add('opensimdispatch.index', 'Free route', 'signpost', $params);
                $map();
                break;
            case 'frontend.flights.bids':
                $tools(['opensimhangar.index','standplan.index','loadsheet.index','opensimreposition.index','opensimacars.download']);
                break;
            case 'frontend.flights.show':
            case 'frontend.simbrief.generate':
            case 'frontend.simbrief.briefing':
                $id = $page === 'frontend.simbrief.briefing'
                    ? ($view['simbrief']->flight_id ?? null)
                    : ($flight instanceof Flight ? $flight->id : null);
                if ($id) {
                    $add('frontend.flights.show','Flight details','airplane',[$id]);
                    if ($page === 'frontend.flights.show') {
                        $state = $desk->forFlight($pilot,$flight);
                        if ($state) {
                            $description = $state['status'].' · '.$state['note'];
                            if ($state['url'] !== route('frontend.flights.show',$id)) {
                                $actions['next'] = [$state['url'],$state['action'],'arrow-right-circle'];
                            }
                        }
                    }
                    $bid = $page === 'frontend.flights.show' ? ($state['bid'] ?? null) : \App\Models\Bid::where('user_id',$pilot->id)->where('flight_id',$id)->value('id');
                    if ($bid) {
                        $add('loadsheet.index','Cargo planner','box-seam',['bid'=>$bid]);
                        $tools(['standplan.index']);
                    }
                }
                $bookings();
                $tools(['opensimhangar.index','opensimacars.download']);
                break;
            case 'frontend.pireps.show':
            case 'frontend.pirep.show.public':
                if ($report instanceof Pirep && (int)$report->user_id === (int)$pilot->id) {
                    foreach ([
                        ['opensimacars.debrief.show',AcarsFlightTelemetry::class,'ACARS debrief','activity'],
                        ['paxexperience.flight',PaxFlightReview::class,'Cabin review','chat-square-text'],
                    ] as [$route,$model,$label,$icon]) {
                        if (app('router')->has($route) && class_exists($model)
                            && Schema::hasTable((new $model)->getTable())) {
                            $record = $model::where('user_id',$pilot->id)->where('pirep_id',$report->id)->first();
                            if (!$record) continue;
                            if ($model === AcarsFlightTelemetry::class) {
                                if (isset($record->score)) $metrics['ACARS score'] = $record->score;
                                $landing = $record->landing_metrics ?? [];
                                foreach ([
                                    'touchdown_vs_fpm'=>['Touchdown',' fpm'],
                                    'touchdown_g_force'=>['Impact',' G'],
                                    'touchdown_ias_kt'=>['Airspeed',' kt'],
                                    'distance_from_threshold_m'=>['From threshold',' m'],
                                    'centerline_offset_m'=>['Centreline offset',' m'],
                                    'go_around_count'=>['Go-arounds',''],
                                ] as $key=>[$caption,$unit]) {
                                    if (is_numeric($landing[$key] ?? null)) $metrics[$caption] = $landing[$key].$unit;
                                }
                            } elseif ($record->pax_count > 0 && isset($record->satisfaction_score)) {
                                $cabin = ['count'=>(int)$record->pax_count, 'comment'=>$record->purser_report];
                                $metrics['Cabin satisfaction'] = $record->satisfaction_score.'/100';
                            }
                            $add($route,$label,$icon,[$report->id]);
                        }
                    }
                    $reports();
                    $tools(['pilotlogbook.index','opensimoperations.index']);
                }
                break;
            case 'frontend.pireps.index':
            case 'frontend.pireps.create':
            case 'frontend.pireps.edit':
                $reports();
                $tools(['pilotlogbook.index','paxexperience.index','opensimoperations.index','opensimacars.download']);
                break;
            case 'frontend.profile.index':
            case 'frontend.profile.show':
            case 'frontend.profile.edit':
            case 'frontend.profile.show.public':
            case 'frontend.users.show.public':
            case 'frontend.pilots.show.public':
                if ((int)($view['user']->id ?? 0) === (int)$pilot->id) {
                    $add('frontend.profile.edit','Edit profile','pencil',[$pilot->id]);
                    $tools(['opensimthemes.career','pilotpassport.index','typerating-exams.index','opensimoperations.index','opensimacars.profile.scenery']);
                    $reports();
                }
                break;
            case 'frontend.livemap.index':
                $airport($station);
                $bookings();
                $tools(['sharedcockpit.index','opensimdeadhead.index']);
                break;
            case 'frontend.users.index':
            case 'frontend.pilots.index':
                $map();
                $tools(['opensimthemes.statistics','sharedcockpit.index','opensimchallenges.index','pilotpassport.index']);
                break;
            case 'frontend.downloads.index':
                $tools(['opensimacars.download','opensimacars.profile.scenery','typerating-exams.index']);
                break;
            case 'typerating-exams.take':
                break;
            default:
                if (in_array($page,['opensimacars.debrief.show','paxexperience.flight'],true)) {
                    $key = request()->route($page === 'paxexperience.flight' ? 'pirep' : 'pirep_id');
                    if ($key instanceof Pirep) $key = $key->id;
                    if (is_string($key) && Pirep::where('user_id',$pilot->id)->whereKey($key)->exists()) {
                        $add('frontend.pireps.show','Flight report','journal-text',[$key]);
                    }
                    $reports();
                }
                foreach ($groups as $links) {
                    foreach ($links as $name => $item) {
                        if (str_starts_with($page,explode('.',$name)[0].'.')) {
                            $tools(array_keys($links));
                            break 2;
                        }
                    }
                }
        }
        return compact('description','actions','metrics','cabin');
    }
}
