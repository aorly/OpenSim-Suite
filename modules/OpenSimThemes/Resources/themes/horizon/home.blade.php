@extends('app')
@section('title', __('home.welcome.title'))
@section('content')
    <section class="hz-hero hz-home">
        @include('horizon-sky')
        <div><span class="hz-eyebrow">Virtual airline · Pilot portal</span>
            <h1>{{ config('app.name') }}</h1>
            @auth
                <a class="btn" href="{{ route('frontend.dashboard.index') }}">My dashboard ↗</a>
            @else
                <a class="btn" href="{{ url('/register') }}">Join the crew ↗</a>
            @endauth
            <a class="hz-bids" href="{{ route('frontend.livemap.index') }}"><i class="bi bi-globe2"></i> Live map</a>
        </div>
    </section>
    @guest
        @include('horizon-join')
    @else
        @if(app('router')->has('opensimthemes.career'))
            <nav class="hz-context" aria-label="Pilot activity">
                <a href="{{ route('opensimthemes.career') }}">My career →</a>
                <a href="{{ route('opensimthemes.statistics') }}">Airline statistics →</a>
            </nav>
        @endif
    @endguest
    @include('home-operations')
    <section class="hz-panel">
        <div class="hz-line"><h2>@lang('common.newestpilots')</h2><a href="{{ route('frontend.pilots.index') }}">All pilots ↗</a></div>
        <div class="hz-crew">
            @forelse($users as $user)
                <a href="{{ route('frontend.profile.show',$user->id) }}">
                    <img src="{{ $user->avatar?->url ?: $user->gravatar(88) }}" width="44" height="44" alt="">
                    <span>{{ $user->name_private }}<small>{{ $user->home_airport_id }}</small></span>
                </a>
            @empty
                <p>No pilots have joined yet.</p>
            @endforelse
        </div>
    </section>
@endsection
