<?php

namespace Modules\OpenSimAcademy\Http\Controllers\Admin;

use App\Contracts\Controller;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Models\User;
use Illuminate\Http\Request;
use Modules\OpenSimAcademy\Models\Exam;
use Modules\OpenSimAcademy\Models\ExamAttempt;
use Modules\OpenSimAcademy\Models\ExamQuestion;


class AdminExamController extends Controller
{
    public function index()
    {
        // Exams are configured by administrators; reads never seed the database.

        $exams = Exam::with(['typerating', 'subfleet', 'questions', 'attempts'])->get();
        $subfleets = Subfleet::all();
        $typeratings = Typerating::all();
        $recentAttempts = ExamAttempt::with(['user', 'exam'])->latest()->take(25)->get();

        return view('TypeRatingExams::admin.index', [
            'exams'          => $exams,
            'subfleets'      => $subfleets,
            'typeratings'    => $typeratings,
            'recentAttempts' => $recentAttempts,
        ]);
    }

    public function storeExam(Request $request)
    {
        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'aircraft_icao'   => 'required|string|max:10',
            'pass_percentage' => 'required|integer|min:50|max:100',
            'time_limit_mins' => 'required|integer|min:1|max:120',
            'description'     => 'nullable|string',
            'subfleet_id'     => 'nullable|integer',
            'typerating_id'   => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->has('is_active') ? 1 : 0;

        Exam::create($validated);
        flash()->success('Type Rating Exam created successfully!');
        return back();
    }

    public function updateExam(Request $request, Exam $exam)
    {
        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'aircraft_icao'   => 'required|string|max:10',
            'pass_percentage' => 'required|integer|min:50|max:100',
            'time_limit_mins' => 'required|integer|min:1|max:120',
            'description'     => 'nullable|string',
            'subfleet_id'     => 'nullable|integer',
            'typerating_id'   => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->has('is_active') ? 1 : 0;

        $exam->update($validated);
        flash()->success('Type Rating Exam updated successfully!');
        return back();
    }

    public function deleteExam(Exam $exam)
    {
        $exam->delete();
        flash()->warning('Exam and all associated questions deleted.');
        return back();
    }

    public function questions(Exam $exam)
    {
        $exam->load('questions');
        return view('TypeRatingExams::admin.questions', [
            'exam'      => $exam,
            'questions' => $exam->questions,
        ]);
    }

    public function storeQuestion(Request $request, Exam $exam)
    {
        $validated = $request->validate([
            'question'       => 'required|string',
            'option_a'       => 'required|string',
            'option_b'       => 'required|string',
            'option_c'       => 'required|string',
            'option_d'       => 'required|string',
            'correct_option' => 'required|in:A,B,C,D',
            'explanation'    => 'nullable|string',
        ]);

        $validated['exam_id'] = $exam->id;
        $validated['order'] = $exam->questions()->count() + 1;

        ExamQuestion::create($validated);
        flash()->success('Question added to exam question bank!');
        return back();
    }

    public function deleteQuestion(ExamQuestion $question)
    {
        $question->delete();
        flash()->warning('Question removed from exam.');
        return back();
    }

    public function grantRating(Request $request)
    {
        $userId = $request->input('user_id');
        $examId = $request->input('exam_id');

        $user = User::findOrFail($userId);
        $exam = Exam::findOrFail($examId);

        if ($exam->typerating) {
            $user->typeratings()->syncWithoutDetaching([$exam->typerating->id]);
            if ($exam->subfleet) {
                $exam->typerating->subfleets()->syncWithoutDetaching([$exam->subfleet->id]);
            }
        }

        // Create artificial passed attempt for record
        ExamAttempt::create([
            'user_id'         => $user->id,
            'exam_id'         => $exam->id,
            'score'           => 10,
            'total_questions' => 10,
            'percentage'      => 100.0,
            'passed'          => true,
            'answers'         => ['note' => 'Admin manual grant'],
            'completed_at'    => now(),
        ]);

        flash()->success("Type Rating for {$exam->aircraft_icao} granted to pilot {$user->ident}!");
        return back();
    }
}
