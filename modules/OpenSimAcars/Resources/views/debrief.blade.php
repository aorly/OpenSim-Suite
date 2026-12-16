@extends('app')
@section('title','Flight debrief · '.$pirep->flight_number)
@section('content')
@php
    $dep=$telemetry->departure_metrics??[];
    $land=$telemetry->landing_metrics??[];
    $events=$telemetry->rule_events??[];
    $logs=$pirep->acars_logs()->get();
    $v=fn($n,$unit='')=>is_numeric($n)?$n.$unit:'—';
    $airports=collect([$pirep->dpt_airport,$pirep->arr_airport])->filter()->map(fn($airport)=>[$airport->icao,$airport->lat,$airport->lon])->values();
    $stable=fn($key)=>isset($land[$key])?($land[$key]?'Stable':'Unstable'):'—';
    $times=$telemetry->oooi??[];
    $demo=$pirep->notes==='Synthetic preview data';
@endphp
@include('opensimacars::partials.debrief-style')
<div class="os-db">
    <header>
        <div><div class="od-cap">{{ $demo?'Simulated example':'Flight debrief' }} · {{ $pirep->ident }} · {{ $pirep->submitted_at?->format('d M Y') }}</div>
            <h1>{{ $pirep->dpt_airport_id }} <span>→</span> {{ $pirep->arr_airport_id }}</h1>
        </div>
        <div class="od-meta">
            <div>Aircraft<b>{{ $pirep->aircraft->registration??'—' }} · {{ $pirep->aircraft->icao??'—' }}</b></div>
            <div>Flight time<b>{{ sprintf('%dh %02dm',intdiv((int)$pirep->flight_time,60),$pirep->flight_time%60) }}</b></div>
            <div>Score<b>{{ $v($telemetry->score??$pirep->score,' pts') }}</b></div>
        </div>
    </header>
    <div class="od-tools">
        <div class="od-times">
            @foreach(['out','off','on','in'] as $label)
                <span>{{ strtoupper($label) }} <b>{{ $times[$label.'_utc']??'—' }}</b></span>
            @endforeach
            UTC
        </div>
        <a href="{{ route('frontend.pireps.show',$pirep->id) }}">Flight report ↗</a>
    </div>
    <section class="od-card">
        <div class="od-tools">
            <h2>Flight replay</h2>
            <div class="od-controls">
                <select id="od-phase" aria-label="Recording segment" hidden></select>
                <button id="od-fit" type="button">Fit track</button>
                <button id="od-expand" type="button" aria-expanded="false">Expand</button>
            </div>
        </div>
        <div class="od-grid">
            <div id="od-map" aria-label="Flight track"></div>
            <div class="od-side">
                <div class="od-tools"><strong id="od-clock">Recording</strong><small id="od-total"></small></div>
                <dl id="od-live"></dl>
                <div class="od-tools"><b>Touchdown</b><span>{{ $land['runway']??'—' }}</span></div>
                <dl>
                    <div><dt>Vertical speed</dt><dd>{{ $v($land['touchdown_vs_fpm']??$pirep->landing_rate,' fpm') }}</dd></div>
                    <div><dt>Impact</dt><dd>{{ $v($land['touchdown_g_force']??null,' G') }}</dd></div>
                </dl>
            </div>
        </div>
        <div class="od-tools od-transport" id="od-playback" hidden>
            <button type="button" id="od-play">Play</button>
            <input id="od-scrub" type="range" min="0" value="0" aria-label="Recorded sample">
            <select id="od-rate" aria-label="Playback speed"><option value="1">1×</option><option value="5" selected>5×</option><option value="20">20×</option><option value="120">120×</option></select>
        </div>
        <small id="od-source"></small>
    </section>
    <section class="od-card" id="od-profiles" hidden>
        <div class="od-tools"><h2>Recorded profiles</h2><button id="od-reset" type="button">Reset zoom</button></div>
        <div id="od-tabs" class="od-controls"></div>
        <div id="od-chart" aria-label="Flight parameters over elapsed time"></div>
        <div id="od-milestones" class="od-controls"></div>
        <small>Choose a point to move the replay. Drag the lower handles to zoom. Times are relative to the selected recording.</small>
    </section>
    @include('opensimacars::partials.departure')
    @include('opensimacars::partials.runway')
    <div class="od-pair">
        <section class="od-card">
            <h2>Departure</h2>
            <dl>
                @foreach(['Rotation IAS'=>$v($dep['rotation_ias_kt']??null,' kt'),'Planned VR'=>$v($dep['planned_vr_kt']??null,' kt'),'Liftoff IAS'=>$v($dep['liftoff_ias_kt']??null,' kt'),'Liftoff pitch'=>$v($dep['liftoff_pitch_deg']??null,'°'),'Takeoff wind'=>($dep['takeoff_wind_dir_deg']??null)!==null?$dep['takeoff_wind_dir_deg'].'° / '.$v($dep['takeoff_wind_kt']??null,' kt'):$v($dep['takeoff_wind_kt']??null,' kt'),'Pushback QNH'=>$v($dep['pushback_qnh_hpa']??null,' hPa'),'METAR QNH'=>$v($dep['metar_qnh_hpa']??null,' hPa'),'Pushback fuel'=>$v($dep['pushback_fuel_kg']??null,' kg')] as $key=>$value)
                    <div><dt>{{ $key }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="od-card">
            <h2>Approach &amp; touchdown</h2>
            <dl>
                @foreach(['At 1,000 ft'=>$stable('stabilized_1000ft'),'At 500 ft'=>$stable('stabilized_500ft'),'Touchdown IAS'=>$v($land['touchdown_ias_kt']??null,' kt'),'From threshold'=>$v($land['distance_from_threshold_m']??null,' m'),'Centreline offset'=>$v($land['centerline_offset_m']??null,' m'),'Go-arounds'=>$land['go_around_count']??'—','Landings / touches'=>($land['landing_count']??'—').' / '.($land['touch_count']??'—'),'Bounces'=>$land['bounce_count']??'—'] as $key=>$value)
                    <div><dt>{{ $key }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
    </div>
    <section class="od-card od-logs">
        <details @if(count($events)) open @endif><summary>Rule events · {{ count($events) }}</summary>
            @forelse($events as $ev)
                <div class="od-tools"><b>{{ $ev['rule_name']??$ev['rule_id']??'Event' }}</b><span>{{ $ev['phase']??'' }} · {{ $ev['severity']??'' }} · {{ $ev['points']??0 }} pts</span><time>{{ $ev['triggered_at']??'' }}</time></div>
            @empty<p>No rule events recorded.</p>@endforelse
        </details>
        <details><summary>ACARS log · {{ count($logs) }}</summary>
            @forelse($logs as $log)<p>{{ $log->created_at?->format('H:i:s') }} UTC · {{ $log->log }}</p>@empty<p>No log entries recorded.</p>@endforelse
        </details>
        <small>Source · {{ $pirep->source_name ?: 'phpVMS' }} · Dashes indicate missing values.</small>
    </section>
</div>
@endsection
@section('scripts')
@include('opensimacars::partials.replay')
@endsection
