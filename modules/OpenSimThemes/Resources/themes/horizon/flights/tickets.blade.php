    @foreach($flights as $flight)
        @php
            $bid=$reservations->get($flight->id);
            $plan=$plans->firstWhere('flight_id',$flight->id);
        @endphp
        <article class="hz-panel hz-ticket">
            <div class="hz-carrier">
                <a href="{{ route('frontend.flights.show',$flight->id) }}">{{ $flight->ident }}</a>
                <small>{{ $flight->airline?->name }} · {{ \App\Models\Enums\FlightType::label($flight->flight_type) }}
                    @if(filled($flight->callsign) && !setting('simbrief.callsign',true)) · {{ $flight->atc }} @endif
                </small>
            </div>
            <div class="hz-pair">
                <div>
                    <a href="{{ route('frontend.airports.show',$flight->dpt_airport_id) }}">{{ $flight->dpt_airport_id }}</a>
                    <strong>{{ $flight->dpt_time }}</strong><small>{{ $flight->dpt_airport?->name }}</small>
                </div>
                <div class="hz-duration">
                    @if($flight->flight_time) @minutestotime($flight->flight_time) @endif
                    <span><i class="bi bi-airplane-fill" aria-label="to"></i></span>
                    @if($flight->distance) {{ $flight->distance }} nm @endif
                </div>
                <div>
                    <a href="{{ route('frontend.airports.show',$flight->arr_airport_id) }}">{{ $flight->arr_airport_id }}</a>
                    <strong>{{ $flight->arr_time }}</strong><small>{{ $flight->arr_airport?->name }}</small>
                </div>
            </div>
            <div class="hz-ticket-actions">
                @if($bid && app('router')->has('sharedcockpit.index'))
                    <a href="{{ route('sharedcockpit.index',['bid'=>$bid->id]) }}#host">List for shared cockpit ↗</a>
                @endif
                @if($bid?->aircraft)<small>Reserved · {{ $bid->aircraft->registration }}</small>@endif
                @if($plan)
                    <a class="btn btn-primary" href="{{ route('frontend.simbrief.briefing',$plan->id) }}">Review briefing</a>
                @elseif($planning['configured'] && (!$planning['bids'] || $bid))
                    <a class="btn btn-primary" href="{{ route('frontend.simbrief.generate',array_filter(['flight_id'=>$flight->id,'aircraft_id'=>$bid?->aircraft_id])) }}">Prepare briefing</a>
                @endif
                @if($bid || !setting('pilots.only_flights_from_current') || $flight->dpt_airport_id===$station)
                    <button class="btn save_flight {{ $bid?'btn-outline-danger':'btn-outline-primary' }}" x-id="{{ $flight->id }}" x-saved-class="btn-outline-danger" type="button">{{ $bid?__('flights.removebid'):__('flights.addbid') }}</button>
                @endif
            </div>
            <footer>
                <small>{{ $flight->subfleets->pluck('type')->unique()->join(' · ') ?: 'Any subfleet' }}</small>
                <a href="{{ route('frontend.flights.show',$flight->id) }}">Flight details</a>
                @if($acars_plugin)
                    <a href="vmsacars:{{ $bid?'bid/'.$bid->id:'flight/'.$flight->id }}">Load in vmsACARS</a>
                @endif
                <a href="{{ route('frontend.pireps.create',['flight_id'=>$flight->id]) }}">@lang('pireps.newpirep')</a>
            </footer>
        </article>
    @endforeach
