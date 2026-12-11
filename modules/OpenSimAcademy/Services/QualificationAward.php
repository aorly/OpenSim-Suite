<?php
namespace Modules\OpenSimAcademy\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\OpenSimAcademy\Models\{Exam,ExamAttempt};

class QualificationAward
{
    public function record(Exam $exam, User $pilot, array $result): ExamAttempt
    {
        return DB::transaction(function () use ($exam,$pilot,$result) {
            // Same lock order for every award. No duplicate pilot/rating pivot writes.
            User::whereKey($pilot->id)->lockForUpdate()->firstOrFail();
            $current=Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->is_active,409,'This exam is no longer active.');
            $attempt=ExamAttempt::create($result+['user_id'=>$pilot->id,'exam_id'=>$current->id]);
            // Administrators explicitly link the qualification. Never create fleet access from a title.
            if ($attempt->passed && $current->typerating_id) {
                $rating=$current->typerating;
                abort_unless($rating && $rating->active,409,'The linked qualification is unavailable.');
                $pilot->typeratings()->syncWithoutDetaching([$rating->id]);
            }
            return $attempt;
        });
    }
}
