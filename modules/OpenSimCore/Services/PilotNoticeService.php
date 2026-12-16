<?php

namespace Modules\OpenSimCore\Services;

use App\Models\Pirep;
use App\Models\User;
use App\Models\Enums\PirepState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class PilotNoticeService
{
    public function feed(User $user)
    {
        $items = collect();
        $push = function ($key, $kind, $title, $text, $date, $url) use ($items) {
            $items->push(['key' => hash('sha256', $key), 'kind' => $kind, 'title' => $title, 'text' => $text, 'date' => $date, 'url' => $url]);
        };
        foreach (Pirep::with('airline')->where('user_id', $user->id)->whereIn('state', [PirepState::ACCEPTED, PirepState::REJECTED])->where('updated_at', '>=', now()->subDays(30))->latest('updated_at')->take(30)->get() as $report) {
            $push('report-'.$report->id.'-'.$report->state, 'report', 'Report '.($report->state === PirepState::ACCEPTED ? 'accepted' : 'rejected'),
                $report->ident.' · '.$report->dpt_airport_id.' → '.$report->arr_airport_id, $report->updated_at, route('frontend.pireps.show', [$report->id]));
        }
        if(Schema::hasTable('jetsgo_assignments') && Route::has('opensimroster.index')) {
            foreach(DB::table('jetsgo_assignments')->where('user_id',$user->id)->where('status','assigned')->whereBetween('ends_at',[now('UTC'),now('UTC')->addHours(72)])->orderBy('ends_at')->limit(20)->get() as $assignment) {
                $push('assignment-'.$assignment->id.'-deadline','assignment','Your assignment window closes soon',
                    $assignment->flight_ident.' · '.$assignment->departure.' → '.$assignment->arrival.' · Due '.\Carbon\Carbon::parse($assignment->ends_at,'UTC')->format('d M H:i').' UTC',
                    \Carbon\Carbon::parse($assignment->created_at,'UTC'),route('opensimroster.index',['month'=>substr($assignment->period,0,7)]));
            }
        }
        $module = app(AdventureService::class);
        if ($module->moduleReady('CharterBoard', \Modules\OpenSimCharter\Models\CharterRequest::class, 'charter_requests', 'opensimcharter.show')) {
            foreach (\Modules\OpenSimCharter\Models\CharterRequest::where('accepted_by_user_id', $user->id)->whereIn('status', ['accepted', 'flying'])->whereBetween('expires_at', [now(), now()->addHours(48)])->orderBy('expires_at')->take(15)->get() as $charter) {
                $push('charter-'.$charter->id.'-'.$charter->expires_at->timestamp, 'charter', 'Your charter deadline is approaching',
                    $charter->title.' · Expires '.$charter->expires_at->copy()->utc()->format('d M H:i').' UTC', $charter->accepted_at ?? $charter->created_at, route('opensimcharter.show', [$charter->id]));
            }
        }
        if (Schema::hasTable('event_challenges') && $module->moduleReady('VAEvents', \Modules\OpenSimChallenges\Events\Models\EventRegistration::class, 'event_registrations', 'vaevents.show')) {
            foreach (\Modules\OpenSimChallenges\Events\Models\EventRegistration::with('event')->where('user_id', $user->id)->where('status', '!=', 'completed')->whereHas('event', function ($q) { $q->where('status', 'active')->where('end_date', '>=', now()); })->take(30)->get() as $registration) {
                $event = $registration->event;
                if (!$event) { continue; }
                $url = Route::has('vaevents.show') ? route('vaevents.show', [$event->slug ?: $event->id]) : route('opensimchallenges.index');
                if ($event->start_date->isFuture() && $event->start_date->lte(now()->addDays(3))) {
                    $push('event-start-'.$event->id.'-'.$event->start_date->timestamp, 'event', 'A registered event starts soon',
                        $event->title.' · Starts '.$event->start_date->copy()->utc()->format('d M H:i').' UTC', $registration->registered_at ?? $registration->created_at, $url);
                }
                if ($registration->registered_at && $event->updated_at->gt($registration->registered_at) && $event->updated_at->gte(now()->subDays(30))) {
                    $push('event-update-'.$event->id.'-'.$event->updated_at->timestamp, 'event', 'Your event details have been updated', $event->title, $event->updated_at, $url);
                }
            }
        }
        $cockpitRoute = Route::has('frontend.sharedcockpit.index') ? 'frontend.sharedcockpit.index' : (Route::has('sharedcockpit.index') ? 'sharedcockpit.index' : null);
        if ($cockpitRoute && Schema::hasTable('shared_cockpit_listings') && $module->moduleReady('SharedCockpit', \Modules\OpenSimCrewlink\Models\SharedCockpitRequest::class, 'shared_cockpit_requests', $cockpitRoute)) {
            $requests = \Modules\OpenSimCrewlink\Models\SharedCockpitRequest::with(['listing', 'user'])->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhereHas('listing', function ($listing) use ($user) { $listing->where('user_id', $user->id); });
            })->where('updated_at', '>=', now()->subDays(30))->latest('updated_at')->take(30)->get();
            foreach ($requests as $request) {
                if (!$request->listing) { continue; }
                $owned = $request->listing->user_id === $user->id;
                if (!$owned && $request->status === 'pending') { continue; }
                $push('cockpit-'.$request->id.'-'.$request->status, 'cockpit', $owned ? 'Crew pairing request · '.$request->status : 'Your pairing request · '.$request->status,
                    $request->listing->dpt_airport_id.' → '.$request->listing->arr_airport_id.' · '.$request->proposed_role, $request->updated_at,
                    route($cockpitRoute, ['search' => $request->listing->flight_number ?: $request->listing->dpt_airport_id]));
            }
        }
        if (Route::has('opensimoperations.admin.maintenance') && $user->hasRole('admin') && Schema::hasTable('jetsgo_maintenance_checks')) {
            foreach (DB::table('jetsgo_maintenance_checks as c')->join('aircraft as a','a.id','=','c.aircraft_id')->whereIn('c.result',['blocked','error'])->select('c.*','a.registration')->orderByDesc('c.checked_at')->take(100)->get() as $check) {
                $date=\Carbon\Carbon::parse($check->changed_at ?? $check->checked_at);
                $push('maintenance-'.$check->aircraft_id.'-'.$check->result.'-'.$check->message.'-'.$date->timestamp,'maintenance',
                    $check->registration.' · Maintenance '.($check->result==='error' ? 'check failed' : 'order blocked'),$check->message,$date,
                    route(Route::has('jetsgo-theme.admin.maintenance') ? 'jetsgo-theme.admin.maintenance' : 'opensimoperations.admin.maintenance',['aircraft_id'=>$check->aircraft_id,'queue'=>$check->result]).'#maintenance-automation');
            }
        }
        if (Route::has('opensimoperations.admin.maintenance') && $user->hasRole('admin') && Schema::hasTable('jetsgo_maintenance_jobs')) {
            foreach (DB::table('jetsgo_maintenance_jobs as j')->join('aircraft as a','a.id','=','j.aircraft_id')->where('j.status','in_progress')->whereNull('j.cancelled_at')->where('j.ends_at','<=',now())->select('j.*','a.registration')->orderBy('j.ends_at')->take(100)->get() as $job) {
                $push('maintenance-release-'.$job->id,'maintenance',$job->registration.' · Automatic maintenance release pending',
                    'Work order #'.$job->id.' · '.$job->title.'. Automatic release will run on the next cron tick if the aircraft remains parked in maintenance.',\Carbon\Carbon::parse($job->ends_at),
                    route(Route::has('jetsgo-theme.admin.maintenance') ? 'jetsgo-theme.admin.maintenance' : 'opensimoperations.admin.maintenance').'?aircraft_id='.$job->aircraft_id.'#maintenance-work-orders');
            }
        }
        if (Route::has('opensimoperations.admin.maintenance') && $user->hasRole('admin') && Schema::hasTable('jetsgo_maintenance_jobs')) {
            foreach (DB::table('jetsgo_maintenance_jobs as j')->join('aircraft as a','a.id','=','j.aircraft_id')->where('j.status','completed')->whereNull('j.completed_by')->where('j.completion_notes','like','Automatic simulator sign-off:%')->where('j.completed_at','>=',now()->subDays(30))->select('j.*','a.registration')->orderByDesc('j.completed_at')->take(100)->get() as $job) {
                $push('maintenance-completed-'.$job->id,'maintenance',$job->registration.' · Maintenance completed automatically',
                    'Work order #'.$job->id.' · '.$job->title.'. Aircraft released after its scheduled service.',\Carbon\Carbon::parse($job->completed_at),
                    route(Route::has('jetsgo-theme.admin.maintenance') ? 'jetsgo-theme.admin.maintenance' : 'opensimoperations.admin.maintenance').'?aircraft_id='.$job->aircraft_id.'#maintenance-work-orders');
            }
        }
        $notices = Route::has('opensimoperations.maintenance-notices.show')
            ? app(\Modules\OpenSimOperations\Services\PilotMaintenanceNoticeService::class)->feed($user) : [];
        foreach ($notices as $notice) {
            $returned=(bool)$notice->returned_at;
            $date=\Carbon\Carbon::parse($returned ? $notice->returned_at : $notice->updated_at);
            $key='pilot-maintenance-'.$notice->episode_key.'-'.($returned ? 'returned' : 'unavailable-'.($notice->expected_return_at ?: 'unknown').'-'.hash('sha256',$notice->reason));
            $title=$notice->registration.($returned ? ' · Aircraft available again' : ' · Maintenance affected your booking');
            $text=$notice->flight_ident.' · '.$notice->sector.'. '.($returned ? 'Returned to service '.$date->utc()->format('d M H:i').' UTC. Review current availability before dispatch.' : $notice->reason.' Review matching alternative aircraft.');
            $push($key,'maintenance',$title,$text,$date,route('opensimoperations.maintenance-notices.show',[$notice->id]));
        }
        $readKeys = Schema::hasTable('jetsgo_notice_reads') ? DB::table('jetsgo_notice_reads')->where('user_id', $user->id)->pluck('notice_key')->all() : [];
        $inbox=app(NoticeInboxService::class);
        return $inbox->group($items,$readKeys,$inbox->preferences((int)$user->id));
    }

    public function unread(User $user): int
    {
        return cache()->remember('jetsgo-unread-'.$user->id, 60, function () use ($user) { return $this->feed($user)->where('read', false)->count(); });
    }
}
