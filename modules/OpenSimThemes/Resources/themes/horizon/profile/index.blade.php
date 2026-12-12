@extends('app')
@section('title',__('common.profile'))
@section('content')
    @php($owner = auth()->check() && auth()->id() === $user->id)
    <section class="hz-panel hz-pilot">
        <div class="hz-identity">
            @if($user->avatar?->url)
                <img src="{{ $user->avatar->url }}" class="rounded-circle" width="72" height="72" alt="">
            @else
                <span class="hz-initial">{{ mb_strtoupper(mb_substr($user->name_private,0,1)) }}</span>
            @endif
            <div>
                <span class="hz-sub"><span class="fi fi-{{ $user->country }}"></span> {{ $user->ident }} {{ $user->callsign }}</span>
                <h1>{{ $user->name_private }}</h1>
                <span>{{ $user->rank?->name }} · {{ $user->airline?->name }}</span>
            </div>
            @if($user->rank?->image_url)
                <img src="{{ $user->rank->image_url }}" width="105" class="img-fluid" alt="">
            @endif
        </div>
        <dl class="hz-pilot-stats">
            <div><dt>{{ trans_choice('common.flight',$user->flights) }}</dt><dd>{{ $user->flights }}</dd></div>
            <div><dt>@lang('flights.flighthours')</dt><dd>@minutestotime($user->flight_time)</dd></div>
            @foreach(['home'=>'home_airport','current'=>'current_airport'] as $label=>$relation)
                @if($location=$user->$relation)
                    <div><dt>{{ __('airports.'.$label) }}</dt><dd><a href="{{ route('frontend.airports.show',[$location->id]) }}">{{ $location->icao }}</a></dd></div>
                @endif
            @endforeach
            @if(setting('pilots.allow_transfer_hours') === true)
                <div><dt>@lang('profile.transferhours')</dt><dd>@minutestohours($user->transfer_time)h</dd></div>
            @endif
        </dl>
        @if($owner && ($acars??false) === true)
            <a href="{{ route('frontend.profile.acars') }}">Download ACARS config</a>
            <small>Save in My Documents/vmsacars/profiles</small>
        @endif
        @if($owner && !app()->bound('horizon.desk'))
            <a href="{{ route('frontend.profile.edit',[$user->id]) }}">@lang('common.edit')</a>
        @endif
    </section>
    @if($user->awards?->isNotEmpty())
        <h2 class="mt-4">{{ $owner ? __('profile.your-awards') : 'Awards' }}</h2>
        <div class="hz-library">
            @foreach($user->awards as $award)
                <article class="hz-panel">
                    @if($award->image_url)
                        <img src="{{ $award->image_url }}" width="72" alt="">
                    @endif
                    <h3>{{ $award->name }}</h3>
                    <p>{{ $award->description }}</p>
                </article>
            @endforeach
        </div>
    @endif
@endsection
