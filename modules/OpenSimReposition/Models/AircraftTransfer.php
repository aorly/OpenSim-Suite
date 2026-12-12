<?php

namespace Modules\OpenSimReposition\Models;

use App\Contracts\Model;
use App\Models\Aircraft;
use App\Models\User;

class AircraftTransfer extends Model
{
    protected $table = 'jetsgo_aircraft_transfers';
    protected $guarded = ['id'];
    protected $casts = [
        'amount_minor' => 'integer', 'pricing' => 'array', 'distance_nm' => 'float',
        'completed_at' => 'datetime', 'points_recorded_at' => 'datetime', 'points_synced_at' => 'datetime',
    ];

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class);
    }

    public function pilot()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
