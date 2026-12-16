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
        'bid_id',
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

    protected $casts = ['departure_time'=>'datetime'];

    protected $dates = [
        'created_at',
        'updated_at',
    ];

    public function bid(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Bid::class,'bid_id');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('departure_time','>',now('UTC'))->where(function($q){
            $q->whereNull('bid_id')->orWhereHas('bid',fn($bid)=>$bid
                ->whereColumn('bids.user_id','shared_cockpit_listings.user_id')->whereHas('flight'));
        });
    }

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
