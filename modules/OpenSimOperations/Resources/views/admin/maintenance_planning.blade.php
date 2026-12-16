@extends('opensimcore::admin-layout')
@section('title', 'Maintenance planning')
@section('os_intro','Maintenance and pilot points')
@section('os_body')
@include('opensimoperations::management-nav')
@include('opensimoperations::assets.maintenance')
<div class="content jmaintenance jm-admin"><nav aria-label="Maintenance administration"><a href="{{ route('opensimoperations.admin.maintenance') }}">Management</a><a href="{{ route('opensimoperations.admin.maintenance.planning') }}" aria-current="page">Planning board</a><a href="{{ route('opensimoperations.admin.defects') }}">Defect reports</a></nav>
<header class="jm-heading"><div><h1>Plan the next service.</h1><p>Service margins beside actual aircraft commitments. Review the operational impact before opening a work order.</p></div><span class="jm-mode">Fleet planning</span></header>
<form class="jm-search" method="GET" action="{{ route('opensimoperations.admin.maintenance.planning') }}"><label class="visually-hidden" for="planning-search">Aircraft registration</label><input type="search" name="q" id="planning-search" value="{{ request('q') }}" placeholder="Aircraft registration"><label class="visually-hidden" for="planning-subfleet">Subfleet</label><select name="subfleet_id" id="planning-subfleet"><option value="">All subfleets</option>
@foreach($subfleets as $sf)
<option value="{{ $sf->id }}" @if(request('subfleet_id') == $sf->id) selected @endif>{{ $sf->type }} · {{ optional($sf->airline)->icao }}</option>
@endforeach
</select><label class="visually-hidden" for="planning-focus">Attention filter</label><select name="focus" id="planning-focus">
@foreach(['all'=>'All aircraft','intervention'=>'Needs intervention','overdue'=>'Service overdue','inspection'=>'Landing inspection flags','defects'=>'Open pilot reports','release'=>'Automatic release pending','servicing'=>'Service in progress','approaching'=>'Service approaching','data'=>'Data review'] as $key=>$label)
<option value="{{ $key }}" @if($focus === $key) selected @endif>{{ $label }}</option>
@endforeach
</select><label class="visually-hidden" for="planning-sort">Sort aircraft</label><select name="sort" id="planning-sort">
@foreach(['priority'=>'Intervention first','registration'=>'Registration A–Z','margin'=>'Lowest service margin'] as $key=>$label)
<option value="{{ $key }}" @if($sort === $key) selected @endif>{{ $label }}</option>
@endforeach
</select><button type="submit">Filter board</button></form>
<div class="jm-intervention-summary"><p>{{ $interventionCount }} aircraft need intervention within this search. Showing {{ $aircrafts->firstItem() ?: 0 }}–{{ $aircrafts->lastItem() ?: 0 }} of {{ $aircrafts->total() }} matching aircraft.</p><a href="{{ route('opensimoperations.admin.maintenance.planning', array_merge(request()->only(['q','subfleet_id']), ['focus'=>'intervention','sort'=>'priority'])) }}">Show intervention queue →</a></div>
<p class="jm-note">Priority order: inspection flags or overdue/high-priority report reviews, automatic release, overdue servicing, then other open pilot reports. Data gaps and work already in progress are labelled separately. No aircraft is grounded by these filters.</p>
<section class="jm-panel"><div class="jm-admin-table"><table class="jm-planning-table"><thead><tr><th>Aircraft / station</th><th>Service remaining</th><th>Bookings & saved rotations</th><th>Maintenance / action</th></tr></thead><tbody>
@forelse($aircrafts as $ac)
@php $profile = $profiles[$ac->id]; $aircraftBookings = $bookings->get($ac->id, collect()); $aircraftRotations = $rotations->get($ac->id, collect()); @endphp
<tr><td><span class="jm-priority-label {{ $priorities[$ac->id]['intervention'] ? 'needs-attention' : '' }}">{{ $priorities[$ac->id]['label'] }}</span><strong>{{ $ac->registration }}</strong>
@if(count($priorities[$ac->id]['reasons']))
<ul class="jm-priority-reasons">
@foreach($priorities[$ac->id]['reasons'] as $reason)
<li>{{ $reason }}</li>
@endforeach
</ul>
@endif<p>{{ $ac->icao }} · {{ optional($ac->subfleet)->type }}<br>{{ $ac->airport_id ?: 'Station unrecorded' }} · {{ optional(optional($ac->subfleet)->airline)->icao }}</p><small>{{ \App\Models\Enums\AircraftState::label($ac->state) }} · {{ trans(\App\Models\Enums\AircraftStatus::label($ac->status)) }}</small></td><td>
@foreach($profile['components'] as $component)
<div class="jm-plan-component"><strong>{{ $component['label'] }}</strong>
@if($component['score'] === null)
<small>No accepted-flight baseline</small>
@else
<span>{{ $component['due'] ? 'Service due' : ($component['remaining_hours'] === null ? 'Hours incomplete' : number_format($component['remaining_hours'],1).'h').' / '.$component['remaining_cycles'].' cycles / '.floor($component['remaining_days']).' days left' }}</span>
@endif
@if($component['missing_hour_reports'])
<small>{{ $component['missing_hour_reports'] }} reports lack recorded flight time; an hour margin cannot be confirmed.</small>
@endif
</div>
@endforeach
@if($defectCounts->get($ac->id,0))
<a class="jm-plan-alert" href="{{ route('opensimoperations.admin.defects', ['q'=>$ac->registration]) }}">{{ $defectCounts->get($ac->id) }} open pilot issue reports →</a>
@endif
@if($profile['inspection_required'])
<strong class="jm-plan-alert">Landing inspection review required</strong>
@endif
</td><td>
@forelse($aircraftBookings as $booking)
<p><strong>Booking #{{ $booking->id }}</strong><br>{{ optional($booking->flight)->dpt_airport_id }} → {{ optional($booking->flight)->arr_airport_id }}<small>Pilot #{{ $booking->user_id }} · no departure date recorded on the booking</small></p>
@empty
<p>No assigned aircraft bookings.</p>
@endforelse
@foreach($aircraftRotations as $rotation)
<p><strong>Saved rotation · pilot #{{ $rotation->user_id }}</strong><br>
@foreach(json_decode($rotation->legs,true) ?: [] as $flightId)
@php $leg = $flights->get($flightId); @endphp
<span>{{ $leg ? $leg->dpt_airport_id.' → '.$leg->arr_airport_id : 'Flight unavailable' }}</span><br>
@endforeach
<small>Saved itinerary; includes completed legs and does not reserve the aircraft.</small></p>
@endforeach
</td><td>
@if($profile['active'])
<strong>{{ $profile['active']->title }}</strong><p>{{ \Carbon\Carbon::parse($profile['active']->ends_at)->utc()->format('d M H:i') }} UTC planned finish</p><small>Administrator release required for funded work orders.</small>
@elseif($ac->status === \App\Models\Enums\AircraftStatus::ACTIVE && $ac->state == \App\Models\Enums\AircraftState::PARKED && $aircraftBookings->isEmpty())
<a href="{{ route('opensimoperations.admin.maintenance', ['subfleet_id'=>$ac->subfleet_id, 'aircraft_id'=>$ac->id]) }}">Review program & schedule →</a>
@else
<p>Resolve aircraft status or bookings before servicing.</p>
@endif
<a class="jm-open" href="{{ ($ac->registration ? route('opensimoperations.maintenance.show',[$ac->registration]) : route('opensimoperations.maintenance')) }}">Aircraft maintenance history</a></td></tr>
@empty
<tr><td colspan="4">No aircraft match the selected filters.</td></tr>
@endforelse
</tbody></table></div>{{ $aircrafts->links() }}</section>
<section class="jm-panel"><h2>Events in the next 30 days</h2><p>These are airline planning dates. Aircraft assignments are not recorded by the event module, so no aircraft conflict is inferred.</p><div class="jm-event-context">
@forelse($events as $event)
<article><h3>{{ $event->title }}</h3><p>{{ $event->start_date->copy()->utc()->format('d M H:i') }} – {{ $event->end_date->copy()->utc()->format('d M H:i') }} UTC</p><small>{{ $event->route_code ?: 'No route code assigned' }}</small></article>
@empty
<p>No active or upcoming events fall within this window.</p>
@endforelse
</div></section><p class="jm-note">Remaining hours, cycles and days are independent limits: the first one reached makes service due. No utilisation forecast or future booking date is invented. Work-order availability and airline funds are checked again when scheduling.</p></div>
@endsection
