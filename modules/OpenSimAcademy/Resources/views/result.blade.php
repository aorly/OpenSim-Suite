@extends('app')
@section('title', 'Exam result')
@section('content')
<h1>{{ $exam->title }}</h1><p>{{ $attempt->percentage }}% · {{ $attempt->passed ? 'Passed' : 'Not passed' }}</p>
@if($attempt->passed)<a class="btn btn-primary mb-3" href="{{ route('typerating-exams.certificate', $attempt->id) }}">Certificate</a>@endif
@foreach($attempt->answers ?? [] as $answer)<section class="card mb-3"><div class="card-body"><h2 class="h5">{{ $answer['question'] }}</h2><p>Your answer: {{ $answer['user_choice'] ?? $answer['user_answer'] ?? 'Not answered' }} · Correct answer: {{ $answer['correct_choice'] ?? '' }}</p><p>{{ $answer['explanation'] ?? '' }}</p></div></section>@endforeach
<a href="{{ route('typerating-exams.index') }}">Back to academy</a>
@endsection
