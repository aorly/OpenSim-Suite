<?php

namespace Modules\OpenSimStandplan\Models;

use App\Contracts\Model;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightGateAssignment extends Model
{
    public $table = 'flight_gate_assignments';

    protected $fillable = [
        'flight_id',
        'opensim_bid_id',
        'flight_number',
        'user_id',
        'aircraft_type',
        'dpt_airport_id',
        'arr_airport_id',
        'dpt_gate_id',
        'arr_gate_id',
        'dpt_gate_text',
        'arr_gate_text',
        'status',           // 'assigned', 'boarding', 'departed', 'completed'
        'assigned_at',
        'expires_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'expires_at'  => 'datetime',
    ];

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class, 'flight_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'dpt_airport_id', 'id');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arr_airport_id', 'id');
    }

    public function departureGate(): BelongsTo
    {
        return $this->belongsTo(AirportGate::class, 'dpt_gate_id');
    }

    public function arrivalGate(): BelongsTo
    {
        return $this->belongsTo(AirportGate::class, 'arr_gate_id');
    }
}
