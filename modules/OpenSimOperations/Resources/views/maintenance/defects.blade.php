@extends('opensimoperations::maintenance.layout')
@section('title', 'My defect reports')
@section('hangar')
<header class="jm-heading"><div><h1>Your aircraft reports.</h1><p>Record an issue observed during a simulator flight and follow its maintenance review.</p></div><a class="jm-mode" href="{{ route('opensimoperations.defects.create') }}">Report an issue</a></header>
<p class="jm-explanation">Reporting an issue does not ground the aircraft or spend airline funds. You can see your own reports; maintenance administrators review the full queue.</p>
<div class="jm-defect-list">
@forelse($reports as $report)
<article class="jm-panel"><div class="jd-title"><div><h2><a href="{{ route('opensimoperations.defects.show', [$report->id]) }}">{{ $report->title }}</a></h2><p>#{{ $report->id }} · {{ $report->registration }} · {{ $report->flight_ident }}</p></div><span class="jd-status">{{ ucfirst($report->status) }}</span></div><p>{{ ucfirst($report->component) }} · {{ ucfirst($report->phase) }} · Pilot priority: {{ ucfirst($report->priority) }}</p>
@if($report->deferred_until)
<p>Review date: {{ \Carbon\Carbon::parse($report->deferred_until)->utc()->format('d M Y') }}</p>
@endif
<a class="jm-open" href="{{ route('opensimoperations.defects.show', [$report->id]) }}">View findings & history <i class="fas fa-arrow-right" aria-hidden="true"></i></a></article>
@empty
<section class="jm-empty"><h2>No issue reports yet.</h2><p>Report an issue from one of your submitted flights. The aircraft and PIREP will be linked automatically.</p></section>
@endforelse
</div>{{ $reports->links() }}
@endsection
