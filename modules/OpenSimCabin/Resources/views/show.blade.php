@extends('app')
@section('title', 'Cabin review')
@section('content')
<h1>{{ $review->dpt_airport_id }} → {{ $review->arr_airport_id }}</h1><p>Simulated cabin feedback · {{ $review->satisfaction_score }}/100 estimated</p>
<section class="card"><div class="card-body"><h2 class="h4">{{ $review->landing_rating }}</h2><p>{{ $review->purser_report }}</p><p>Cargo condition: {{ $review->cargo_condition }}</p></div></section>
@endsection
