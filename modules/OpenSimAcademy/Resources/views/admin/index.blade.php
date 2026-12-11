@extends('admin.app')
@section('title', 'Type Rating Exams Manager')

@section('content')
<div class="content" style="padding-top: 15px;">

  {{-- Studio Header --}}
  <div class="card border-0" style="border-radius: 16px; margin-bottom: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); background: #ffffff; border-left: 5px solid #0071e3 !important;">
    <div class="content" style="padding: 24px 28px;">
      <div class="row align-items-center">
        <div class="col-md-9">
          <h3 style="margin: 0 0 6px 0; font-weight: 700; color: #1d1d1f;">
            <i class="pe-7s-medal text-primary" style="font-size: 26px;"></i> Type Rating Exams &amp; Fleet Qualification Studio
          </h3>
          <p class="text-muted" style="margin-bottom: 0; font-size: 13.5px;">
            Create aircraft technical quizzes, manage pass thresholds, and automatically unlock subfleets for pilots when they demonstrate aircraft system proficiency.
          </p>
        </div>
        <div class="col-md-3 text-right">
          <span class="badge" style="background-color: #34c759; padding: 6px 14px; font-size: 12px; border-radius: 999px;">
            {{ $exams->count() }} Active Exams
          </span>
        </div>
      </div>
    </div>
  </div>

  <div class="row">

    {{-- Left Column: Exams Table --}}
    <div class="col-md-8">
      <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.06); margin-bottom: 25px;">
        <div class="header" style="padding: 20px 24px; border-bottom: 1px solid rgba(0,0,0,0.06);">
          <h4 class="title" style="font-weight: 600; color: #1d1d1f;">Configured Aircraft Exams</h4>
        </div>
        <div class="content table-responsive table-full-width" style="padding: 10px 24px 20px 24px;">
          <table class="table table-hover table-striped">
            <thead>
              <tr>
                <th>Aircraft</th>
                <th>Exam Title</th>
                <th>Pass Mark</th>
                <th>Questions</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($exams as $exam)
                <tr>
                  <td>
                    <span class="badge" style="background: #1d1d1f; color: #fff; padding: 4px 8px; border-radius: 6px; font-family: monospace;">
                      {{ $exam->aircraft_icao }}
                    </span>
                  </td>
                  <td>
                    <strong>{{ $exam->title }}</strong>
                    @if($exam->subfleet)
                      <br><small class="text-muted">Unlocks Subfleet: {{ $exam->subfleet->name }}</small>
                    @endif
                  </td>
                  <td>{{ $exam->pass_percentage }}%</td>
                  <td>{{ $exam->questions->count() }} Qs</td>
                  <td>
                    @if($exam->is_active)
                      <span class="label label-success">Active</span>
                    @else
                      <span class="label label-default">Inactive</span>
                    @endif
                  </td>
                  <td class="text-right">
                    <a href="{{ route('typerating-exams.admin.questions', [$exam->id]) }}" class="btn btn-info btn-simple btn-xs" title="Manage Questions">
                      <i class="fa fa-list"></i> Questions ({{ $exam->questions->count() }})
                    </a>
                    <form action="{{ route('typerating-exams.admin.delete_exam', [$exam->id]) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Delete this exam and questions?');">
                      @csrf
                      <button type="submit" class="btn btn-danger btn-simple btn-xs" title="Delete">
                        <i class="fa fa-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted p-4">No exams configured yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Recent Attempts Table --}}
      @if($recentAttempts->isNotEmpty())
        <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.06); margin-bottom: 25px;">
          <div class="header" style="padding: 20px 24px; border-bottom: 1px solid rgba(0,0,0,0.06);">
            <h4 class="title" style="font-weight: 600; color: #1d1d1f;">Recent Pilot Exam Attempts</h4>
          </div>
          <div class="content table-responsive table-full-width" style="padding: 10px 24px 20px 24px;">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>Pilot</th>
                  <th>Exam</th>
                  <th>Grade</th>
                  <th>Result</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                @foreach($recentAttempts as $att)
                  <tr>
                    <td><strong>{{ optional($att->user)->name_private ?? 'Pilot' }}</strong> ({{ optional($att->user)->ident }})</td>
                    <td>{{ optional($att->exam)->aircraft_icao ?? 'TR' }}</td>
                    <td>{{ $att->score }}/{{ $att->total_questions }} ({{ $att->percentage }}%)</td>
                    <td>
                      @if($att->passed)
                        <span class="label label-success">PASSED</span>
                      @else
                        <span class="label label-danger">FAILED</span>
                      @endif
                    </td>
                    <td><small class="text-muted">{{ $att->created_at->format('d M Y H:i') }}</small></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    </div>

    {{-- Right Column: Create New Exam --}}
    <div class="col-md-4">
      <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.06); margin-bottom: 25px;">
        <div class="header" style="padding: 20px 24px; border-bottom: 1px solid rgba(0,0,0,0.06);">
          <h4 class="title" style="font-weight: 600; color: #1d1d1f;">Create New Type Rating Exam</h4>
        </div>
        <div class="content" style="padding: 20px 24px;">
          <form action="{{ route('typerating-exams.admin.store_exam') }}" method="POST">
            @csrf

            <div class="form-group">
              <label>Exam Title</label>
              <input type="text" name="title" class="form-control" placeholder="e.g. Airbus A320 Type Rating" required>
            </div>

            <div class="form-group">
              <label>Aircraft ICAO</label>
              <input type="text" name="aircraft_icao" class="form-control" placeholder="e.g. A320, B738, DH8D" required maxlength="10">
            </div>

            <div class="form-group">
              <label>Link Subfleet to Unlock</label>
              <select name="subfleet_id" class="form-control">
                <option value="">-- None (Typerating only) --</option>
                @foreach($subfleets as $sf)
                  <option value="{{ $sf->id }}">{{ $sf->type }} - {{ $sf->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="row">
              <div class="col-xs-6">
                <div class="form-group">
                  <label>Pass Mark (%)</label>
                  <input type="number" name="pass_percentage" class="form-control" value="80" min="50" max="100" required>
                </div>
              </div>
              <div class="col-xs-6">
                <div class="form-group">
                  <label>Time Limit (Min)</label>
                  <input type="number" name="time_limit_mins" class="form-control" value="20" min="1" max="120" required>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label>Exam Description / Syllabus</label>
              <textarea name="description" class="form-control" rows="3" placeholder="Syllabus and technical systems tested..."></textarea>
            </div>

            <div class="checkbox">
              <label>
                <input type="checkbox" name="is_active" value="1" checked> <b>Active &amp; Available to Pilots</b>
              </label>
            </div>

            <div class="text-right" style="margin-top: 15px;">
              <button type="submit" class="btn btn-primary btn-fill">
                <i class="fa fa-plus"></i> Create Exam
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </div>

</div>
@endsection
