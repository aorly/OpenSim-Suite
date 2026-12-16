@extends('app')
@section('title',$notice->registration.' · Booking maintenance update')
@section('css')
@parent
@include('opensimoperations::assets.dispatch-availability')
@endsection
@section('content')
<header class="ja-heading"><div><a href="{{ route('opensimoperations.maintenance-notices') }}">All aircraft updates</a><h1>{{ $notice->registration }}.</h1><p>{{ $notice->flight_ident }} · {{ $notice->sector }} · Booking #{{ $notice->bid_id }}</p></div><span class="jda-status {{ $current && $current['available'] ? '' : 'is-blocked' }}">{{ $current && $current['available'] ? 'Active and parked now' : 'Unavailable for dispatch now' }}</span></header>
<section class="jda-maintenance"><h2>Your maintenance update</h2><p>First detected {{ \Carbon\Carbon::parse($notice->observed_at)->utc()->format('d M Y H:i') }} UTC.</p>
@if($notice->returned_at)
<p>Returned to service {{ \Carbon\Carbon::parse($notice->returned_at)->utc()->format('d M Y H:i') }} UTC.</p>
@endif
<p><strong>Current status:</strong> {{ $current ? $current['reason'] : 'The aircraft record is no longer available.' }}</p>
@if($aircraft)
<a href="{{ ($aircraft->registration ? route('opensimoperations.maintenance.show',[$aircraft->registration]) : route('opensimoperations.maintenance')) }}">Aircraft maintenance history</a>
@endif
</section><section><h2>Matching alternative aircraft</h2><p>Current matches for this flight and your pilot permissions. Availability is checked again when you book or generate a plan. Your booking has not been changed.</p><div class="jda-maintenance"><div class="jda-scroll"><table><thead><tr><th>Aircraft</th><th>Type / subfleet</th><th>Station</th><th>Profile</th></tr></thead><tbody>
@forelse($alternatives as $alternative)
<tr><td>{{ $alternative->registration }}</td><td>{{ $alternative->icao }} · {{ optional($alternative->subfleet)->type }}</td><td>{{ $alternative->airport_id ?: 'Station not recorded' }}</td><td><a href="{{ ($alternative->registration ? route('opensimoperations.maintenance.show',[$alternative->registration]) : route('opensimoperations.maintenance')) }}">Hangar record</a></td></tr>
@empty
<tr><td colspan="4">No alternative aircraft match the current restrictions.</td></tr>
@endforelse
</tbody></table></div></div>
@if($flight)
<a class="jpt-button" href="{{ route('frontend.flights.show',[$flight->id]) }}#jfd-aircraft">Review flight & booking options</a>
@endif
<a class="jpt-button" href="{{ route('frontend.flights.bids') }}">Manage my bookings</a></section>
@endsection
