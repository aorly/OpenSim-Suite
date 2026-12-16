<?php

namespace Modules\OpenSimChallenges\Events\Models;

use App\Models\Pirep;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventLegProgress extends Model
{
    protected $table = 'event_leg_progress';

    protected $fillable = [
        'event_registration_id',
        'event_leg_id',
        'user_id',
        'pirep_id',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    public function leg(): BelongsTo
    {
        return $this->belongsTo(EventLeg::class, 'event_leg_id');
    }

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
