@php
    $label=$item['title'] ?: $catalog[$key][0];
@endphp
@switch($key)
@case('hero')
<section class="hz-hero">
        @include('horizon-sky')
        <div>
            <span class="hz-eyebrow">{{ $user->pilot_id }} · {{ $user->rank?->name ?? 'Pilot' }}</span>
            @if($nextLeg)
                <h1>{{ $nextLeg['leg']->dpt_airport_id }} → {{ $nextLeg['leg']->arr_airport_id }}</h1>
                <p>{{ $nextLeg['status'] }} @if(!empty($nextLeg['note'])) · {{ $nextLeg['note'] }} @endif</p>
                <a class="btn" href="{{ $nextLeg['url'] }}">{{ $nextLeg['action'] }} ↗</a>
            @else
            <h1>{{ $item['title'] ?: 'Welcome back,' }}<br><span> {{ $user->name_private }}</span></h1>
            <a class="btn" href="{{ route('frontend.flights.index') }}">Find a flight <i class="bi bi-arrow-up-right"></i></a>
            @endif
            <a class="hz-bids" href="{{ route('frontend.flights.bids') }}">My bids</a>
        </div>
    </section>
@break
@case('intro')
@if($desk)
        @if(!$user->flights && !$nextLeg)
            <section class="hz-panel mb-3">
                <h2>{{ $item['title'] ?: 'Before your first flight' }}</h2>
                <ol class="mb-0">
                    <li>@if(app('router')->has('opensimacars.download'))<a href="{{ route('opensimacars.download') }}">Set up ACARS</a>@else <a href="{{ route('frontend.downloads.index') }}">Tracking downloads</a> @endif</li>
                    <li><a href="{{ route(app('router')->has('opensimthemes.career')?'opensimthemes.career':'frontend.profile.index') }}">Check fleet access for {{ $user->rank?->name ?: 'your rank' }}</a></li>
                    <li><a href="{{ route('frontend.flights.index') }}">Find and reserve a departure {{ $current_airport?'from '.$current_airport:'' }}</a></li>
                </ol>
            </section>
        @endif
    @endif
@break
@case('stats')
<dl class="hz-stats {{ $points!==null?'hz-five':'' }}">
        <div><dt><i class="bi bi-geo-alt"></i> Current station</dt><dd>{{ $current_airport ?: '—' }}</dd></div>
        <div><dt><i class="bi bi-airplane"></i> Flights</dt><dd>{{ number_format($user->flights ?? 0) }}</dd></div>
        <div><dt><i class="bi bi-clock"></i> @lang('dashboard.totalhours')</dt><dd>@minutestotime($user->flight_time)</dd></div>
        <div><dt><i class="bi bi-wallet2"></i> @lang('dashboard.yourbalance')</dt><dd>{{ $user->journal?->balance ?? 0 }}</dd></div>
        @if($points!==null && app('router')->has('opensimoperations.index'))
            <div><dt><i class="bi bi-stars"></i> Pilot points</dt><dd><a href="{{ route('opensimoperations.index') }}">{{ number_format($points) }}</a></dd></div>
        @endif
    </dl>
@break
@case('departures')
@if($desk && !$nextLeg && $current_airport)
        @include('dashboard.departures',['departureTitle'=>$label,'departures'=>$desk->departures($user,$current_airport)])
    @endif
@break
@case('services')
@if($desk)
        @php
            $quick = $nextLeg ? ['standplan.index','loadsheet.index','opensimdeadhead.index','opensimreposition.index'] : ['opensimdeadhead.index','opensimreposition.index','standplan.index','sharedcockpit.index'];
            $shortcuts=array_intersect_key(array_merge(...array_values($desk->groups())),array_flip($quick));
        @endphp
        @if($shortcuts)
            <section class="hz-panel"><h2>{{ $label }}</h2><nav class="hz-tool-grid" aria-label="{{ $label }}">
                @foreach($shortcuts as $name=>[$title,$icon])
                    <a href="{{ route($name) }}"><i class="bi bi-{{ $icon }}"></i>{{ $title }}</a>
                @endforeach
            </nav></section>
        @endif
    @endif
