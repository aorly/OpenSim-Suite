@extends('admin.app')
@section('title', 'Exam Questions: ' . $exam->title)

@section('content')
<div class="content" style="padding-top: 15px;">

  <div class="card border-0" style="border-radius: 16px; margin-bottom: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); background: #ffffff; border-left: 5px solid #0071e3 !important;">
    <div class="content" style="padding: 24px 28px;">
      <div class="row align-items-center">
        <div class="col-md-9">
          <a href="{{ route('typerating-exams.admin.index') }}" class="btn btn-default btn-simple btn-xs" style="margin-bottom: 8px;">
            <i class="fa fa-arrow-left"></i> Back to Exams
          </a>
          <h3 style="margin: 0 0 6px 0; font-weight: 700; color: #1d1d1f;">
            Questions Bank: {{ $exam->title }} ({{ $exam->aircraft_icao }})
          </h3>
          <p class="text-muted" style="margin-bottom: 0; font-size: 13.5px;">
            Manage questions, correct multiple-choice answers, and technical rationale explanations.
          </p>
        </div>
        <div class="col-md-3 text-right">
          <span class="badge" style="background-color: #0071e3; padding: 6px 14px; font-size: 12px; border-radius: 999px;">
            {{ $questions->count() }} Questions Configured
          </span>
        </div>
      </div>
    </div>
  </div>

  <div class="row">

    {{-- Questions List --}}
    <div class="col-md-7">
      <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.06); margin-bottom: 25px;">
        <div class="header" style="padding: 20px 24px; border-bottom: 1px solid rgba(0,0,0,0.06);">
          <h4 class="title" style="font-weight: 600; color: #1d1d1f;">Existing Questions</h4>
        </div>
        <div class="content" style="padding: 20px 24px;">
          @forelse($questions as $idx => $q)
            <div style="background: #fbfbfd; border: 1px solid rgba(0,0,0,0.08); border-radius: 12px; padding: 18px; margin-bottom: 16px;">
              <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                <span class="badge" style="background: #0071e3; border-radius: 999px; padding: 4px 10px;">
                  Question #{{ $idx + 1 }}
                </span>
                <form action="{{ route('typerating-exams.admin.delete_question', [$q->id]) }}" method="POST" onsubmit="return confirm('Delete this question?');">
                  @csrf
                  <button type="submit" class="btn btn-danger btn-simple btn-xs" title="Delete">
                    <i class="fa fa-trash"></i> Delete
                  </button>
                </form>
              </div>

              <h5 style="margin: 0 0 12px 0; font-weight: 600; color: #1d1d1f; font-size: 15px;">
                {{ $q->question }}
              </h5>

              <ul style="list-style: none; padding-left: 0; margin-bottom: 12px; font-size: 13px;">
                <li style="{{ $q->correct_option === 'A' ? 'font-weight: 700; color: #34c759;' : 'color: #555;' }}">
                  <b>[A]</b> {{ $q->option_a }} {{ $q->correct_option === 'A' ? 'âœ“ (Correct)' : '' }}
                </li>
                <li style="{{ $q->correct_option === 'B' ? 'font-weight: 700; color: #34c759;' : 'color: #555;' }}">
                  <b>[B]</b> {{ $q->option_b }} {{ $q->correct_option === 'B' ? 'âœ“ (Correct)' : '' }}
                </li>
                @if($q->option_c)
                  <li style="{{ $q->correct_option === 'C' ? 'font-weight: 700; color: #34c759;' : 'color: #555;' }}">
                    <b>[C]</b> {{ $q->option_c }} {{ $q->correct_option === 'C' ? 'âœ“ (Correct)' : '' }}
                  </li>
                @endif
                @if($q->option_d)
                  <li style="{{ $q->correct_option === 'D' ? 'font-weight: 700; color: #34c759;' : 'color: #555;' }}">
                    <b>[D]</b> {{ $q->option_d }} {{ $q->correct_option === 'D' ? 'âœ“ (Correct)' : '' }}
                  </li>
                @endif
              </ul>

              @if($q->explanation)
                <div style="background: rgba(0, 113, 227, 0.05); border-left: 3px solid #0071e3; padding: 8px 12px; font-size: 12px; color: #333; border-radius: 4px;">
                  <b>Explanation:</b> {{ $q->explanation }}
                </div>
              @endif
            </div>
          @empty
            <p class="text-muted text-center p-4">No questions added to this exam yet.</p>
          @endforelse
        </div>
      </div>
    </div>

    {{-- Add Question Form --}}
    <div class="col-md-5">
      <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.06); margin-bottom: 25px;">
        <div class="header" style="padding: 20px 24px; border-bottom: 1px solid rgba(0,0,0,0.06);">
          <h4 class="title" style="font-weight: 600; color: #1d1d1f;">Add New Question</h4>
        </div>
        <div class="content" style="padding: 20px 24px;">
          <form action="{{ route('typerating-exams.admin.store_question', [$exam->id]) }}" method="POST">
            @csrf

            <div class="form-group">
              <label>Question Statement</label>
              <textarea name="question" class="form-control" rows="3" placeholder="Enter question..." required></textarea>
            </div>

            <div class="form-group">
              <label>Option A</label>
              <input type="text" name="option_a" class="form-control" required placeholder="Option A text">
            </div>

            <div class="form-group">
              <label>Option B</label>
              <input type="text" name="option_b" class="form-control" required placeholder="Option B text">
            </div>

            <div class="form-group">
              <label>Option C</label>
              <input type="text" name="option_c" class="form-control" required placeholder="Option C text">
            </div>

            <div class="form-group">
              <label>Option D</label>
              <input type="text" name="option_d" class="form-control" required placeholder="Option D text">
            </div>

            <div class="form-group">
              <label>Correct Option</label>
              <select name="correct_option" class="form-control" required>
                <option value="A">Option A</option>
                <option value="B">Option B</option>
                <option value="C">Option C</option>
                <option value="D">Option D</option>
              </select>
            </div>

            <div class="form-group">
              <label>Technical Explanation (Shown after grading)</label>
              <textarea name="explanation" class="form-control" rows="2" placeholder="Why this is the correct answer..."></textarea>
            </div>

            <div class="text-right" style="margin-top: 15px;">
              <button type="submit" class="btn btn-primary btn-fill">
                <i class="fa fa-plus"></i> Add Question
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </div>

</div>
@endsection
