@extends('app')
@section('title','Charter briefing')
@section('content')
<div class="container">
<a href="{{ route('opensimcharter.index') }}">All charters</a>
@include('opensimcharter::tag-style')
<div class="my-3">@include('opensimcharter::tags',['item'=>$mission])</div>
<h1>{{ $mission->title }}</h1>
<h3>{{ $mission->dpt_airport_id }} → {{ $mission->arr_airport_id }} · {{ $mission->aircraft?->registration }} {{ $mission->aircraft?->icao }}</h3>
<p>{{ $mission->clean_description }}</p>
<p>{{ $mission->pax_count }} passengers · {{ $mission->cargo_kg }} kg cargo · {{ $mission->flight_time_est }}</p>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@if($mission->status==='open')
@forelse($mission->data_quality_issues as $issue)
<p>{{ $issue }}</p>
@empty
<form method="post" action="{{ route('opensimcharter.accept',$mission->id) }}">@csrf
<button class="btn btn-primary">Reserve charter</button></form>
@endforelse
@if(\Illuminate\Support\Facades\Route::has('opensimdeadhead.index'))
<a href="{{ route('opensimdeadhead.index',['destination'=>$mission->dpt_airport_id]) }}">Jumpseat to departure</a>
@endif
@else
<a href="{{ route('frontend.flights.bids') }}">My bookings</a>
@if($mission->status==='accepted')
<form method="post" action="{{ route('opensimcharter.cancel',$mission->id) }}">@csrf
<button class="btn btn-secondary">Release charter and booking</button></form>
@endif
@endif
</div>
@endsection
