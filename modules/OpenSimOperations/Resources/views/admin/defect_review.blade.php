@extends('opensimcore::admin-layout')
@section('title', 'Review aircraft issue #'.$report->id)
@section('os_intro','Maintenance and pilot points')
@section('os_body')
@include('opensimoperations::management-nav')
@include('opensimoperations::assets.maintenance')
@include('opensimoperations::assets.defects')
<div class="content jmaintenance jm-admin"><header class="jm-heading"><div><a href="{{ route('opensimoperations.admin.defects') }}">Defect review queue</a><h1>Review report #{{ $report->id }}</h1><p>{{ $report->registration }} · {{ $report->flight_ident }}</p></div><a href="{{ ($report->registration ? route('opensimoperations.maintenance.show',[$report->registration]) : route('opensimoperations.maintenance')) }}" class="jm-mode">Aircraft maintenance</a></header>
@if(session('success'))
<p class="jm-feedback" role="status">{{ session('success') }}</p>
@endif
@if($errors->any())
<div class="jm-feedback" role="alert"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
<div class="jm-columns"><div>
@include('opensimoperations::maintenance.defect_details')
</div><section class="jm-panel">
@if(!in_array($report->status,['resolved','dismissed']) && !$report->work_order_id)
<h2>Approve a repair</h2><p>Suggested service: <strong>{{ $repairJobs[$recommended]['name'] }}</strong>. This suggestion uses the reported component; confirm the appropriate work after reviewing the report.</p>
<form method="POST" action="{{ route('opensimoperations.admin.defects.repair',[$report->id]) }}">@csrf<input type="hidden" name="version" value="{{ $report->version }}"><label class="jm-label" for="repair-kind">Repair service</label><select id="repair-kind" name="repair_kind" required>
@foreach($repairJobs as $key=>$repairJob)
<option value="{{ $key }}" @if(old('repair_kind',$report->repair_kind ?: $recommended)===$key) selected @endif>{{ $repairJob['name'] }} · {{ number_format($repairJob['cost'],2) }} {{ setting('units.currency','USD') }}</option>
@endforeach
</select><label class="jm-label" for="repair-resolution">After work order completion</label><select id="repair-resolution" name="auto_resolve"><option value="0">Keep report open for findings review</option><option value="1" @if(old('auto_resolve',$report->auto_resolve)) selected @endif>Resolve this report automatically after the approved repair</option></select><label class="jm-label" for="repair-findings">Repair scope and approval notes</label><textarea id="repair-findings" name="findings" rows="3" minlength="20" maxlength="5000" required>{{ old('findings') }}</textarea><button class="jm-primary" type="submit">Approve repair & queue work</button></form>
@if($report->repair_kind)
<p class="jm-feedback">Queued repair: {{ $repairJobs[$report->repair_kind]['name'] }}. Administrator #{{ $report->repair_approved_by }} approved this work. No payment is made until scheduling permits a start.</p>
@endif
@endif
<h2>Maintenance disposition</h2><form action="{{ route('opensimoperations.admin.defects.update', [$report->id]) }}" method="POST">@csrf<input type="hidden" name="version" value="{{ $report->version }}"><label class="jm-label" for="review-status">Status</label><select id="review-status" name="status" required>
@foreach(['reported','reviewing','deferred','resolved','dismissed'] as $state)
<option value="{{ $state }}" @if(old('status',$report->status) === $state) selected @endif>{{ ucfirst($state) }}</option>
@endforeach
</select><label class="jm-label" for="review-job">Linked work order</label><select id="review-job" name="work_order_id"><option value="">No linked work order</option>
@foreach($jobs as $job)
<option value="{{ $job->id }}" @if(old('work_order_id',$report->work_order_id) == $job->id) selected @endif>#{{ $job->id }} · {{ $job->title }} · {{ $job->status }}</option>
@endforeach
</select><p class="jm-note">Only jobs for this aircraft are offered. A linked job must be completed before resolving the issue.</p><label class="jm-label" for="review-date">Review date if deferred (UTC)</label><input type="date" id="review-date" name="deferred_until" min="{{ now('UTC')->addDay()->format('Y-m-d') }}" max="{{ now('UTC')->addDays(90)->format('Y-m-d') }}" value="{{ old('deferred_until',$report->deferred_until ? \Carbon\Carbon::parse($report->deferred_until)->utc()->format('Y-m-d') : '') }}"><label class="jm-label" for="review-findings">Inspection findings / reason</label><textarea id="review-findings" name="findings" rows="7" minlength="20" maxlength="5000" required>{{ old('findings') }}</textarea><p class="jm-note">Every save appends a permanent history entry. Reopen resolved or dismissed reports by selecting Reviewing. Aircraft state and airline funds are managed through work orders.</p><button type="submit" class="jm-primary">Save review & history</button></form><a class="jm-open" href="{{ route('opensimoperations.admin.maintenance', ['aircraft_id'=>$report->aircraft_id]) }}">Open a maintenance work order →</a></section></div></div>
@endsection
