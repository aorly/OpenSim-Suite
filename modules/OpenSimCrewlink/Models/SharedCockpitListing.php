<?php

namespace Modules\OpenSimCrewlink\Models;

use App\Contracts\Model;
use App\Models\Airport;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SharedCockpitListing extends Model
{
    public $table = 'shared_cockpit_listings';

    protected $fillable = [
        'user_id',
        'flight_number',
        'dpt_airport_id',
        'arr_airport_id',
        'aircraft_type',
        'simulator',
        'connection_tool',
        'departure_time',
        'required_role',
        'discord_tag',
        'notes',
        'status',
        'paired_user_id',
        'paired_role',
    ];

    protected $dates = [
        'departure_time',
        'created_at',
        'updated_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function paired_user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paired_user_id');
    }

    public function dpt_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'dpt_airport_id');
    }

    public function arr_airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arr_airport_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(SharedCockpitRequest::class, 'listing_id');
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === 'open';
    }

    public function getIsPairedAttribute(): bool
    {
        return $this->status === 'paired';
    }
}
