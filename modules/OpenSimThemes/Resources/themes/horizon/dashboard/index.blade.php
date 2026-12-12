@extends('app')
@section('title', __('common.dashboard'))
@section('content')
    @if($user->state === \App\Models\Enums\UserState::ON_LEAVE)
        <p class="alert alert-warning">You are on leave. File a flight report to return to active status.</p>
    @endif
    @php
        $desk=app()->bound('horizon.desk') ? app('horizon.desk') : null;
        $activity=$desk?->summary($user,$current_airport,$last_pirep) ?? [];
        $nextLeg=$desk?->current($user);
        $points=$activity['pilot.points']??null;
    @endphp
    <section class="hz-hero">
        @include('horizon-sky')
        <div>
            <span class="hz-eyebrow">{{ $user->pilot_id }} · {{ $user->rank?->name ?? 'Pilot' }}</span>
            @if($nextLeg)
                <h1>{{ $nextLeg['leg']->dpt_airport_id }} → {{ $nextLeg['leg']->arr_airport_id }}</h1>
                <p>{{ $nextLeg['status'] }} @if(!empty($nextLeg['note'])) · {{ $nextLeg['note'] }} @endif</p>
                <a class="btn" href="{{ $nextLeg['url'] }}">{{ $nextLeg['action'] }} ↗</a>
            @else
            <h1>Welcome back,<br>{{ $user->name_private }}.</h1>
            <a class="btn" href="{{ route('frontend.flights.index') }}">Find a flight <i class="bi bi-arrow-up-right"></i></a>
            @endif
            <a class="hz-bids" href="{{ route('frontend.flights.bids') }}">My bids</a>
        </div>
    </section>
    @if(app('router')->has('opensimthemes.career'))
        @if(!$user->flights && !$nextLeg)
            <section class="hz-panel mb-3">
                <h2>Before your first flight</h2>
                <ol class="mb-0">
                    <li>@if(app('router')->has('opensimacars.download'))<a href="{{ route('opensimacars.download') }}">Set up ACARS</a>@else Review tracking requirements with your airline @endif</li>
                    <li><a href="{{ route('opensimthemes.career') }}">Check fleet access for {{ $user->rank?->name ?: 'your rank' }}</a></li>
                    <li><a href="{{ route('frontend.flights.index') }}">Find and reserve a departure {{ $current_airport?'from '.$current_airport:'' }}</a></li>
                </ol>
            </section>
        @endif
    @endif
    <dl class="hz-stats {{ $points!==null?'hz-five':'' }}">
        <div><dt><i class="bi bi-geo-alt"></i> Current station</dt><dd>{{ $current_airport ?: '—' }}</dd></div>
        <div><dt><i class="bi bi-airplane"></i> Flights</dt><dd>{{ number_format($user->flights ?? 0) }}</dd></div>
        <div><dt><i class="bi bi-clock"></i> @lang('dashboard.totalhours')</dt><dd>@minutestotime($user->flight_time)</dd></div>
        <div><dt><i class="bi bi-wallet2"></i> @lang('dashboard.yourbalance')</dt><dd>{{ $user->journal?->balance ?? 0 }}</dd></div>
        @if($points!==null && app('router')->has('opensimoperations.index'))
            <div><dt><i class="bi bi-stars"></i> Pilot points</dt><dd><a href="{{ route('opensimoperations.index') }}">{{ number_format($points) }}</a></dd></div>
        @endif
    </dl>
    @if($desk && !$user->flights && !$nextLeg)
        <section class="hz-panel hz-quick">
            <h2>Your first flight</h2>
            <ol class="hz-tool-grid list-unstyled mb-0">
                <li><a href="{{ route(app('router')->has('opensimacars.download')?'opensimacars.download':'frontend.downloads.index') }}">1. Set up ACARS</a></li>
                <li><a href="{{ route('frontend.profile.index') }}">2. Check rank and station</a></li>
                <li><a href="{{ route('frontend.flights.index') }}">3. Choose a flight</a></li>
            </ol>
        </section>
    @endif
    @if($desk && !$nextLeg && $current_airport)
        @include('dashboard.departures',['departures'=>$desk->departures($user,$current_airport)])
    @endif
    @if($desk)
        @php
            $quick = $nextLeg ? ['standplan.index','loadsheet.index','opensimdeadhead.index','opensimreposition.index'] : ['opensimdeadhead.index','opensimreposition.index','standplan.index','sharedcockpit.index'];
            $shortcuts=array_intersect_key(array_merge(...array_values($desk->groups())),array_flip($quick));
        @endphp
        @if($shortcuts)
            <nav class="hz-panel hz-tool-grid hz-quick" aria-label="Station services">
                @foreach($shortcuts as $name=>[$title,$icon])
                    <a href="{{ route($name) }}"><i class="bi bi-{{ $icon }}"></i>{{ $title }}</a>
                @endforeach
            </nav>
        @endif
    @endif
    <div class="hz-grid">
        <div class="hz-stack">
            <section class="hz-panel">
                <div class="hz-line"><h2>Last flight</h2><a href="{{ route('frontend.pireps.index') }}">Logbook ↗</a></div>
                @if($last_pirep)
                    <a class="hz-route" href="{{ route('frontend.pireps.show',$last_pirep->id) }}">
                        {{ $last_pirep->dpt_airport_id }} <span><i class="bi bi-airplane-fill"></i></span> {{ $last_pirep->arr_airport_id }}
                    </a>
                    <div class="hz-line"><span>{{ $last_pirep->ident }} · {{ $last_pirep->aircraft?->registration }}</span>
                        <span>{{ \App\Models\Enums\PirepState::label($last_pirep->state) }}</span>
                        <a href="{{ route('frontend.pireps.edit',$last_pirep->id) }}">@lang('common.edit')</a>
                        @if(!empty($activity['flight.telemetry']) && app('router')->has('opensimacars.debrief.show'))
                            <a href="{{ route('opensimacars.debrief.show',$last_pirep->id) }}">ACARS debrief ↗</a>
                        @endif
                        <a href="{{ route('frontend.pireps.show',$last_pirep->id) }}">View report</a>
                    </div>
                @else
                    <p>@lang('dashboard.noreportsyet')</p>
                    <a class="btn btn-primary" href="{{ route('frontend.pireps.create') }}">@lang('dashboard.fileonenow')</a>
                @endif
            </section>
            @if($desk) @include('dashboard.activities') @endif
            {{ Widget::latestNews(['count'=>5]) }}
            <section class="hz-panel"><h2>@lang('dashboard.recentreports')</h2><div class="table-responsive">{{ Widget::latestPireps(['count'=>5]) }}</div></section>
        </div>
        <div class="hz-stack">
            <section class="hz-panel hz-weather">
                <div class="hz-line"><h2>Station weather</h2><strong>{{ $current_airport }}</strong></div>
                @if($current_airport)
                    {{ Widget::Weather(['icao'=>$current_airport]) }}
                @else
                    <p>No station assigned yet.</p>
                @endif
            </section>
            @if($desk)
                <section class="hz-panel">
                    <div class="hz-line"><h2>My flying</h2><a href="{{ route('frontend.livemap.index') }}">Live map ↗</a></div>
                    <div class="hz-tool-grid">
                        @foreach(($desk->groups()['My flying']??[]) as $name=>[$title,$icon])
                            <a href="{{ route($name) }}"><i class="bi bi-{{ $icon }}"></i>{{ $title }}</a>
                        @endforeach
                        @if(app('router')->has('opensimacars.download'))<a href="{{ route('opensimacars.download') }}"><i class="bi bi-download"></i>ACARS</a>@endif
                    </div>
                </section>
            @endif
            <section class="hz-panel"><h2>@lang('common.newestpilots')</h2>{{ Widget::latestPilots(['count'=>5]) }}</section>
        </div>
    </div>
@endsection
