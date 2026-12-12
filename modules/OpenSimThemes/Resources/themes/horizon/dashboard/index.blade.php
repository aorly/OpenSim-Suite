@extends('app')
@section('title', __('common.dashboard'))
@section('content')
    @if($user->state === \App\Models\Enums\UserState::ON_LEAVE)
        <p class="alert alert-warning">You are on leave. File a flight report to return to active status.</p>
    @endif
    <section class="hz-hero">
        @include('horizon-sky')
        <div>
            <span class="hz-eyebrow">{{ $user->pilot_id }} · {{ $user->rank?->name ?? 'Pilot' }}</span>
            <h1>Welcome back,<br>{{ $user->name_private }}.</h1>
            <a class="btn" href="{{ route('frontend.flights.index') }}">Find a flight <i class="bi bi-arrow-up-right"></i></a>
            <a class="hz-bids" href="{{ route('frontend.flights.bids') }}">My bids</a>
        </div>
    </section>
    <dl class="hz-stats">
        <div><dt><i class="bi bi-geo-alt"></i> Current station</dt><dd>{{ $current_airport ?: '—' }}</dd></div>
        <div><dt><i class="bi bi-airplane"></i> Flights</dt><dd>{{ number_format($user->flights ?? 0) }}</dd></div>
        <div><dt><i class="bi bi-clock"></i> @lang('dashboard.totalhours')</dt><dd>@minutestotime($user->flight_time)</dd></div>
        <div><dt><i class="bi bi-wallet2"></i> @lang('dashboard.yourbalance')</dt><dd>{{ $user->journal?->balance ?? 0 }}</dd></div>
    </dl>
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
                        <a href="{{ route('frontend.pireps.show',$last_pirep->id) }}">View report</a>
                    </div>
                @else
                    <p>@lang('dashboard.noreportsyet')</p>
                    <a class="btn btn-primary" href="{{ route('frontend.pireps.create') }}">@lang('dashboard.fileonenow')</a>
                @endif
            </section>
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
            <section class="hz-panel"><h2>@lang('common.newestpilots')</h2>{{ Widget::latestPilots(['count'=>5]) }}</section>
        </div>
    </div>
@endsection
