<?php

namespace Modules\OpenSimChallenges\Events\Models;

use App\Models\Award;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $table = 'event_challenges';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'banner_url',
        'badge_image_url',
        'award_id',
        'type',
        'target_value',
        'start_date',
        'end_date',
        'status',
        'is_public',
        'route_code',
        'created_by_user_id',
    ];

    protected $casts = [
        'start_date'   => 'datetime',
        'end_date'     => 'datetime',
        'is_public'    => 'boolean',
        'target_value' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->title) . '-' . Str::random(5);
            }
        });
    }

    /**
     * Associated Award in phpVMS
     */
    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class, 'award_id');
    }

    /**
     * Admin/creator user
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Tour event legs
     */
    public function legs(): HasMany
    {
        return $this->hasMany(EventLeg::class, 'event_id')->orderBy('leg_number', 'asc');
    }

    /**
     * Pilot registrations
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'event_id');
    }

    /**
     * Participating users
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_registrations', 'event_id', 'user_id')
                    ->withPivot(['status', 'progress_percent', 'legs_completed_count', 'award_granted', 'registered_at', 'completed_at'])
                    ->withTimestamps();
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                     ->where('start_date', '<=', Carbon::now())
                     ->where('end_date', '>=', Carbon::now());
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'active')
                     ->where('start_date', '>', Carbon::now());
    }

    public function scopePast($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'completed')
              ->orWhere('status', 'archived')
              ->orWhere('end_date', '<', Carbon::now());
        });
    }

    /**
     * Helper status getters
     */
    public function isActive(): bool
    {
        $now = Carbon::now();
        return $this->status === 'active' && $this->start_date <= $now && $this->end_date >= $now;
    }

    public function isOpen(): bool
    {
        return $this->isActive();
    }

    public function isUpcoming(): bool
    {
        return $this->status === 'active' && $this->start_date > Carbon::now();
    }

    public function isPast(): bool
    {
        return $this->status === 'completed' || $this->status === 'archived' || $this->end_date < Carbon::now();
    }

    public function getTotalDistanceAttribute(): int
    {
        if ($this->relationLoaded('legs')) {
            return (int) $this->legs->sum('distance');
        }

        return (int) $this->legs()->sum('distance');
    }

    public function getLegsCountAttribute(): int
    {
        if ($this->relationLoaded('legs')) {
            return $this->legs->count();
        }

        return $this->legs()->count();
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isActive()) return 'ACTIVE';
        if ($this->isUpcoming()) return 'UPCOMING';
        return 'COMPLETED';
    }

    public function getEffectiveBadgeUrlAttribute(): ?string
    {
        if ($this->badge_image_url) {
            return $this->badge_image_url;
        }

        if ($this->award && $this->award->image_url) {
            return $this->award->image_url;
        }

        return null;
    }
}
