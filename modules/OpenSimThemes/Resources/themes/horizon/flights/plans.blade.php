<section class="hz-panel hz-plans">
    <div class="hz-line">
        <h2>SimBrief</h2>
        <a href="{{ route('frontend.flights.bids') }}">Manage bids →</a>
    </div>
    @if(!$planning['configured'])
        <p class="hz-sub">New plans are unavailable. The airline needs to configure SimBrief.</p>
    @elseif($planning['bids'])
        <p class="hz-sub">Reserve a flight to prepare its operational flight plan.</p>
    @else
        <p class="hz-sub">Choose a scheduled flight to prepare a plan.</p>
    @endif
    @foreach($reservations as $booking)
        @continue($plans->contains('flight_id',$booking->flight_id))
        <article class="hz-ticket">
            <div><small>Booked · {{ $booking->flight->ident }}</small>
                <h3>{{ $booking->flight->dpt_airport_id }} → {{ $booking->flight->arr_airport_id }}</h3>
                <span>{{ $booking->aircraft?->registration ?: 'Aircraft to select' }}</span>
            </div>
            @if($planning['configured'])
                <a class="btn btn-primary" href="{{ route('frontend.simbrief.generate',array_filter(['flight_id'=>$booking->flight_id,'aircraft_id'=>$booking->aircraft_id])) }}">Prepare briefing</a>
            @else
                <a href="{{ route('frontend.flights.show',$booking->flight_id) }}">Flight details →</a>
            @endif
        </article>
    @endforeach
    @forelse($plans as $plan)
        @php($reservation=$reservations->get($plan->flight_id))
        <article class="hz-ticket">
            <div>
                <small>{{ $plan->flight->ident }} · {{ $reservation?'Booked':'Saved plan only' }}</small>
                <h3>{{ $plan->flight->dpt_airport_id }} → {{ $plan->flight->arr_airport_id }}</h3>
                <span>{{ $plan->aircraft?->registration ?: 'No tail recorded' }} · {{ $plan->created_at?->utc()->format('d M Y · H:i \\U\\T\\C') ?: 'Time unavailable' }}</span>
                @if($reservation?->aircraft_id && $reservation->aircraft_id!=$plan->aircraft_id)
                    <p class="mb-0">This plan uses a different aircraft from your bid.</p>
                @endif
                @if($reservation && (!$plan->created_at || !$reservation->created_at || $plan->created_at->lt($reservation->created_at)))
                    <p class="mb-0">Check this plan against your latest booking.</p>
                @endif
            </div>
            <a class="btn btn-primary" href="{{ route('frontend.simbrief.briefing',$plan->id) }}">Open briefing ↗</a>
        </article>
    @empty
        <p class="mt-3">No saved briefings for upcoming flights.</p>
        <a href="{{ route('frontend.flights.index') }}">Browse schedule →</a>
    @endforelse
</section>
