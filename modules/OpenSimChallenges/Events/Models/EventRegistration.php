<?php

namespace Modules\OpenSimChallenges\Events\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventRegistration extends Model
{
    protected $table = 'event_registrations';

    protected $fillable = [
        'event_id',
        'user_id',
        'status',
        'progress_percent',
        'legs_completed_count',
        'award_granted',
        'award_granted_at',
        'registered_at',
        'completed_at',
    ];

    protected $casts = [
        'progress_percent'     => 'integer',
        'legs_completed_count' => 'integer',
        'award_granted'        => 'boolean',
        'award_granted_at'     => 'datetime',
        'registered_at'        => 'datetime',
        'completed_at'         => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function legProgress(): HasMany
    {
        return $this->hasMany(EventLegProgress::class, 'event_registration_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
