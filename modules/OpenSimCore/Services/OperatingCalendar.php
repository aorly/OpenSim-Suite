<?php

namespace Modules\OpenSimCore\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class OperatingCalendar
{
    public function day($date = null): CarbonImmutable
    {
        return ($date instanceof \DateTimeInterface ? CarbonImmutable::instance($date) : CarbonImmutable::parse($date ?? 'now', 'UTC'))->utc()->startOfDay();
    }

    public function apply(Builder $query, $date = null): Builder
    {
        $day = $this->day($date);
        $column = fn ($name) => $query->getModel()->qualifyColumn($name);
        $bit = 1 << ($day->dayOfWeekIso - 1);
        return $query->where($column('active'), true)->where($column('visible'), true)
            ->where(fn ($q) => $q->whereNull($column('start_date'))->orWhereDate($column('start_date'), '<=', $day->toDateString()))
            ->where(fn ($q) => $q->whereNull($column('end_date'))->orWhereDate($column('end_date'), '>=', $day->toDateString()))
            ->where(fn ($q) => $q->whereNull($column('days'))->orWhere($column('days'), 0)->orWhereRaw('('.$column('days').' & ?) <> 0', [$bit]));
    }

    public function reason($flight, $date = null): ?string
    {
        $day = $this->day($date);
        if (!$flight->active) return 'This flight is inactive.';
        if (!$flight->visible) return 'This flight is not currently published for reservation.';
        $start = $flight->getRawOriginal('start_date');
        $end = $flight->getRawOriginal('end_date');
        foreach (['start' => $start, 'end' => $end] as $kind => $value) {
            if ($value === null || $value === '') continue;
            $bound = \DateTimeImmutable::createFromFormat('!Y-m-d', substr((string) $value, 0, 10), new \DateTimeZone('UTC'));
            $errors = \DateTimeImmutable::getLastErrors();
            if (!$bound || ($errors && ($errors['warning_count'] || $errors['error_count']))) return 'The operating dates need an administrator review.';
            if ($kind === 'start' && $day->toDateString() < $bound->format('Y-m-d')) return 'Published for another day: operations start '.$bound->format('d M Y').' UTC.';
            if ($kind === 'end' && $day->toDateString() > $bound->format('Y-m-d')) return 'This operating season ended on '.$bound->format('d M Y').' UTC.';
        }
        $mask = (int) $flight->days;
        if ($mask && !($mask & (1 << ($day->dayOfWeekIso - 1)))) return 'Published for another day: this flight does not operate on '.$day->format('l').' UTC.';
        return null;
    }

    public function reasonForPilot($flight, \App\Models\User $pilot, $date = null): ?string
    {
        if ($flight->user_id && (int)$flight->user_id !== (int)$pilot->id) return 'This private flight belongs to another pilot.';
        if ($flight->user_id && !$flight->visible) {
            $private = clone $flight;
            $private->visible = true;
            return $this->reason($private, $date);
        }
        return $this->reason($flight, $date);
    }

    public function operates($flight, $date = null): bool
    {
        return $this->reason($flight, $date) === null;
    }
}
