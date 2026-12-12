<?php

namespace Modules\OpenSimCharter\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\OpenSimCharter\Services\CharterGeneratorService;

class CharterRequest extends Model
{
    public function getDataQualityIssuesAttribute(): array
    {
        return \Modules\OpenSimCharter\Services\CharterValidationService::issues(
            (string) $this->dpt_airport_id, (string) $this->arr_airport_id,
            (int) $this->pax_count, (float) $this->cargo_kg, $this->aircraft
        );
    }
    protected $table = 'charter_requests';

    protected $fillable = [
        'title',
        'description',
        'dpt_airport_id',
        'arr_airport_id',
        'aircraft_id',
        'aircraft_type',
        'pax_count',
        'cargo_kg',
        'priority',
        'status',
        'posted_by_user_id',
        'accepted_by_user_id',
        'flight_id',
        'pirep_id',
        'accepted_at',
        'completed_at',
        'expires_at',
    ];

    protected $casts = [
        'accepted_at'  => 'datetime',
        'completed_at' => 'datetime',
        'expires_at'   => 'datetime',
    ];

    /**
     * The designated fleet aircraft (if set)
     */
    public function aircraft()
    {
        return $this->belongsTo(\App\Models\Aircraft::class, 'aircraft_id');
    }

    /**
     * The admin/ops user who posted this charter.
     */
    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by_user_id');
    }

    /**
     * The pilot who accepted this charter.
     */
    public function pilot()
    {
        return $this->belongsTo(User::class, 'accepted_by_user_id');
    }

    /**
     * Scope: only open charters that haven't expired.
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open')
                     ->where(function ($q) {
                         $q->whereNull('expires_at')
                           ->orWhere('expires_at', '>', now());
                     });
    }

    /**
     * Clean narrative description without telemetry lines
     */
    public function getCleanDescriptionAttribute(): string
    {
        $desc = $this->description ?? '';
        $lines = explode("\n", $desc);
        $clean = [];
        foreach ($lines as $line) {
            if (!str_starts_with(trim($line), '■')) {
                $clean[] = $line;
            }
        }
        return trim(implode("\n", $clean));
    }

    public function getDistanceNmAttribute(): ?int
    {
        $distance = app(\Modules\OpenSimCharter\Services\CharterRangeService::class)
            ->distance($this->dpt_airport_id,$this->arr_airport_id);
        return $distance === null ? null : (int)round($distance);
    }

    public function getFlightTimeEstAttribute(): string
    {
        if(!$this->aircraft)return 'Not verified';
        $plan=app(\Modules\OpenSimCharter\Services\CharterRangeService::class)->analysis($this->aircraft,$this->dpt_airport_id,$this->arr_airport_id);
        if(!$plan['allowed'])return 'Outside verified range';
        $minutes=$plan['minutes'];
        return intdiv($minutes,60).'h '.($minutes%60).'m';
    }
}
