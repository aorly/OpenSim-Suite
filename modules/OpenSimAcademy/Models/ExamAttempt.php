<?php

namespace Modules\OpenSimAcademy\Models;

use App\Contracts\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttempt extends Model
{
    public $table = 'type_rating_attempts';

    protected $fillable = [
        'user_id',
        'exam_id',
        'score',
        'total_questions',
        'percentage',
        'passed',
        'answers',
        'completed_at',
    ];

    protected $casts = [
        'score'           => 'integer',
        'total_questions' => 'integer',
        'percentage'      => 'float',
        'passed'          => 'boolean',
        'answers'         => 'array',
        'completed_at'    => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    /**
     * Get unique certificate serial for passed attempt
     */
    public function getCertificateCode(): string
    {
        $examCode = strtoupper($this->exam->aircraft_icao ?? 'TR');
        return sprintf('OS-%s-%04d-%06d', $examCode, $this->user_id, $this->id);
    }
}
