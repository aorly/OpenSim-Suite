@extends('app')
@section('title', $exam->title)
@section('content')
<h1>{{ $exam->title }}</h1><p>{{ $exam->pass_percentage }}% required to pass. Suggested duration: {{ $exam->time_limit_mins }} minutes.</p>
<form action="{{ route('typerating-exams.submit', $exam->id) }}" method="POST">@csrf
@foreach($questions as $question)<fieldset class="card mb-3"><div class="card-body"><legend class="h5">{{ $loop->iteration }}. {{ $question->question }}</legend>
@foreach(['A','B','C','D'] as $option)<div class="form-check"><input class="form-check-input" type="radio" required name="answers[{{ $question->id }}]" id="q{{ $question->id }}-{{ $option }}" value="{{ $option }}"><label class="form-check-label" for="q{{ $question->id }}-{{ $option }}">{{ $question->{'option_'.strtolower($option)} }}</label></div>@endforeach
</div></fieldset>@endforeach<button type="submit" class="btn btn-primary">Submit answers</button> <a class="btn btn-link" href="{{ route('typerating-exams.index') }}">Leave exam</a></form>
@endsection
