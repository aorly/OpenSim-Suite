@extends('app')
@section('title','Charters')
@section('content')
<div class="container">
<h1>Charters</h1>
@foreach($mine as $item)
<p><a href="{{ route('opensimcharter.show',$item->id) }}">{{ $item->title }}</a> · {{ $item->dpt_airport_id }} → {{ $item->arr_airport_id }} · Assigned to you</p>
@endforeach
<div class="row">
@forelse($missions as $item)
<article class="col-md-6 mb-4"><div class="card card-body">
<h3><a href="{{ route('opensimcharter.show',$item->id) }}">{{ $item->title }}</a></h3>
<strong>{{ $item->dpt_airport_id }} → {{ $item->arr_airport_id }} · {{ $item->aircraft?->registration }} {{ $item->aircraft?->icao }}</strong>
<p>{{ $item->pax_count }} passengers · {{ $item->cargo_kg }} kg · {{ $item->flight_time_est }}</p>
@if($item->data_quality_issues)<small>Operations review required</small>@endif
</div></article>
@empty
<p>No open charters. Check back after the next board refresh.</p>
@endforelse
</div>{{ $missions->links() }}</div>
@endsection
