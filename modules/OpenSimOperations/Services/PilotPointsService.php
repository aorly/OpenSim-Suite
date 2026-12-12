<?php

namespace Modules\OpenSimOperations\Services;

use App\Models\Enums\PirepState;
use App\Models\Enums\PirepSource;
use App\Models\Pirep;
use App\Models\User;
use App\Models\Aircraft;
use App\Support\Units\Fuel;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PilotPointsService
{
    private const SCORING_VERSION = 5;
    private int $syncingUserId = 0;
    public const DEFAULTS = [
        'hour' => 10, 'landing' => 10, 'fuel_efficiency' => 10, 'assignment' => 25,
        'mission' => 50, 'tour_leg' => 20, 'tour_complete' => 100,
        'event_leg' => 35, 'event_complete' => 100,
        'first_airport' => 10, 'first_country' => 25,
        'weekly_consistency' => 20,
        'jumpseat_cost' => 15, 'aircraft_transfer_cost' => 30, 'hard_landing_cost' => 5,
        'commitment_bonus' => 15, 'commitment_no_show' => 10, 'penalty_monthly_cap' => 30,
        'charter_low' => 35, 'charter_normal' => 50, 'charter_urgent' => 75,
    ];

    public function ensure(): void
    {
        app(PointsRecoveryService::class)->ensure();
        if (!Schema::hasTable('jetsgo_points_settings')) {
            Schema::create('jetsgo_points_settings', function (Blueprint $table) {
                $table->string('key', 40)->primary();
                $table->unsignedInteger('points');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_pilot_points')) {
            Schema::create('jetsgo_pilot_points', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('pirep_id', 36)->nullable()->index();
                $table->string('award_key', 130)->unique();
                $table->string('category', 40)->index();
                $table->string('label', 180);
                $table->integer('points');
                $table->dateTime('earned_at')->index();
                $table->dateTime('revoked_at')->nullable()->index();
                $table->timestamps();
                $table->index(['user_id', 'earned_at']);
            });
        }
        if (!Schema::hasColumn('jetsgo_pilot_points', 'pirep_id')) {
            Schema::table('jetsgo_pilot_points', function (Blueprint $table) {
                $table->string('pirep_id', 36)->nullable()->index();
            });
        }
        if (!Schema::hasTable('jetsgo_points_sync_state')) {
            Schema::create('jetsgo_points_sync_state', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->primary();
                $table->unsignedInteger('scoring_version');
                $table->timestamp('updated_at')->nullable();
            });
        }
        if (!Schema::hasTable('jetsgo_point_spends')) {
            Schema::create('jetsgo_point_spends', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('category', 40);
                $table->string('subject_id', 80)->nullable();
                $table->string('origin', 12)->nullable();
                $table->string('destination', 12)->nullable();
                $table->string('label', 180);
                $table->dateTime('occurred_at')->index();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_point_commitments')) {
            Schema::create('jetsgo_point_commitments', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('bid_id', 40)->index();
                $table->string('flight_id', 36)->index();
                $table->unsignedBigInteger('aircraft_id');
                $table->dateTime('due_at')->index();
                $table->string('status', 20)->default('active')->index();
                $table->string('pirep_id', 36)->nullable();
                $table->string('reason', 200)->nullable();
                $table->dateTime('settled_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_point_waivers')) {
            Schema::create('jetsgo_point_waivers', function (Blueprint $table) {
                $table->string('award_key', 130)->primary();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('admin_id');
                $table->text('reason');
                $table->dateTime('restored_at')->nullable();
                $table->unsignedBigInteger('restored_by')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_point_appeals')) {
            Schema::create('jetsgo_point_appeals', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('award_key', 130)->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->text('reason');
                $table->string('status', 20)->default('pending')->index();
                $table->unsignedBigInteger('reviewer_id')->nullable();
                $table->text('decision_reason')->nullable();
                $table->dateTime('decided_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function rates(): array
    {
        $this->ensure();
        return array_replace(self::DEFAULTS, array_intersect_key(
            DB::table('jetsgo_points_settings')->pluck('points', 'key')->all(), self::DEFAULTS
        ));
    }

    public function saveRates(array $rates): void
    {
        $this->ensure();
        foreach (self::DEFAULTS as $key => $default) {
            DB::table('jetsgo_points_settings')->updateOrInsert(['key' => $key], [
                'points' => max(0, (int) ($rates[$key] ?? $default)), 'updated_at' => now(),
            ]);
        }
    }

    public function awardsForPirep(Pirep $pirep)
    {
        $this->ensure();
        if ((int) $pirep->state !== PirepState::ACCEPTED) return collect();
        $awards = DB::table('jetsgo_pilot_points')->where('pirep_id', $pirep->id)->whereNull('revoked_at')->orderBy('id')->get();
        if ($awards->isEmpty() || $this->needsSync((int) $pirep->user_id)) {
            $this->syncUser((int) $pirep->user_id);
            $awards = DB::table('jetsgo_pilot_points')->where('pirep_id', $pirep->id)->whereNull('revoked_at')->orderBy('id')->get();
        }
        return $awards;
    }

    public function totalsForPireps(int $userId, $pirepIds)
    {
        $this->ensure();
        $ids = collect($pirepIds)->filter()->values();
        if ($ids->isEmpty()) return collect();
        $rows = DB::table('jetsgo_pilot_points')->where('user_id', $userId)->whereIn('pirep_id', $ids)->whereNull('revoked_at')
            ->select('pirep_id')->selectRaw('SUM(points) as total')->groupBy('pirep_id')->pluck('total', 'pirep_id');
        if ($rows->isEmpty() || $this->needsSync($userId)) {
            $this->syncUser($userId);
            $rows = DB::table('jetsgo_pilot_points')->where('user_id', $userId)->whereIn('pirep_id', $ids)->whereNull('revoked_at')
                ->select('pirep_id')->selectRaw('SUM(points) as total')->groupBy('pirep_id')->pluck('total', 'pirep_id');
        }
        return $rows;
    }

    public function accepted($event): void
    {
        $pirep = $event->pirep;
        try {
            app(FlightCommitmentService::class)->reconcilePilot((int) $pirep->user_id);
        } catch (\Throwable $e) {
            Log::error('Pilot points acceptance reconciliation failed', ['pirep_id' => $pirep->id, 'exception' => $e]);
        }
        $this->queueSync($pirep->user_id);
    }

    public function rejected($event): void
    {
        $pirep = $event->pirep;
        try {
            app(FlightCommitmentService::class)->reconcilePilot((int) $pirep->user_id);
        } catch (\Throwable $e) {
            Log::error('Pilot points rejection reconciliation failed', ['pirep_id' => $pirep->id, 'exception' => $e]);
        }
        $this->queueSync($pirep->user_id);
    }

    public function pilotLocationUpdated(User $pilot): void
    {
        if (request()->route()?->getName() !== 'DBasic.jumpseat' || !$pilot->wasChanged('curr_airport_id')) return;
        if ((int) auth()->id() !== (int) $pilot->id) return;
        $from = (string) $pilot->getOriginal('curr_airport_id');
        $to = (string) $pilot->curr_airport_id;
        $this->recordSpend((int) $pilot->id, 'jumpseat', null, $from, $to, 'JumpSeat · '.$from.' to '.$to);
    }

    public function aircraftLocationUpdated(Aircraft $aircraft): void
    {
        if (request()->route()?->getName() !== 'DBasic.transferac' || !$aircraft->wasChanged('airport_id') || !auth()->id()) return;
        $from = (string) $aircraft->getOriginal('airport_id');
        $to = (string) $aircraft->airport_id;
        $this->recordSpend((int) auth()->id(), 'aircraft_transfer', (string) $aircraft->id, $from, $to,
            'Aircraft transfer · '.$aircraft->registration.' to '.$to);
    }

    private function recordSpend(int $userId, string $category, ?string $subjectId, string $from, string $to, string $label): void
    {
        app(PointsRecoveryService::class)->spend($userId, [
            'category' => $category, 'subject_id' => $subjectId, 'origin' => $from, 'destination' => $to,
            'label' => $label, 'occurred_at' => now('UTC')->format('Y-m-d H:i:s'),
        ]);
        $this->queueSync($userId);
    }

    private function needsSync(int $userId): bool
    {
        return (int) DB::table('jetsgo_points_sync_state')->where('user_id', $userId)->value('scoring_version') !== self::SCORING_VERSION;
    }

    public function hourly($event = null): void
    {
        $health = app(JobHealthService::class);
        $health->started('points');
        try {
            $this->ensure();
            $recovered = app(PointsRecoveryService::class)->retryDue();
            $commitmentUsers = app(FlightCommitmentService::class)->reconcileDue();
            $ids = DB::table('pireps as p')->where('p.state', PirepState::ACCEPTED)
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')->from('jetsgo_points_sync_state as ps')->whereColumn('ps.user_id', 'p.user_id')
                        ->where('ps.scoring_version', self::SCORING_VERSION);
                })->whereNotNull('p.user_id')->distinct()->limit(100)->pluck('p.user_id');
            if (Schema::hasTable('event_registrations')) {
                $ids = $ids->merge(DB::table('event_registrations')->where('updated_at', '>=', now()->subHours(2))->pluck('user_id'));
            }
            foreach ($ids->merge($commitmentUsers)->unique() as $id) {
                app(PointsRecoveryService::class)->markDirty((int) $id);
                if (!app(PointsRecoveryService::class)->process((int) $id)) $recovered = false;
            }
            if ($recovered && app(PointsRecoveryService::class)->exceptions()->where('attempts', '>', 0)->isEmpty()) $health->succeeded('points');
            else $health->failed('points', 'Some points events remain in the admin recovery queue.');
        } catch (\Throwable $e) {
            $health->failed('points', 'Points reconciliation failed. Review application logs.');
            Log::error('Pilot points hourly reconciliation failed', ['exception' => $e]);
        }
    }

    private function queueSync($userId): void
    {
        if (!$userId) return;
        app(PointsRecoveryService::class)->markDirty((int) $userId);
        $run = function () use ($userId) {
            app(PointsRecoveryService::class)->process((int) $userId);
        };
        if (DB::transactionLevel() > 0) DB::afterCommit($run);
        else $run();
    }

    /** Keeps imported legacy award identities stable and ignores native cancelled/uncompleted rows. */
    public function assignmentRowsForPilot(int $userId)
    {
        $assignmentRows = Schema::hasTable('disposable_assignments')
            ? DB::table('disposable_assignments')->where('user_id', $userId)->get() : collect();
        if (Schema::hasTable('jetsgo_assignments')) {
            $native=DB::table('jetsgo_assignments')->where('user_id',$userId)->get();
            $imported=$native->pluck('legacy_id')->filter()->map(fn($id)=>(string)$id)->all();
            $assignmentRows=$assignmentRows->reject(fn($row)=>in_array((string)$row->id,$imported,true))->values();
            foreach($native as $row) if($row->status==='completed' && $row->pirep_id) {
                $period=Carbon::parse($row->period,'UTC');
                $assignmentRows->push((object)['id'=>$row->legacy_id ?: 'jgo-'.$row->id,'flight_id'=>$row->flight_id,'assignment_year'=>$period->year,'assignment_month'=>$period->month,'pirep_id'=>$row->pirep_id]);
            }
        }
        return $assignmentRows;
    }

    public function syncUser(int $userId): void
    {
        $this->syncingUserId = $userId;
        $rates = $this->rates();
        $expected = [];
        $pireps = Pirep::where('user_id', $userId)->where('state', PirepState::ACCEPTED)
            ->with('simbrief')->orderBy('submitted_at')->orderBy('id')->get();
        $seenAirports = []; $seenCountries = []; $weeks = [];
        $airportCountries = Schema::hasTable('airports')
            ? DB::table('airports')->whereIn('id', $pireps->pluck('arr_airport_id')->filter()->unique())->pluck('country', 'id') : collect();
        $assignmentRows = $this->assignmentRowsForPilot($userId);
        $missionRows = Schema::hasTable('disposable_missions')
            ? DB::table('disposable_missions')->where('user_id', $userId)->get() : collect();
        $charterRows = Schema::hasTable('charter_requests')
            ? DB::table('charter_requests')->where('accepted_by_user_id', $userId)
                ->where('status','completed')->whereNotNull('pirep_id')->whereNotNull('flight_id')->get() : collect();
        $tourLegCounts = Schema::hasTable('flights')
            ? DB::table('flights')->whereNotNull('route_code')->select('route_code')->selectRaw('COUNT(*) as legs')->groupBy('route_code')->pluck('legs', 'route_code') : collect();
        $tourCodes = Schema::hasTable('disposable_tours')
            ? DB::table('disposable_tours')->pluck('tour_code')->flip() : collect();
        $tourProgress = [];

        foreach ($pireps as $pirep) {
            $date = Carbon::parse($pirep->submitted_at ?: $pirep->created_at ?: now());
            $id = (string) $pirep->id;
            foreach ($this->timeBands($pirep, (int) $rates['hour']) as $band) {
                $this->put($expected, "time:{$band['key']}:$id", 'flight_time', $band['label'], $band['points'], $date, $id);
            }
            $landing = $this->landingAssessment($pirep, (int) $rates['landing']);
            $this->put($expected, "landing:$id", 'landing', $landing['label'], $landing['points'], $date, $id);
            if ($date->greaterThanOrEqualTo(Carbon::parse('2026-10-21 08:40:00 UTC'))
                && (int) $pirep->source === PirepSource::ACARS && is_numeric($pirep->landing_rate)
                && (float) $pirep->landing_rate <= -600 && (float) $pirep->landing_rate >= -1200) {
                $this->put($expected, "hard-landing:$id", 'hard_landing',
                    'Hard landing · '.number_format(abs((float) $pirep->landing_rate)).' ft/min',
                    -(int) $rates['hard_landing_cost'], $date, $id);
            }
            $fuel = $this->fuelAssessment($pirep, (int) $rates['fuel_efficiency']);
            $this->put($expected, "fuel:$id", 'fuel_efficiency', $fuel['label'], $fuel['points'], $date, $id);

            $airport = strtoupper((string) $pirep->arr_airport_id);
            if ($airport && !isset($seenAirports[$airport])) {
                $seenAirports[$airport] = true;
                $this->put($expected, "airport:$userId:$airport", 'discovery', 'First arrival at '.$airport, $rates['first_airport'], $date, $id);
            }
            $country = strtoupper((string) ($airportCountries[$airport] ?? ''));
            if ($country && !isset($seenCountries[$country])) {
                $seenCountries[$country] = true;
                $this->put($expected, "country:$userId:$country", 'discovery', 'First arrival in '.$country, $rates['first_country'], $date, $id);
            }
            $week = $date->format('o-W');
            $weeks[$week][] = ['date' => $date, 'pirep_id' => $id];

            foreach ($assignmentRows as $assignment) {
                if ((string) $assignment->flight_id === (string) $pirep->flight_id
                    && (int) $assignment->assignment_year === (int) $date->year
                    && (int) $assignment->assignment_month === (int) $date->month) {
                    if ($assignment->pirep_id && (string) $assignment->pirep_id !== $id) continue;
                    $this->put($expected, 'assignment:'.$assignment->id, 'assignment', 'Monthly assignment · '.$pirep->ident, $rates['assignment'], $date, $id);
                }
            }
            foreach ($missionRows as $mission) {
                if ((int) $mission->mission_year !== (int) $date->year || (int) $mission->mission_month !== (int) $date->month) continue;
                if ($mission->pirep_id && (string) $mission->pirep_id !== $id) continue;
                if ($mission->mission_valid && $date->greaterThan(Carbon::parse($mission->mission_valid))) continue;
                if ($mission->aircraft_id && (int) $mission->aircraft_id !== (int) $pirep->aircraft_id) continue;
                if (strtoupper((string) $mission->dpt_airport_id) !== strtoupper((string) $pirep->dpt_airport_id)
                    || strtoupper((string) $mission->arr_airport_id) !== $airport) continue;
                $maintenanceMission = (int) $mission->mission_type === 2;
                $missionPoints = $maintenanceMission ? (int) round($rates['mission'] * 1.5) : $rates['mission'];
                $this->put($expected, 'mission:'.$mission->id, 'mission', $maintenanceMission ? 'Maintenance positioning mission' : 'Aircraft rebase mission', $missionPoints, $date, $id);
            }
            foreach ($charterRows as $charter) {
                if ((string) $charter->flight_id !== (string) $pirep->flight_id) continue;
                if ($charter->pirep_id && (string) $charter->pirep_id !== $id) continue;
                $priority = in_array($charter->priority, ['low', 'urgent'], true) ? $charter->priority : 'normal';
                $this->put($expected, 'charter:'.$charter->id, 'mission',
                    ucfirst($priority).' priority charter · '.$pirep->ident, (int) $rates['charter_'.$priority], $date, $id);
            }
            $code = (string) $pirep->route_code;
            if ($code && isset($tourCodes[$code]) && $pirep->route_leg !== null) {
                $leg = (string) $pirep->route_leg;
                if (!isset($tourProgress[$code][$leg])) {
                    $tourProgress[$code][$leg] = ['date' => $date, 'pirep_id' => $id];
                    $this->put($expected, "tour-leg:$userId:$code:$leg", 'tour', 'Tour '.$code.' · leg '.$leg, $rates['tour_leg'], $date, $id);
                }
            }
        }

        foreach ($tourProgress as $code => $legs) {
            if (count($legs) >= (int) ($tourLegCounts[$code] ?? PHP_INT_MAX)) {
                $last = collect($legs)->sortBy('date')->last();
                $this->put($expected, "tour-complete:$userId:$code", 'tour', 'Completed tour '.$code, $rates['tour_complete'], $last['date'], $last['pirep_id']);
            }
        }
        foreach ($weeks as $week => $dates) {
            if (count($dates) >= 3) {
                $third = $dates[2];
                $this->put($expected, "week:$userId:$week", 'consistency', 'Three flights in one week', $rates['weekly_consistency'], $third['date'], $third['pirep_id']);
            }
        }
        if (Schema::hasTable('event_leg_progress')) {
            $legs = DB::table('event_leg_progress')->where('user_id', $userId)->where('status', 'completed')->whereIn('pirep_id', $pireps->pluck('id'))->get();
            foreach ($legs as $leg) {
                $this->put($expected, 'event-leg:'.$leg->id, 'event', 'Event flight · leg '.$leg->event_leg_id, $rates['event_leg'], Carbon::parse($leg->completed_at ?: $leg->updated_at), (string) $leg->pirep_id);
            }
        }
        if (Schema::hasTable('event_registrations')) {
            foreach (DB::table('event_registrations')->where('user_id', $userId)->where('status', 'completed')->whereNotNull('completed_at')->get() as $registration) {
                if (!Schema::hasTable('event_leg_progress')) continue;
                $registeredLegs = DB::table('event_leg_progress')->where('event_registration_id', $registration->id)->get();
                if ($registeredLegs->isEmpty() && Schema::hasTable('event_challenges')) {
                    $target = DB::table('event_challenges')->find($registration->event_id);
                    if ($target && in_array($target->type,['target_hours','target_flights'],true)) {
                        $eligible=$pireps->filter(fn($p)=>$p->submitted_at && Carbon::parse($p->submitted_at)->between(max($target->start_date,$registration->registered_at),$target->end_date));
                        $value=$target->type==='target_hours' ? $eligible->sum('flight_time')/60 : $eligible->count();
                        if ($eligible->isNotEmpty() && $value >= $target->target_value) {
                            $this->put($expected,'event-complete:'.$registration->id,'event','Completed event #'.$registration->event_id,
                                $rates['event_complete'],Carbon::parse($registration->completed_at),(string)$eligible->last()->id);
                        }
                    }
                    continue;
                }
                if ($registeredLegs->isEmpty() || $registeredLegs->contains(function ($leg) use ($pireps) {
                    return $leg->status !== 'completed' || !$leg->pirep_id || !$pireps->contains('id', $leg->pirep_id);
                })) continue;
                $lastLeg = $registeredLegs->sortBy('completed_at')->last();
                $this->put($expected, 'event-complete:'.$registration->id, 'event', 'Completed event #'.$registration->event_id, $rates['event_complete'], Carbon::parse($registration->completed_at), (string) $lastLeg->pirep_id);
            }
        }

        foreach (DB::table('jetsgo_point_spends')->where('user_id', $userId)->get() as $spend) {
            $rateKey = $spend->category === 'jumpseat' ? 'jumpseat_cost' : 'aircraft_transfer_cost';
            $this->put($expected, 'spend:'.$spend->id, $spend->category, $spend->label,
                -(int) $rates[$rateKey], Carbon::parse($spend->occurred_at));
        }
        foreach (DB::table('jetsgo_point_commitments')->where('user_id', $userId)->whereIn('status', ['completed', 'missed'])->get() as $commitment) {
            $completed = $commitment->status === 'completed';
            $this->put($expected, 'commitment:'.$commitment->id, $completed ? 'commitment' : 'no_show',
                $completed ? 'Flight commitment completed' : 'Missed flight commitment',
                $completed ? (int) $rates['commitment_bonus'] : -(int) $rates['commitment_no_show'],
                Carbon::parse($commitment->settled_at ?: $commitment->due_at), $completed ? $commitment->pirep_id : null);
        }

        foreach (DB::table('jetsgo_point_waivers')->where('user_id', $userId)->whereNull('restored_at')->pluck('award_key') as $waivedKey) {
            unset($expected[$waivedKey]);
        }
        $penaltyTotals = [];
        $penaltyKeys = array_keys(array_filter($expected, function ($entry) {
            return in_array($entry['category'], ['hard_landing', 'no_show'], true);
        }));
        usort($penaltyKeys, function ($a, $b) use ($expected) {
            return Carbon::parse($expected[$a]['earned_at'])->getTimestamp() <=> Carbon::parse($expected[$b]['earned_at'])->getTimestamp();
        });
        foreach ($penaltyKeys as $key) {
            $entry = $expected[$key];
            $month = Carbon::parse($entry['earned_at'])->format('Y-m');
            $remaining = max(0, (int) $rates['penalty_monthly_cap'] - ($penaltyTotals[$month] ?? 0));
            $charged = min(abs($entry['points']), $remaining);
            $penaltyTotals[$month] = ($penaltyTotals[$month] ?? 0) + $charged;
            if ($charged === 0) unset($expected[$key]);
            else $expected[$key]['points'] = -$charged;
        }
        DB::transaction(function () use ($userId, $expected) {
            $existing = DB::table('jetsgo_pilot_points')->where('user_id', $userId)->get()->keyBy('award_key');
            foreach ($expected as $key => $entry) {
                $current = $existing->get($key);
                if (!$current || (int) $current->points !== $entry['points'] || (string) $current->pirep_id !== (string) $entry['pirep_id'] || $current->revoked_at) {
                    DB::table('jetsgo_pilot_points')->updateOrInsert(['award_key' => $key], $entry + ['updated_at' => now()]);
                }
            }
            foreach ($existing as $key => $entry) {
                if (!isset($expected[$key]) && !$entry->revoked_at) DB::table('jetsgo_pilot_points')->where('id', $entry->id)->update(['revoked_at' => now(), 'updated_at' => now()]);
            }
            DB::table('jetsgo_points_sync_state')->updateOrInsert(['user_id' => $userId], [
                'scoring_version' => self::SCORING_VERSION, 'updated_at' => now(),
            ]);
        });
    }

    public function performanceAnalysis(Pirep $pirep): array
    {
        $rates = $this->rates();
        return [
            'time' => $this->timeBands($pirep, (int) $rates['hour']),
            'landing' => $this->landingAssessment($pirep, (int) $rates['landing']),
            'fuel' => $this->fuelAssessment($pirep, (int) $rates['fuel_efficiency']),
        ];
    }

    private function timeBands(Pirep $pirep, int $hourRate): array
    {
        $minutes = max(0, min(720, (int) $pirep->flight_time));
        $bands = [
            ['key' => '0-1', 'from' => 0, 'to' => 60, 'factor' => 1, 'label' => 'First hour'],
            ['key' => '1-3', 'from' => 60, 'to' => 180, 'factor' => 1, 'label' => 'Hours 1–3'],
            ['key' => '3-5', 'from' => 180, 'to' => 300, 'factor' => .8, 'label' => 'Hours 3–5'],
            ['key' => '5-12', 'from' => 300, 'to' => 720, 'factor' => .5, 'label' => 'After 5 hours (capped at 12h)'],
        ];
        $result = [];
        foreach ($bands as $band) {
            $flown = max(0, min($minutes, $band['to']) - $band['from']);
            if (!$flown) continue;
            $result[] = [
                'key' => $band['key'],
                'label' => 'Flight time · '.$band['label'].' · '.intdiv($flown, 60).'h '.($flown % 60).'m',
                'points' => (int) floor($flown * $hourRate * $band['factor'] / 60),
            ];
        }
        return $result;
    }

    private function landingAssessment(Pirep $pirep, int $maxPoints): array
    {
        if ((int) $pirep->source !== PirepSource::ACARS || !is_numeric($pirep->landing_rate) || (float) $pirep->landing_rate >= 0) {
            return ['label' => 'Landing · no ACARS descent rate', 'metric' => 'Not scored', 'note' => 'An ACARS-recorded touchdown rate is required.', 'points' => 0];
        }
        $rate = (int) round(abs((float) $pirep->landing_rate));
        $factor = $rate >= 60 && $rate < 150 ? 1 : ($rate < 250 && $rate >= 150 ? .8 : ($rate < 350 && $rate >= 250 ? .5 : ($rate < 450 && $rate >= 350 ? .2 : 0)));
        $note = $rate < 60 ? 'Below the scoring window; very soft readings may reflect a float or unreliable sample.'
            : ($rate >= 450 ? 'Firm touchdown; no smooth-landing bonus.' : 'Within the recorded landing-rate scoring band.');
        return [
            'label' => 'Landing · '.number_format($rate).' ft/min',
            'metric' => number_format($rate).' ft/min',
            'note' => $note,
            'points' => (int) round($maxPoints * $factor),
        ];
    }

    private function fuelAssessment(Pirep $pirep, int $maxPoints): array
    {
        $unavailable = ['label' => 'Fuel efficiency · no comparable plan', 'metric' => 'Not scored',
            'note' => 'Requires ACARS fuel use and a saved SimBrief trip-fuel plan.', 'points' => 0];
        if ((int) $pirep->source !== PirepSource::ACARS || !$pirep->simbrief || !$pirep->fuel_used || !$pirep->block_fuel) return $unavailable;
        $xml = $pirep->simbrief->xml;
        if (!$xml) return $unavailable;
        if (strtoupper((string) ($xml->origin->icao_code ?? '')) !== strtoupper((string) $pirep->dpt_airport_id)
            || strtoupper((string) ($xml->destination->icao_code ?? '')) !== strtoupper((string) $pirep->arr_airport_id)) {
            return ['label' => 'Fuel efficiency · plan route differs', 'metric' => 'Not scored',
                'note' => 'The saved SimBrief origin and destination must match this PIREP.', 'points' => 0];
        }
        $unit = strtolower(trim((string) ($xml->params->units ?? '')));
        $unit = in_array($unit, ['kg', 'kgs'], true) ? 'kg' : (in_array($unit, ['lb', 'lbs'], true) ? 'lbs' : null);
        $trip = (float) ($xml->fuel->enroute_burn ?? 0);
        $taxi = max(0, (float) ($xml->fuel->taxi ?? 0));
        if (!$unit || $trip <= 0) return $unavailable;
        $planned = Fuel::make($trip + $taxi, $unit)->internal();
        $reserve = Fuel::make(max(0, (float) ($xml->fuel->reserve ?? 0)), $unit)->internal();
        $plannedRamp = Fuel::make(max(0, (float) ($xml->fuel->plan_ramp ?? 0)), $unit)->internal();
        $used = (float) $pirep->fuel_used->internal();
        $loaded = (float) $pirep->block_fuel->internal();
        if ($plannedRamp > 0 && abs($loaded - $plannedRamp) / $plannedRamp > .25) {
            return ['label' => 'Fuel efficiency · uplift differs from plan', 'metric' => 'Not scored',
                'note' => 'Recorded block fuel differs from the dispatch plan by more than 25%.', 'points' => 0];
        }
        if ($planned <= 0 || $used <= 0 || $loaded <= 0 || $used > $loaded || $loaded - $used < $reserve) {
            return ['label' => 'Fuel efficiency · incomplete fuel record', 'metric' => 'Not scored',
                'note' => 'Fuel used must be positive and leave the planned final reserve onboard.', 'points' => 0];
        }
        $percent = (int) round($used / $planned * 100);
        $factor = $percent >= 90 && $percent < 95 ? 1 : ($percent >= 95 && $percent <= 100 ? .8 : ($percent > 100 && $percent <= 105 ? .4 : 0));
        $note = $percent < 90 ? 'More than 10% below plan; excluded until the data can be reviewed.'
            : ($percent > 105 ? 'More than 5% above planned burn.' : 'Compared with SimBrief trip and taxi fuel, with final reserve protected.');
        return [
            'label' => 'Fuel efficiency · '.$percent.'% of planned burn',
            'metric' => $percent.'% of plan',
            'note' => $note,
            'detail' => number_format($used).' / '.number_format($planned).' '.strtoupper(config('phpvms.internal_units.fuel')).' used versus planned',
            'points' => (int) round($maxPoints * $factor),
        ];
    }

    private function put(array &$expected, string $key, string $category, string $label, int $points, Carbon $date, ?string $pirepId = null): void
    {
        if ($points === 0) return;
        $expected[$key] = ['user_id' => $this->syncingUserId, 'pirep_id' => $pirepId, 'award_key' => $key, 'category' => $category,
            'label' => $label, 'points' => $points, 'earned_at' => $date, 'revoked_at' => null];
    }
}
