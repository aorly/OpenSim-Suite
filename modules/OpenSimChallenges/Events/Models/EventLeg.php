<?php

namespace Modules\OpenSimChallenges\Events\Models;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventLeg extends Model
{
    protected $table = 'event_legs';

    protected $fillable = [
        'event_id',
        'leg_number',
        'title',
        'dpt_airport_id',
        'arr_airport_id',
        'route',
        'distance',
        'flight_time',
        'notes',
    ];

    protected $casts = [
        'leg_number'  => 'integer',
        'distance'    => 'float',
        'flight_time' => 'integer',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function dptAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'dpt_airport_id');
    }

    public function arrAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arr_airport_id');
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(EventLegProgress::class, 'event_leg_id');
    }
}
