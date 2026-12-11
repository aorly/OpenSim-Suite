<?php

namespace Modules\OpenSimLoadsheet\Models;

use App\Models\Aircraft;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CargoManifest extends Model
{
    protected $table = 'cargo_manifests';

    protected $fillable = [
        'flight_id',
        'pirep_id',
        'user_id',
        'aircraft_id',
        'pax_count',
        'bag_count',
        'cargo_kg',
        'fuel_kg',
        'pax_weight_kg',
        'bag_weight_kg',
        'payload_kg',
        'zfw_kg',
        'tow_kg',
        'cg_pct',
        'notes',
    ];

    protected $casts = [
        'pax_count'     => 'integer',
        'bag_count'     => 'integer',
        'cargo_kg'      => 'integer',
        'fuel_kg'       => 'integer',
        'pax_weight_kg' => 'integer',
        'bag_weight_kg' => 'integer',
        'payload_kg'    => 'integer',
        'zfw_kg'        => 'integer',
        'tow_kg'        => 'integer',
        'cg_pct'        => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }

    public function aircraft()
    {
        return $this->belongsTo(Aircraft::class, 'aircraft_id');
    }

    public function pirep()
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }
}
