@extends('app')
@section('title','My aircraft maintenance updates')
@section('css')
@parent
@include('opensimoperations::assets.dispatch-availability')
@endsection
@section('content')
<header class="ja-heading"><div><h1>Your aircraft updates.</h1><p>Maintenance alerts tied to your bookings, with planned return times and matching alternatives. Return updates remain available if you remove an affected booking.</p></div><a class="jpt-button jda-notification-button" href="{{ route('opensimoperations.index') }}">Notification centre</a></header>
<h2>Aircraft in your bookings</h2><div class="jda-maintenance"><div class="jda-scroll"><table><thead><tr><th>Flight</th><th>Aircraft</th><th>Current availability</th><th>Next step</th></tr></thead><tbody>
@forelse($bookings as $booking)
<tr><td>{{ optional($booking->flight)->ident ?: 'Flight no longer available' }}</td><td>{{ optional($booking->aircraft)->registration ?: 'Not assigned' }}</td><td>{{ $booking->aircraft ? $bookingState[$booking->aircraft_id]['reason'] : 'Choose an aircraft during dispatch.' }}</td><td>
@if($booking->flight)
<a href="{{ route('frontend.flights.show',[$booking->flight_id]) }}#jfd-aircraft">Review aircraft</a>
@else
Flight no longer available
@endif
</td></tr>
@empty
<tr><td colspan="4">No active bookings. Maintenance updates from earlier affected bookings remain below.</td></tr>
@endforelse
</tbody></table></div></div><h2>Maintenance updates</h2><div class="jpt-inbox">
@forelse($updates as $update)
<article class="jpt-notice"><div class="jpt-notice-icon"><i class="fas fa-wrench" aria-hidden="true"></i></div><div class="jpt-notice-body"><h2>{{ $update->registration }} · {{ $update->returned_at ? 'Available again' : 'Maintenance affected your booking' }}</h2><p>{{ $update->flight_ident }} · {{ $update->sector }}</p><p>
@if($update->returned_at)
Returned to service {{ \Carbon\Carbon::parse($update->returned_at)->utc()->format('d M Y H:i') }} UTC. Review current availability before planning.
@else
{{ $update->reason }}
@endif
</p><footer><a href="{{ route('opensimoperations.maintenance-notices.show',[$update->id]) }}">Details & alternative aircraft <i class="fas fa-arrow-right" aria-hidden="true"></i></a></footer></div></article>
@empty
<div class="ja-empty"><h2>No maintenance disruptions recorded.</h2><p>When maintenance affects an aircraft in your bookings, its update will appear here and in your notification centre. Repeated checks do not create duplicate alerts.</p></div>
@endforelse
</div>{{ $updates->links() }}<p class="ja-note">Alternatives follow current pilot, flight, station and reservation restrictions. These updates never change a booking automatically.</p>
@endsection