@break
@case('freeroute')
@include('free-route-card',['dispatchTitle'=>$label])
@break
@case('last')
<section class="hz-panel hz-recent">
    <div class="hz-line"><h2>{{ $label }}</h2><a href="{{ route('frontend.pireps.index') }}">Logbook ↗</a></div>
    @if($last_pirep)
        <div class="hz-log-meta">
            <strong>{{ $last_pirep->ident }} · {{ $last_pirep->aircraft?->registration ?? '—' }}</strong>
            <span>{{ $last_pirep->submitted_at ? \Carbon\Carbon::parse($last_pirep->submitted_at)->utc()->format('j M · H:i').' UTC' : '' }}</span>
        </div>
        <a class="hz-route" href="{{ route('frontend.pireps.show',$last_pirep->id) }}">
            {{ $last_pirep->dpt_airport_id }} <span><i class="bi bi-airplane-fill"></i></span> {{ $last_pirep->arr_airport_id }}
        </a>
        <dl class="hz-performance">
            <div><dt>Duration</dt><dd>@minutestotime($last_pirep->flight_time)</dd></div>
            <div><dt>Landing rate</dt><dd>{{ is_numeric($last_pirep->landing_rate) ? number_format($last_pirep->landing_rate).' fpm' : '—' }}</dd></div>
            <div><dt>Score</dt><dd>{{ $last_pirep->score ?? '—' }}</dd></div>
        </dl>
        <div class="hz-line">
            <span class="hz-sub">{{ \App\Models\Enums\PirepState::label($last_pirep->state) }}</span>
            <a href="{{ route('frontend.pireps.edit',$last_pirep->id) }}">@lang('common.edit')</a>
            <a href="{{ route('frontend.pireps.show',$last_pirep->id) }}">View report</a>
            @if(!empty($activity['flight.telemetry']) && app('router')->has('opensimacars.debrief.show'))
                <a class="hz-replay" href="{{ route('opensimacars.debrief.show',$last_pirep->id) }}"><i class="bi bi-play-fill"></i> ACARS debrief</a>
            @endif
        </div>
    @else
        <p>@lang('dashboard.noreportsyet')</p>
        <a class="btn btn-primary" href="{{ route('frontend.pireps.create') }}">@lang('dashboard.fileonenow')</a>
    @endif
</section>
@break
@case('assignments')
@case('charters')
@case('tours')
@case('crew')
@if($desk) @include('dashboard.activities',['onlySource'=>$sources[$key],'customTitle'=>$label,'showEmpty'=>in_array($key,['crew','assignments','tours'],true)]) @endif
@break
@case('news')
<section class="hz-panel hz-bulletins">
    <h2>{{ $label }}</h2>
    {{ Widget::latestNews(['count'=>$item['count']]) }}
</section>
@break
@case('reports')
<section class="hz-panel"><h2>{{ $label }}</h2><div class="table-responsive">{{ Widget::latestPireps(['count'=>$item['count']]) }}</div></section>
@break
@case('weather')
<section class="hz-panel hz-weather">
                <div class="hz-line"><h2>{{ $label }}</h2><strong>{{ $current_airport }}</strong></div>
                @if($current_airport)
                    @php($reportHtml=(string) Widget::Weather(['icao'=>$current_airport]))
                    @if(trim(strip_tags($reportHtml))!=='')
                        {!! $reportHtml !!}
                    @else
                        <div class="hz-wx-empty"><i aria-hidden="true" class="bi bi-cloud-slash"></i> Weather report unavailable</div>
                    @endif
                @else
                    <p>No station assigned yet.</p>
                @endif
            </section>
@break
@case('tools')
@if($desk)
                <section class="hz-panel">
                    <div class="hz-line"><h2>{{ $label }}</h2><a href="{{ route('frontend.livemap.index') }}">Live map ↗</a></div>
                    <div class="hz-tool-grid">
                        @foreach(($desk->groups()['My flying']??[]) as $name=>[$title,$icon])
                            <a href="{{ route($name) }}"><i class="bi bi-{{ $icon }}"></i>{{ $title }}</a>
                        @endforeach
                        @if(app('router')->has('opensimacars.download'))<a href="{{ route('opensimacars.download') }}"><i class="bi bi-download"></i>ACARS</a>@endif
                    </div>
                </section>
            @endif
@break
@case('pilots')
<section class="hz-panel"><h2>{{ $label }}</h2>{{ Widget::latestPilots(['count'=>$item['count']]) }}</section>
@break
@case('notice')
<section class="hz-panel hz-notice"><h2><i class="bi bi-megaphone"></i> {{ $label }}</h2><div style="white-space:pre-wrap">{{ $layout['message'] }}</div></section>
@break
@endswitch
