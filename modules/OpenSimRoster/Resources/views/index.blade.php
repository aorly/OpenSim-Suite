@extends('app')
@section('title','My flight assignments')
@section('css') @parent @include('opensimroster::style') @endsection
@section('content')
@include('opensimcore::flight-board')
<div class="os-flight">
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<header class="of-head"><div><div class="of-tag">Monthly roster · {{ auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id }}</div><h1>My assignments</h1></div>
<form method="GET" class="of-line"><label for="assignment-month">Duty month</label><input class="form-control" style="width:auto" type="month" id="assignment-month" name="month" value="{{ substr($month,0,7) }}"><button class="btn btn-primary">Open roster</button></form></header>
<section class="of-card of-dark"><div class="of-line"><h2>{{ \Carbon\Carbon::parse($month)->format('F Y') }}</h2><strong>{{ $rows->where('status','completed')->count() }} of {{ $rows->count() }} completed</strong></div>
<p>Fly each sector during its duty window. Accepted reports count toward your monthly total.</p></section>
@if(!$ready)<p class="ja-empty">Assignments are awaiting storage installation by an administrator.</p>@else
@if($rows->isEmpty())<section class="of-card"><h2>No assignments for this month</h2><p>New rosters start at your recorded station. Only eligible scheduled flights operating on the issue date are selected, up to {{ $policy['max_minutes'] }} minutes each.</p>
@if($policy['self_service'] && substr($month,0,7) === now('UTC')->format('Y-m'))<form method="POST" action="{{ route('opensimroster.generate') }}">@csrf<button type="submit" class="btn btn-primary">Generate my monthly roster</button></form>@endif</section>
@else
<div class="mb-3">
    <label for="os-roster-progress">Monthly completion</label>
    <progress class="w-100" id="os-roster-progress" value="{{ $rows->where('status','completed')->count() }}" max="{{ max(1,$rows->count()) }}"></progress>
</div>
<ol class="of-grid list-unstyled">@foreach($rows as $assignment)
@php($expired = $assignment->status === 'assigned' && \Carbon\Carbon::parse($assignment->ends_at,'UTC')->isPast())
<li class="of-card"><div class="of-tag">Sector {{ $assignment->slot }}</div><div><div class="of-line"><strong>{{ $assignment->flight_ident }}</strong><span>{{ $expired ? 'Duty window closed' : ucfirst($assignment->status) }}</span></div><h2>{{ $assignment->departure ?: 'Not recorded' }} <span aria-hidden="true">→</span> {{ $assignment->arrival ?: 'Not recorded' }}</h2><p>Due {{ \Carbon\Carbon::parse($assignment->ends_at,'UTC')->format('d M Y H:i') }} UTC @if($assignment->legacy_id) · Imported roster @endif</p>
@if(!$expired && $assignment->status==='assigned' && $assignment->departure && $assignment->departure!==(auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id) && app('router')->has('opensimdeadhead.index'))
    <a class="me-3" href="{{ route('opensimdeadhead.index',['destination'=>$assignment->departure]) }}">Review jumpseat to {{ $assignment->departure }}</a>
@endif
@if($assignment->status === 'completed' && $assignment->pirep_id)<a href="{{ route('frontend.pireps.show',[$assignment->pirep_id]) }}">Open accepted flight report</a>
@elseif($assignment->status === 'assigned' && !$expired && isset($flights[$assignment->flight_id]))<a href="{{ route('frontend.flights.show',[$assignment->flight_id]) }}">Review flight & book</a>@if(!in_array($assignment->flight_id,$eligible,true))<p>This flight does not currently meet today’s timetable or your access checks. Review its details before planning.</p>@endif
@elseif($assignment->notes)<p>{{ $assignment->notes }}</p>@else<p>Historical record retained. The flight may no longer be published.</p>@endif
</div></li>@endforeach</ol>
@endif
<p class="of-sub">Reserve each flight separately. Use jumpseat if you need to reach its departure station.</p>
@endif
@if(auth()->user()->hasRole('admin'))<a href="{{ route('opensimroster.admin.index') }}">Manage pilot assignments</a>@endif
</div>
@endsection
