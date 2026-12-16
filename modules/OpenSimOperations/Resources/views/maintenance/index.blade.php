@extends('opensimoperations::maintenance.layout')
@section('title', 'Maintenance hangar')
@section('hangar')
<header class="jm-heading"><div><h1>Keep the fleet in shape.</h1><p>Plan servicing from recorded flight hours, cycles and calendar age. Follow funded work orders and aircraft service history.</p></div><span class="jm-mode">Airline-funded maintenance</span></header>
<p class="jm-explanation">Percentages show remaining service interval, not real airworthiness. New work orders are paid by the aircraft airline and place it in Maintenance status until automatic release after the scheduled service time.</p>
<form class="jm-search" method="GET" action="{{ route('opensimoperations.maintenance') }}"><label for="hangar-search">Find an aircraft</label><input id="hangar-search" name="q" type="search" value="{{ request('q') }}" placeholder="Registration, type or station"><button type="submit">Search hangar</button></form>
<div class="jm-grid">
@forelse($aircrafts as $ac)
@php $condition = $profiles[$ac->id]; @endphp
<article class="jm-aircraft"><header><span>{{ $ac->icao }}</span><span>{{ $ac->airport_id ?: 'Station unrecorded' }}</span></header><h2><a href="{{ ($ac->registration ? route('opensimoperations.maintenance.show',[$ac->registration]) : route('opensimoperations.maintenance')) }}">{{ $ac->registration }}</a></h2><p>{{ $ac->name }}</p><div class="jm-condition"><strong>{{ $condition['score'] === null ? '—' : $condition['score'].'%' }}</strong><span>{{ $condition['active'] ? 'Service in progress' : ($condition['inspection_required'] ? 'Inspection review required' : ($condition['score'] === null ? 'No accepted-flight history' : ($condition['score'] <= 0 ? 'Service due' : ($condition['score'] < 40 ? 'Plan service soon' : ($condition['score'] < 70 ? 'Monitor wear' : 'Within service interval'))))) }}</span></div>
@if($condition['score'] !== null)
<meter min="0" max="100" low="40" high="70" optimum="100" value="{{ $condition['score'] }}" aria-label="Service interval remaining for {{ $ac->registration }}">{{ $condition['score'] }}%</meter>
@endif
<dl>
@foreach($condition['components'] as $component)
<div><dt>{{ $component['label'] }}</dt><dd>{{ $component['score'] === null ? 'No data' : $component['score'].'%' }}</dd></div>
@endforeach
</dl><a class="jm-open" href="{{ ($ac->registration ? route('opensimoperations.maintenance.show',[$ac->registration]) : route('opensimoperations.maintenance')) }}">Inspect aircraft <i class="fas fa-arrow-right" aria-hidden="true"></i></a></article>
@empty
<section class="jm-empty"><h2>No aircraft found.</h2><p>Try another registration, type or station within your fleet access.</p></section>
@endforelse
</div><div class="jm-pagination">{{ $aircrafts->links() }}</div>
@endsection
