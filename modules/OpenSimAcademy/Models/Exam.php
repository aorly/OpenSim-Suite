<?php

namespace Modules\OpenSimAcademy\Models;

use App\Contracts\Model;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    public $table = 'type_rating_exams';

    protected $fillable = [
        'typerating_id',
        'subfleet_id',
        'title',
        'aircraft_icao',
        'description',
        'pass_percentage',
        'time_limit_mins',
        'question_count',
        'is_active',
        'badge_image',
    ];

    protected $casts = [
        'pass_percentage' => 'integer',
        'time_limit_mins' => 'integer',
        'question_count'  => 'integer',
        'is_active'        => 'boolean',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class, 'exam_id')->orderBy('order', 'asc');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'exam_id')->latest();
    }

    public function typerating(): BelongsTo
    {
        return $this->belongsTo(Typerating::class, 'typerating_id');
    }

    public function subfleet(): BelongsTo
    {
        return $this->belongsTo(Subfleet::class, 'subfleet_id');
    }

    /**
     * Check if a specific user has passed this exam
     */
    public function hasUserPassed(int $userId): bool
    {
        return $this->attempts()
            ->where('user_id', $userId)
            ->where('passed', true)
            ->exists();
    }

    /**
     * Get user's best attempt for this exam
     */
    public function getUserBestAttempt(int $userId)
    {
        return $this->attempts()
            ->where('user_id', $userId)
            ->orderBy('percentage', 'desc')
            ->first();
    }
}
