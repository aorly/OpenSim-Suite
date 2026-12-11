<?php

namespace Modules\OpenSimCrewlink\Models;

use App\Contracts\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedCockpitRequest extends Model
{
    public $table = 'shared_cockpit_requests';

    protected $fillable = [
        'listing_id',
        'user_id',
        'proposed_role',
        'discord_tag',
        'message',
        'status',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(SharedCockpitListing::class, 'listing_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
