<?php

namespace Modules\OpenSimCabin\Models;

use App\Contracts\Model;
use App\Models\Airport;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaxFlightReview extends Model
{
    public $table = 'pax_flight_reviews';

    protected $fillable = [
        'pirep_id',
        'user_id',
        'flight_number',
        'dpt_airport_id',
        'arr_airport_id',
        'pax_count',
        'cargo_weight',
        'satisfaction_score',
        'comfort_rating',
        'landing_rating',
        'purser_name',
        'purser_report',
        'passenger_reviews',
        'cargo_condition',
    ];

    protected $casts = [
        'passenger_reviews' => 'array',
        'satisfaction_score' => 'integer',
        'pax_count' => 'integer',
        'cargo_weight' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }

    public function dpt_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'dpt_airport_id');
    }

    public function arr_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arr_airport_id');
    }
}
