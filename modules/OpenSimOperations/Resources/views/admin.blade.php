@extends('opensimcore::admin-layout')
@section('title', 'Fleet operations')
@section('os_intro')Monitor scheduled jobs, maintenance and pilot points.@endsection
@section('os_body')
@include('opensimoperations::management-nav')
<div class="container-fluid">

@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@if(isset($errors) && $errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="os-status">@foreach($health as $job)
<div><strong>{{ $job['label'] }}</strong> <span class="os-tag {{ $job['status']==='Succeeded' ? 'os-good' : '' }}">{{ $job['status'] }}</span><small>{{ $job['observed_at'] ?? 'No run recorded' }} {{ $job['message'] ?? '' }}</small></div>
@endforeach</div>
<div class="os-grid"><section class="os-panel">
<h3>Maintenance</h3>
<form method="post" action="{{ route('opensimoperations.admin.policy') }}">@csrf
<label class="os-toggle"><input name="auto_start" type="checkbox" value="1" @checked($auto->auto_start)> Authorize automatic work orders and airline charges</label>
<button class="btn btn-primary">Save policy</button></form>
<details><summary>Open a work order</summary>
<form method="post" action="{{ route('opensimoperations.admin.start') }}">@csrf
<label class="d-block">Aircraft<select name="aircraft" class="form-control" required>
@foreach($fleet as $plane)<option value="{{ $plane->id }}">{{ $plane->registration }}</option>@endforeach
</select></label>
<label class="d-block">Standard program<select class="form-control" name="kind">
@foreach($kinds as $id=>$kind)<option value="{{ $id }}">{{ $kind['name'] }} · {{ $kind['minutes'] }} min · {{ $kind['cost'] }}</option>@endforeach
</select></label>
<label class="d-block">Work notes<input class="form-control" name="notes"></label>
<label class="os-toggle"><input type="checkbox" required name="confirm"> Charge the airline at the applicable subfleet rate</label>
<button class="btn btn-primary">Start maintenance</button>
</form></details>
@foreach($jobs as $job)
<h4>#{{ $job->id }} · {{ $fleet->firstWhere('id',$job->aircraft_id)?->registration ?? $job->aircraft_id }} · {{ $job->title }}</h4>
<p>{{ $job->status }} · {{ $job->ends_at }} · {{ $job->notes }}</p>
@if($job->status==='in_progress')
<form method="post" action="{{ route('opensimoperations.admin.resolve') }}">@csrf
<input type="hidden" name="job" value="{{ $job->id }}">
<label>Sign-off notes<input name="notes" class="form-control" required></label>
<button class="btn btn-primary" name="action" value="complete">Complete</button>
<button class="btn btn-secondary" name="action" value="cancel">Cancel and refund</button></form>
@endif
@endforeach
{{ $jobs->links() }}
<h3>Open issues</h3>
@forelse($defects as $issue)
<h4>{{ $issue->registration }} · {{ $issue->title }} · {{ $issue->priority }}</h4>
<p>{{ $issue->description }} · {{ $issue->status }} · {{ $issue->findings }}</p>
<form method="post" action="{{ route('opensimoperations.admin.review') }}">@csrf
<input type="hidden" name="issue" value="{{ $issue->id }}"><input type="hidden" name="version" value="{{ $issue->version }}">
<label class="d-block">Findings<input name="findings" class="form-control" required></label>
<label>Decision<select name="status" class="form-control">
@foreach(['reviewing','approve','resolved','dismissed'] as $state)<option value="{{ $state }}">{{ ucfirst($state) }}</option>@endforeach
</select></label>
<label>Repair if approved<select class="form-control" name="repair_kind">
@foreach($kinds as $id=>$kind)<option value="{{ $id }}">{{ $kind['name'] }}</option>@endforeach
</select></label>
<button class="btn btn-primary">Record decision</button></form>
@empty
<p>No open issues.</p>
@endforelse
{{ $defects->links() }}
</section><section class="os-panel">
<h3>Points recovery</h3>
@forelse($pending as $item)
<p>Pilot #{{ $item->user_id }} · {{ $item->attempts }} attempts · {{ $item->updated_at }}</p>
@empty
<p>No pending accounts.</p>
@endforelse
<form method="post" action="{{ route('opensimoperations.admin.retry') }}">@csrf
<label>Pilot ID<input class="form-control" type="number" name="pilot" required></label>
<button class="btn btn-primary">Reconcile</button></form>
<details><summary>Scoring rates</summary>
<form method="post" action="{{ route('opensimoperations.admin.rates') }}">@csrf
@foreach($rates as $key=>$rate)
<label class="d-block">{{ ucfirst(str_replace('_',' ',$key)) }}<input class="form-control" type="number" min="0" max="100000" required name="rates[{{ $key }}]" value="{{ $rate }}"></label>
@endforeach
<button class="btn btn-primary">Save rates</button></form></details>
</section></div>

</div>
@endsection
