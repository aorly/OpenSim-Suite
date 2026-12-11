<?php

namespace Modules\OpenSimAcademy\Http\Controllers;

use App\Contracts\Controller;
use App\Models\Subfleet;
use App\Models\Typerating;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\OpenSimAcademy\Models\Exam;
use Modules\OpenSimAcademy\Models\ExamAttempt;
use Modules\OpenSimAcademy\Models\ExamQuestion;


class ExamController extends Controller
{
    public function __construct()
    {
        // Auto-seed default exams if database table exists and is empty
        // Exams are configured by administrators; reads never seed the database.
    }

    /**
     * Display the Type Rating Academy & Fleet Unlock portal
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $exams = Exam::with(['typerating', 'subfleet', 'questions'])
            ->where('is_active', true)
            ->get();

        // Check user type ratings
        $userTypeRatingIds = $user ? $user->typeratings()->pluck('typeratings.id')->toArray() : [];

        // Recent attempts by this pilot
        $recentAttempts = $user ? ExamAttempt::with('exam')
            ->where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get() : collect();

        // All fleet subfleets to show locked vs unlocked status
        $subfleets = Subfleet::with(['aircraft', 'typeratings'])->get();

        if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
            $userRatings = $user ? $user->typeratings()->get()->map(function ($tr) {
                return [
                    'id'          => $tr->id,
                    'name'        => $tr->name,
                    'type'        => $tr->type,
                    'description' => $tr->description,
                ];
            }) : [];

            $examsList = $exams->map(function ($exam) use ($user, $userTypeRatingIds) {
                $bestAttempt = $user ? $exam->getUserBestAttempt($user->id) : null;
                $isQualified = $user ? ($exam->hasUserPassed($user->id) || ($exam->typerating_id && in_array($exam->typerating_id, $userTypeRatingIds))) : false;

                return [
                    'id'              => $exam->id,
                    'title'           => $exam->title,
                    'aircraft_icao'   => $exam->aircraft_icao,
                    'description'     => $exam->description,
                    'pass_percentage' => (int) $exam->pass_percentage,
                    'time_limit_mins' => (int) $exam->time_limit_mins,
                    'question_count'  => $exam->questions->count(),
                    'badge_image'     => $exam->badge_image,
                    'is_active'       => (bool) $exam->is_active,
                    'is_qualified'    => (bool) $isQualified,
                    'subfleet'        => $exam->subfleet ? [
                        'id'   => $exam->subfleet->id,
                        'name' => $exam->subfleet->name,
                        'type' => $exam->subfleet->type,
                    ] : null,
                    'best_attempt'    => $bestAttempt ? [
                        'id'              => $bestAttempt->id,
                        'score'           => (int) $bestAttempt->score,
                        'total_questions' => (int) $bestAttempt->total_questions,
                        'percentage'      => (float) $bestAttempt->percentage,
                        'passed'          => (bool) $bestAttempt->passed,
                        'completed_at'    => $bestAttempt->completed_at ? $bestAttempt->completed_at->toIso8601String() : null,
                    ] : null,
                ];
            });

            $attemptsList = $recentAttempts->map(function ($attempt) {
                return [
                    'id'              => $attempt->id,
                    'exam_id'         => $attempt->exam_id,
                    'exam_title'      => optional($attempt->exam)->title,
                    'aircraft_icao'   => optional($attempt->exam)->aircraft_icao ?: 'TR',
                    'score'           => (int) $attempt->score,
                    'total_questions' => (int) $attempt->total_questions,
                    'percentage'      => (float) $attempt->percentage,
                    'passed'          => (bool) $attempt->passed,
                    'completed_at'    => $attempt->completed_at ? $attempt->completed_at->toIso8601String() : ($attempt->created_at ? $attempt->created_at->toIso8601String() : null),
                    'completed_human' => $attempt->completed_at ? $attempt->completed_at->format('d M Y, H:i') : ($attempt->created_at ? $attempt->created_at->format('d M Y, H:i') : null),
                    'certificate_url' => $attempt->passed ? route('typerating-exams.certificate', [$attempt->id]) : null,
                ];
            });

            $csrf = function_exists('csrf_token') && app()->bound('session') ? csrf_token() : null;

            return response()->json([
                'success'           => true,
                'pilot'             => $user ? [
                    'id'           => $user->id,
                    'name'         => $user->name_private ?? $user->name,
                    'ident'        => $user->ident,
                    'rating_count' => count($userTypeRatingIds),
                ] : null,
                'stats'             => [
                    'total_exams'        => $exams->count(),
                    'qualified_aircraft' => $exams->filter(fn ($exam) => $user && ($exam->hasUserPassed($user->id) || ($exam->typerating_id && in_array($exam->typerating_id, $userTypeRatingIds))))->count(),
                    'recent_attempts'    => $recentAttempts->count(),
                    'type_ratings_held'  => count($userTypeRatingIds),
                ],
                'exams'             => $examsList,
                'user_type_ratings' => $userRatings,
                'recent_attempts'   => $attemptsList,
                'csrf_token'        => $csrf,
            ]);
        }

        return view('TypeRatingExams::index', [
            'user'              => $user,
            'exams'             => $exams,
            'userTypeRatingIds' => $userTypeRatingIds,
            'recentAttempts'    => $recentAttempts,
            'subfleets'         => $subfleets,
        ]);
    }

    /**
     * Start / take an aircraft type rating exam
     */
    public function take(Request $request, Exam $exam)
    {
        $user = Auth::user();

        // Check if exam is active
        if (!$exam->is_active) {
            if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'This type rating exam is currently offline.'], 404);
            }
            if (function_exists('flash') && app()->bound('flash')) {
                flash()->error('This type rating exam is currently offline.');
            }
            return redirect()->route('typerating-exams.index');
        }

        // Questions for the exam
        $questions = $exam->questions;
        if ($questions->isEmpty()) {
            if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'No questions are currently configured for this exam.'], 404);
            }
            if (function_exists('flash') && app()->bound('flash')) {
                flash()->warning('No questions are currently configured for this exam.');
            }
            return redirect()->route('typerating-exams.index');
        }

        if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
            $userTypeRatingIds = $user ? $user->typeratings()->pluck('typeratings.id')->toArray() : [];
            $isQualified = $user ? ($exam->hasUserPassed($user->id) || ($exam->typerating_id && in_array($exam->typerating_id, $userTypeRatingIds))) : false;
            $bestAttempt = $user ? $exam->getUserBestAttempt($user->id) : null;

            $questionsPayload = $questions->map(function ($q, $index) {
                return [
                    'id'          => $q->id,
                    'order'       => $q->order ?: ($index + 1),
                    'question'    => $q->question,
                    'option_a'    => $q->option_a,
                    'option_b'    => $q->option_b,
                    'option_c'    => $q->option_c,
                    'option_d'    => $q->option_d,
                ];
            });

            $csrf = function_exists('csrf_token') && app()->bound('session') ? csrf_token() : null;

            return response()->json([
                'success'      => true,
                'exam'         => [
                    'id'              => $exam->id,
                    'title'           => $exam->title,
                    'aircraft_icao'   => $exam->aircraft_icao,
                    'description'     => $exam->description,
                    'pass_percentage' => (int) $exam->pass_percentage,
                    'time_limit_mins' => (int) $exam->time_limit_mins,
                    'question_count'  => $questions->count(),
                    'is_qualified'    => (bool) $isQualified,
                ],
                'questions'    => $questionsPayload,
                'best_attempt' => $bestAttempt ? [
                    'id'         => $bestAttempt->id,
                    'percentage' => (float) $bestAttempt->percentage,
                    'passed'     => (bool) $bestAttempt->passed,
                ] : null,
                'csrf_token'   => $csrf,
            ]);
        }

        return view('TypeRatingExams::take', [
            'user'      => $user,
            'exam'      => $exam,
            'questions' => $questions,
        ]);
    }

    /**
     * Submit and grade exam answers
     */
    public function submit(Request $request, Exam $exam)
    {
        $user = Auth::user();
        $questions = $exam->questions;

        if ($questions->isEmpty()) {
            if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Exam has no questions to grade.'], 400);
            }
            if (function_exists('flash') && app()->bound('flash')) {
                flash()->error('Exam has no questions to grade.');
            }
            return redirect()->route('typerating-exams.index');
        }

        abort_unless($exam->is_active, 404);
        $request->validate(['answers' => 'required|array', 'answers.*' => 'nullable|string|in:A,B,C,D']);
        $answers = $request->input('answers', []);
        $correctCount = 0;
        $totalCount = $questions->count();
        $gradedRecord = [];

        foreach ($questions as $q) {
            $userChoice = strtoupper($answers[$q->id] ?? '');
            $isCorrect = ($userChoice === strtoupper($q->correct_option));

            if ($isCorrect) {
                $correctCount++;
            }

            $gradedRecord[$q->id] = [
                'question_id'    => $q->id,
                'question'       => $q->question,
                'user_choice'    => $userChoice,
                'correct_choice' => $q->correct_option,
                'is_correct'     => $isCorrect,
                'explanation'    => $q->explanation,
            ];
        }

        $percentage = ($totalCount > 0) ? round(($correctCount / $totalCount) * 100, 1) : 0;
        $passed = ($percentage >= $exam->pass_percentage);

        $attempt = app(\Modules\OpenSimAcademy\Services\QualificationAward::class)->record($exam,$user,[
            'score'=>$correctCount,'total_questions'=>$totalCount,'percentage'=>$percentage,
            'passed'=>$passed,'answers'=>$gradedRecord,'completed_at'=>Carbon::now('UTC'),
        ]);

        if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
            return response()->json([
                'success'         => true,
                'passed'          => $passed,
                'score'           => $correctCount,
                'total_questions' => $totalCount,
                'percentage'      => $percentage,
                'pass_percentage' => $exam->pass_percentage,
                'attempt_id'      => $attempt->id,
                'graded_record'   => array_values($gradedRecord),
                'message'         => $passed
                    ? "Congratulations! You passed with {$percentage}% on this {$exam->aircraft_icao} exam!"
                    : "Exam incomplete: {$percentage}% achieved (minimum {$exam->pass_percentage}% required). Review feedback and retake when ready.",
                'certificate_url' => $passed ? route('typerating-exams.certificate', [$attempt->id]) : null,
                'result_url'      => route('typerating-exams.result', [$attempt->id]),
            ]);
        }

        return redirect()->route('typerating-exams.result', [$attempt->id]);
    }

    /**
     * View exam result and debrief
     */
    public function result(Request $request, ExamAttempt $attempt)
    {
        $user = Auth::user();

        // Authorize view
        if ($user && $attempt->user_id !== $user->id && (method_exists($user, 'hasRole') ? !$user->hasRole('admin') : true)) {
            if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized access to exam result.'], 403);
            }
            abort(403, 'Unauthorized access to exam result.');
        }

        $attempt->load(['exam.typerating', 'exam.subfleet', 'user']);

        if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
            return response()->json([
                'success' => true,
                'attempt' => [
                    'id'              => $attempt->id,
                    'score'           => (int) $attempt->score,
                    'total_questions' => (int) $attempt->total_questions,
                    'percentage'      => (float) $attempt->percentage,
                    'passed'          => (bool) $attempt->passed,
                    'completed_at'    => $attempt->completed_at ? $attempt->completed_at->toIso8601String() : null,
                    'completed_human' => $attempt->completed_at ? $attempt->completed_at->format('d M Y, H:i') : null,
                    'certificate_code'=> $attempt->getCertificateCode(),
                    'answers'         => is_array($attempt->answers) ? array_values($attempt->answers) : [],
                ],
                'exam'    => [
                    'id'              => optional($attempt->exam)->id,
                    'title'           => optional($attempt->exam)->title,
                    'aircraft_icao'   => optional($attempt->exam)->aircraft_icao,
                    'pass_percentage' => (int) optional($attempt->exam)->pass_percentage,
                    'description'     => optional($attempt->exam)->description,
                ],
                'pilot'   => [
                    'id'    => optional($attempt->user)->id,
                    'name'  => optional($attempt->user)->name_private ?? optional($attempt->user)->name,
                    'ident' => optional($attempt->user)->ident,
                ],
            ]);
        }

        return view('TypeRatingExams::result', [
            'user'    => $user,
            'attempt' => $attempt,
            'exam'    => $attempt->exam,
        ]);
    }

    /**
     * Printable / Shareable Pilot Type Rating Certificate
     */
    public function certificate(Request $request, ExamAttempt $attempt)
    {
        $user = Auth::user();

        if ($user && $attempt->user_id !== $user->id && (method_exists($user, 'hasRole') ? !$user->hasRole('admin') : true)) {
            if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403, 'Unauthorized');
        }

        if (!$attempt->passed) {
            if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Certificates are only issued for successfully passed type ratings.'], 400);
            }
            if (function_exists('flash') && app()->bound('flash')) {
                flash()->warning('Certificates are only issued for successfully passed type ratings.');
            }
            return redirect()->route('typerating-exams.result', [$attempt->id]);
        }

        $attempt->load(['exam', 'user']);

        if ($request->wantsJson() || $request->has('preview_data') || $request->ajax()) {
            return response()->json([
                'success'     => true,
                'certificate' => [
                    'code'         => $attempt->getCertificateCode(),
                    'score'        => (int) $attempt->score,
                    'total'        => (int) $attempt->total_questions,
                    'percentage'   => (float) $attempt->percentage,
                    'completed_at' => $attempt->completed_at ? $attempt->completed_at->toIso8601String() : null,
                    'issued_human' => $attempt->completed_at ? $attempt->completed_at->format('d F Y') : date('d F Y'),
                ],
                'pilot'       => [
                    'id'    => optional($attempt->user)->id,
                    'name'  => optional($attempt->user)->name_private ?? optional($attempt->user)->name,
                    'ident' => optional($attempt->user)->ident,
                ],
                'exam'        => [
                    'id'            => optional($attempt->exam)->id,
                    'title'         => optional($attempt->exam)->title,
                    'aircraft_icao' => optional($attempt->exam)->aircraft_icao,
                    'description'   => optional($attempt->exam)->description,
                ],
                'organization'=> [
                    'name'       => config('app.name', 'Virtual Airline'),
                    'academy'    => 'Flight Operations Academy',
                    'signatory'  => 'Director of Flight Operations',
                    'regulation' => 'Virtual airline training — simulation only',
                ],
            ]);
        }

        return view('TypeRatingExams::certificate', [
            'attempt' => $attempt,
            'exam'    => $attempt->exam,
            'user'    => $attempt->user,
        ]);
    }
}
