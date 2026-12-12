@extends('app')
@section('title','Events and challenges')
@section('content')
<div class="container-fluid">
<h2>Events and challenges</h2>
@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@if(isset($errors) && $errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif

@forelse($events as $event)
@php($entry=$entries->get($event->id))
<section class="card mb-3"><div class="card-body">
<h3>{{ $event->title }}</h3>
<p>{{ $event->start_date }} – {{ $event->end_date }} UTC</p>
<p>{{ $event->description }}</p>
@if($legs->has($event->id))
<ol>
@foreach($legs[$event->id] as $leg)
<li>{{ $leg->dpt_airport_id }} → {{ $leg->arr_airport_id }}
@if($entry && $leg->leg_number <= $entry->legs_completed_count) · Completed
@elseif($entry && $leg->leg_number == $entry->legs_completed_count+1 && \Illuminate\Support\Facades\Route::has('opensimdispatch.index'))
<a href="{{ route('opensimdispatch.index',['dpt_airport_id'=>$leg->dpt_airport_id,'arr_airport_id'=>$leg->arr_airport_id]) }}">Plan this leg</a>
@endif
</li>
@endforeach
</ol>
@else
<p>Target · {{ $event->target_value }} {{ $event->type==='target_hours'?'hours':'flights' }}</p>
@endif
@if($entry)<p><progress value="{{ $entry->progress_percent }}" max="100" aria-label="Progress"></progress> {{ $entry->progress_percent }}% · {{ str_replace('_',' ',$entry->status) }}</p>@endif
<form method="post" action="{{ route('opensimchallenges.submit') }}">@csrf
<button class="btn btn-primary" name="event" value="{{ $event->id }}">{{ $entry?'Refresh progress':'Join challenge' }}</button></form>
</div></section>
@empty
<p>No open challenges.</p>
@endforelse
{{ $events->links() }}
<p>Only accepted flights submitted after registration and during the event count. Fly tour legs in order.</p>

</div>
@endsection
