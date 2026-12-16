@extends('opensimcore::admin-layout')
@section('title', 'Aircraft defect reports')
@section('os_intro','Maintenance and pilot points')
@section('os_body')
@include('opensimoperations::management-nav')
@include('opensimoperations::assets.maintenance')
@include('opensimoperations::assets.defects')
<div class="content jmaintenance jm-admin"><nav aria-label="Maintenance administration"><a href="{{ route('opensimoperations.admin.maintenance') }}">Management</a><a href="{{ route('opensimoperations.admin.maintenance.planning') }}">Planning board</a><a href="{{ route('opensimoperations.admin.defects') }}" aria-current="page">Defect reports</a></nav><header class="jm-heading"><div><h1>Listen to the flight deck.</h1><p>Review pilot observations, record findings and connect reports to maintenance work orders.</p></div></header><form method="GET" action="{{ route('opensimoperations.admin.defects') }}" class="jm-search"><label class="visually-hidden" for="defect-search">Aircraft or issue</label><input type="search" id="defect-search" name="q" value="{{ request('q') }}" placeholder="Aircraft or issue"><label class="visually-hidden" for="defect-filter">Status</label><select id="defect-filter" name="status">
@foreach(['open'=>'Open reports','all'=>'All reports','reported'=>'Reported','reviewing'=>'Reviewing','deferred'=>'Deferred','resolved'=>'Resolved','dismissed'=>'Dismissed'] as $key=>$label)
<option value="{{ $key }}" @if($status === $key) selected @endif>{{ $label }}</option>
@endforeach
</select><button type="submit">Filter queue</button></form><section class="jm-panel"><div class="jm-admin-table"><table><thead><tr><th>Report / aircraft</th><th>Observation</th><th>State / review date</th><th>Action</th></tr></thead><tbody>
@forelse($reports as $report)
<tr><td>#{{ $report->id }} · {{ $report->registration }}<small>{{ $report->flight_ident }} · Pilot #{{ $report->user_id }}</small></td><td><strong>{{ $report->title }}</strong><small>{{ ucfirst($report->component) }} · {{ ucfirst($report->phase) }} · Pilot priority: {{ ucfirst($report->priority) }}</small></td><td>{{ ucfirst($report->status) }}
@if($report->deferred_until)
<small>{{ \Carbon\Carbon::parse($report->deferred_until)->utc()->format('d M Y') }} {{ \Carbon\Carbon::parse($report->deferred_until)->isPast() ? '· Review overdue' : '' }}</small>
@endif
</td><td><a href="{{ route('opensimoperations.admin.defects.show', [$report->id]) }}">Review report →</a></td></tr>
@empty
<tr><td colspan="4">No reports match this queue.</td></tr>
@endforelse
</tbody></table></div>{{ $reports->links() }}</section><p class="jm-note">Reports never ground aircraft or spend funds automatically. Deferred dates are virtual review reminders, not an approved MEL.</p></div>
@endsection
