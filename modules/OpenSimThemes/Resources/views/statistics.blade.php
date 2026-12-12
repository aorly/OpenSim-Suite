@extends('app')
@section('title','Airline statistics')
@section('content')
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <h1>Airline activity</h1>
        <nav class="d-flex gap-2" aria-label="Reporting period">
            @foreach([7,30,90] as $span)
                <a class="btn {{ $span===$days?'btn-primary':'btn-secondary' }}" @if($span===$days) aria-current="page" @endif href="{{ route('opensimthemes.statistics',['days'=>$span]) }}">{{ $span }} days</a>
            @endforeach
        </nav>
    </div>
    <p>Accepted flights by report submission date, including today in UTC.</p>
    <section class="card card-body border-0">
        <dl class="row g-3">
            @foreach(['Flights'=>$totals->sectors,'Pilots'=>$totals->pilots,'Aircraft'=>$totals->tails] as $label=>$value)
                <div class="col-6 col-md-3"><dt>{{ $label }}</dt><dd class="fs-3">{{ number_format($value) }}</dd></div>
            @endforeach
            <div class="col-6 col-md-3"><dt>Flight time</dt><dd class="fs-3">@minutestotime((int)$totals->minutes)</dd></div>
        </dl>
        @if($totals->sectors)
            <div class="d-flex align-items-end gap-1" style="height:150px" aria-hidden="true">
                @foreach($series as $date=>$count)
                    <span class="flex-fill rounded-top" style="background:var(--action,var(--bs-primary));height:{{ 100*$count/max(1,max($series)) }}%" title="{{ $date }} · {{ $count }}"></span>
                @endforeach
            </div>
            <div class="d-flex justify-content-between"><small>{{ array_key_first($series) }}</small><small>Today</small></div>
            <details class="mt-3"><summary>Daily flight counts</summary>
                <div style="max-height:240px;overflow:auto" tabindex="0">
                    @foreach($series as $date=>$count)<div>{{ $date }} · {{ $count }}</div>@endforeach
                </div>
            </details>
        @else
            <p>No accepted flights for this period.</p>
        @endif
    </section>
    @if($leaders->isNotEmpty())
        <section class="card card-body border-0 mt-3">
            <h2>Flight leaderboard</h2>
            <p>Your accepted flights · {{ $personal }} @if($position) · Position {{ $position }} of {{ $totals->pilots }} @endif</p>
            <details>
                <summary>Top ten by accepted flights</summary>
                @php $previousCount=null; @endphp
                @foreach($leaders as $leader)
                    @php
                        if ($previousCount!==$leader->sectors) $place=$loop->iteration;
                        $previousCount=$leader->sectors;
                    @endphp
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span>#{{ $place }} · {{ (int)$leader->user_id===(int)$pilot->id?'You':'Pilot' }}</span>
                        <strong>{{ $leader->sectors }}</strong>
                    </div>
                @endforeach
            </details>
        </section>
    @endif
    @if($routes->isNotEmpty())
        <section class="card card-body border-0 mt-3">
            <h2>Busiest routes</h2>
            @foreach($routes as $leg)
                <div class="d-flex justify-content-between border-bottom py-2">
                    <a href="{{ route('frontend.flights.search',['dep_icao'=>$leg->dpt_airport_id,'arr_icao'=>$leg->arr_airport_id]) }}">{{ $leg->dpt_airport_id }} → {{ $leg->arr_airport_id }}</a>
                    <strong>{{ $leg->sectors }}</strong>
                </div>
            @endforeach
        </section>
    @endif
@endsection
