@php
    $simulation=app(\Modules\OpenSimLoadsheet\Services\LoadSimulation::class);
    $tail=$bid?->aircraft ?? $simulation->exampleAircraft($flight);
@endphp
@if($tail)
<section class="hz-panel">
    <strong>{{ $bid?->aircraft ? 'Reserved aircraft' : 'Example aircraft' }} · {{ $tail->registration }} · {{ $tail->icao }}</strong>
    @include('opensimloadsheet::summary',['load'=>$simulation->make($tail,$flight->flight_type,$flight)])
    @unless($bid?->aircraft)<small>Final load follows your booking and aircraft selection.</small>@endunless
</section>
@endif