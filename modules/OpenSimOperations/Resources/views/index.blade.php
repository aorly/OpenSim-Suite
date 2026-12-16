@extends('app')
@section('title','Pilot operations')
@section('content')
@include('opensimoperations::pilot-nav')
<div class="container-fluid">
<h2>Pilot operations</h2>
@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@if(isset($errors) && $errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row"><section class="col-md-6">
<h3>{{ number_format($balance) }} points</h3>
<table class="table"><thead><tr><th>Date</th><th>Activity</th><th>Points</th></tr></thead><tbody>
@forelse($ledger as $row)
<tr><td>{{ $row->earned_at }}</td><td>{{ $row->label }}</td><td>{{ $row->points }}</td></tr>
@empty
<tr><td colspan="3">No activity yet.</td></tr>
@endforelse
</tbody></table>{{ $ledger->links() }}
</section><section class="col-md-6">
<h3>Aircraft issues</h3>
@foreach($reports as $issue)
<p><strong>{{ $issue->registration }} · {{ $issue->title }}</strong> · {{ $issue->status }}<br>{{ $issue->findings }}</p>
@endforeach
@if($flights->isNotEmpty())
<form method="post" action="{{ route('opensimoperations.submit') }}">@csrf
<input type="hidden" name="request_key" value="{{ Illuminate\Support\Str::uuid() }}">
<label class="d-block">Flight<select name="pirep_id" class="form-control">
@foreach($flights as $flight)
<option value="{{ $flight->id }}">{{ $flight->submitted_at }} · {{ $flight->aircraft->registration }} · {{ $flight->dpt_airport_id }} → {{ $flight->arr_airport_id }}</option>
@endforeach
</select></label>
@foreach(['component'=>['airframe','engines','gear','avionics','other'],'phase'=>['ground','departure','cruise','arrival'],'priority'=>['normal','high']] as $name=>$values)
<label class="d-block">{{ ucfirst($name) }}<select class="form-control" name="{{ $name }}">
@foreach($values as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach
</select></label>
@endforeach
<label class="d-block">Issue<input class="form-control" name="title" maxlength="160" required></label>
<label class="d-block">Observations<textarea class="form-control" name="description" required></textarea></label>
<button class="btn btn-primary">Report issue</button>
</form>
@else
<p>Submit a flight with an aircraft to report an issue.</p>
@endif
</section></div>

</div>
@endsection
