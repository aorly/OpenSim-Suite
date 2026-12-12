@extends('app')
@section('title',trans_choice('common.flight',2))
@section('content')
    <div class="hz-line"><h1>Find a flight</h1>@include('flights.nav')</div>
    <details class="hz-panel hz-filters" open>
        <summary><i class="bi bi-sliders"></i> @lang('flights.search')</summary>
        @include('flights.search')
    </details>
    <div class="hz-panel">
        <div class="table-responsive">@include('flights.table')</div>
        {{ $flights->withQueryString()->links('pagination.bootstrap-5') }}
    </div>
    @if(setting('bids.block_aircraft',false))
        @include('flights.bids_aircraft')
    @endif
@endsection
@include('flights.scripts')
