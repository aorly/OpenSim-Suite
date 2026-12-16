@extends('app')
@section('title',trans_choice('common.flight',1).' '.$flight->ident)
@section('content')
    @php
        $pilot=auth()->user();
        $station=$pilot->curr_airport_id ?: $pilot->home_airport_id;
        $away=$station && $station!==$flight->dpt_airport_id;
        $desk=app()->bound('horizon.desk') ? app('horizon.desk') : null;
        $tools=$desk && class_exists(\Modules\OpenSimThemes\Services\PilotContext::class)
            ? app(\Modules\OpenSimThemes\Services\PilotContext::class)->navigation('frontend.flights.show',$pilot,['flight'=>$flight])['actions'] : [];
        $next=$tools['next']??null;
        unset($tools['next']);
        $plan=\App\Models\SimBrief::where('user_id',$pilot->id)->where('flight_id',$flight->id)
            ->whereNull('pirep_id')->whereNotNull('ofp_xml')->where('ofp_xml','!=','')->latest()->first(['id','aircraft_id','created_at']);
        $canBid=!setting('pilots.only_flights_from_current') || $station===$flight->dpt_airport_id;
        $reason=$desk && class_exists(\Modules\OpenSimCore\Services\OperatingCalendar::class)
            ? app(\Modules\OpenSimCore\Services\OperatingCalendar::class)->reasonForPilot($flight,$pilot) : null;
        $weather=array_filter(['Departure'=>$flight->dpt_airport_id,'Arrival'=>$flight->arr_airport_id,'Alternate'=>$flight->alt_airport_id]);
    @endphp
    @include('flights.sector-style')
    <div class="hz-sector-grid">
        <section class="hz-overview hz-panel">
            <div class="hz-line">
                <div>
                    <span class="hz-kicker">{{ $flight->airline?->name }}</span>
                    <h1>{{ $flight->ident }}</h1>
                </div>
                <span>{{ \App\Models\Enums\FlightType::label($flight->flight_type) }}</span>
            </div>
            <div class="hz-endpoints">
                <div>
                    <a href="{{ route('frontend.airports.show',$flight->dpt_airport_id) }}">{{ $flight->dpt_airport_id }}</a>
                    <strong>{{ $flight->dpt_time ?: '—' }}</strong>
                    <span>{{ $flight->dpt_airport?->name }}</span>
                </div>
                <div class="hz-track">
                    @if($flight->flight_time) @minutestotime($flight->flight_time) @endif
                    <span><i class="bi bi-airplane-fill" aria-hidden="true"></i><b class="visually-hidden">to</b></span>
                    @if($flight->distance){{ $flight->distance }} nm @endif
                </div>
                <div>
                    <a href="{{ route('frontend.airports.show',$flight->arr_airport_id) }}">{{ $flight->arr_airport_id }}</a>
                    <strong>{{ $flight->arr_time ?: '—' }}</strong>
                    <span>{{ $flight->arr_airport?->name }}</span>
                </div>
            </div>
            <dl>
                <div><dt>Subfleet</dt><dd>{{ $flight->subfleets->pluck('type')->unique()->join(' · ') ?: 'Any subfleet' }}</dd></div>
                @if($flight->airline?->iata)<div><dt>ICAO flight</dt><dd>{{ $flight->airline->icao }}{{ $flight->flight_number }}</dd></div>@endif
                @if(filled($flight->callsign) && !setting('simbrief.callsign',true))<div><dt>Callsign</dt><dd>{{ $flight->atc }}</dd></div>@endif
                @if($flight->alt_airport_id)<div><dt>Alternate</dt><dd><a href="{{ route('frontend.airports.show',$flight->alt_airport_id) }}">{{ $flight->alt_airport_id }}</a></dd></div>@endif
            </dl>
        </section>
        <section class="hz-panel hz-prepare">
            <span class="hz-kicker">{{ $bid?'Booked':'Not booked' }} @if($bid?->aircraft) · {{ $bid->aircraft->registration }} @endif</span>
            <h2>{{ $away?'Get to '.$flight->dpt_airport_id:($bid?'Prepare your flight':'Reserve this flight') }}</h2>
            @if($away)<p>You’re at <strong>{{ $station }}</strong>. This flight departs from <strong>{{ $flight->dpt_airport_id }}</strong>.</p>@endif
            @if($reason)<p>{{ $reason }}</p>@endif
            @if($next && ($away || !$plan))
                <a class="btn {{ $away || $bid?'btn-primary':'btn-outline-primary' }}" href="{{ $next[0] }}">{{ $next[1] }} →</a>
            @endif
            @if($plan)
                <a class="btn {{ $away?'btn-outline-primary':'btn-primary' }}" href="{{ route('frontend.simbrief.briefing',$plan->id) }}">Review saved briefing</a>
                <small>Saved {{ $plan->created_at?->utc()->format('d M Y H:i') ?? 'time unknown' }} UTC
                    @if($bid?->aircraft_id && $bid->aircraft_id!=$plan->aircraft_id) · Different aircraft @endif
                    @if($bid && $plan->created_at?->lt($bid->created_at)) · Predates your booking @endif
                </small>
            @endif
            @if($bid || ($canBid && !$reason))
                <button type="button" class="btn save_flight {{ $bid?'btn-outline-danger':($away?'btn-outline-primary':'btn-primary') }}"
                    x-saved-class="btn-outline-danger" x-id="{{ $flight->id }}">{{ $bid?__('flights.removebid'):__('flights.addbid') }}</button>
            @endif
            @if(!$plan && !$away && !$next)
                <small>{{ empty(setting('simbrief.api_key'))?'SimBrief generation is unavailable for this airline.':(!$bid && setting('simbrief.only_bids')?'Reserve to prepare a SimBrief plan.':'Check your flight requirements before planning.') }}</small>
            @endif
            <a href="{{ route('frontend.flights.index',['desk'=>'briefings']) }}">My briefings →</a>
        </section>
        <section class="hz-panel hz-chart">
            <div class="hz-line"><h2>Route</h2><button class="btn btn-outline-primary btn-sm" type="button" id="hz-fit" hidden>Fit route</button></div>
            @include('flights.map')
            @if(filled($flight->route))<p class="font-monospace mb-0 mt-3">{{ $flight->route }}</p>@endif
        </section>
        <div class="hz-side">
            @if(!$plan && (!$flight->user_id || $flight->route_code==='FREE'))
                @includeIf('opensimloadsheet::sector')
            @endif
            <section class="hz-panel hz-wx">
                <h2>@lang('flights.weather')</h2>
                <div class="nav nav-pills" role="tablist" aria-label="Airport weather">
                    @foreach($weather as $label=>$icao)
                        <button class="nav-link {{ $loop->first?'active':'' }}" type="button" role="tab" data-bs-toggle="pill" data-bs-target="#wx-{{ $loop->index }}" id="wx-label-{{ $loop->index }}" aria-controls="wx-{{ $loop->index }}" aria-selected="{{ $loop->first?'true':'false' }}" aria-label="{{ $label }} {{ $icao }}">{{ $icao }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach($weather as $label=>$icao)
                        <div id="wx-{{ $loop->index }}" role="tabpanel" aria-labelledby="wx-label-{{ $loop->index }}" class="tab-pane {{ $loop->first?'active show':'' }}">
                            <small>{{ $label }} · {{ $icao }}</small>
                            {{ Widget::Weather(['icao'=>$icao]) }}
                        </div>
                    @endforeach
                </div>
            </section>
            <nav class="hz-panel hz-related" aria-label="Flight tools">
                @foreach($tools as [$url,$title,$icon])
                    <a href="{{ $url }}"><i class="bi bi-{{ $icon }}"></i>{{ $title }}</a>
                @endforeach
                @if($acars_plugin)<a href="vmsacars:{{ $bid?'bid/'.$bid->id:'flight/'.$flight->id }}">Load in vmsACARS</a>@endif
                <a href="{{ route('frontend.pireps.create',['flight_id'=>$flight->id]) }}"><i class="bi bi-file-earmark-text"></i>@lang('pireps.newpirep')</a>
            </nav>
        </div>
    </div>
    @if(filled($flight->notes))
        <section class="hz-panel mt-3"><h2>@lang('common.notes')</h2>{!! $flight->notes !!}</section>
    @endif
    @if(setting('bids.block_aircraft',false))
        @include('flights.bids_aircraft')
    @endif
@endsection
@include('flights.scripts')
