@extends('app')
@section('title', 'Type Rating Academy')
@section('content')
<h1>Type Rating Academy</h1><p>Complete an airline-configured exam to earn its linked aircraft qualification.</p>
<div class="row">@forelse($exams as $exam)<div class="col-md-6"><section class="card mb-3"><div class="card-body">
<h2 class="h4">{{ $exam->title }}</h2><p>{{ $exam->description }}</p><p>{{ $exam->aircraft_icao }} Â· {{ $exam->questions->count() }} questions Â· {{ $exam->pass_percentage }}% to pass</p>
<p>Suggested duration: {{ $exam->time_limit_mins }} minutes</p><a class="btn btn-primary" href="{{ route('typerating-exams.take', $exam->id) }}">Open exam</a>
</div></section></div>@empty<p class="col">No exams have been configured yet.</p>@endforelse</div>
<h2 class="h4">Your recent attempts</h2><ul>@forelse($recentAttempts as $attempt)<li><a href="{{ route('typerating-exams.result', $attempt->id) }}">{{ $attempt->exam?->title ?? 'Archived exam' }} â€” {{ $attempt->percentage }}% Â· {{ $attempt->passed ? 'Passed' : 'Not passed' }}</a></li>@empty<li>No attempts yet.</li>@endforelse</ul>
@endsection
