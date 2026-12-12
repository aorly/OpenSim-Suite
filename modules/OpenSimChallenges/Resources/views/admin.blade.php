@extends('opensimcore::admin-layout')
@section('title', 'Manage challenges')
@section('os_intro')Publish tours and events, then track registrations.@endsection
@section('os_body')
<div class="container-fluid">

@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@if(isset($errors) && $errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="os-grid"><div class="os-panel"><h2>New challenge</h2>
<form method="post" action="{{ route('opensimchallenges.admin.save') }}">@csrf
<label class="d-block">Title<input class="form-control" name="title" value="{{ old('title') }}" maxlength="150" required></label>
<label class="d-block">Description<textarea class="form-control" name="description">{{ old('description') }}</textarea></label>
<label class="d-block">Format<select class="form-control" name="type">
@foreach(['tour'=>'Tour','group_flight'=>'Group flight','target_hours'=>'Hours','target_flights'=>'Flights'] as $key=>$label)
<option value="{{ $key }}" @selected(old('type')===$key)>{{ $label }}</option>
@endforeach
</select></label>
<label class="d-block">Tour or group airports in order<input class="form-control" name="route" placeholder="EGLL LFPG LPPT" value="{{ old('route') }}"></label>
<label class="d-block">Hours or flights target<input class="form-control" type="number" min="1" name="target_value" value="{{ old('target_value') }}"></label>
<label class="d-block">Optional award ID<input class="form-control" type="number" min="1" name="award_id" value="{{ old('award_id') }}"></label>
@foreach(['start_date'=>'Starts','end_date'=>'Ends'] as $key=>$label)
<label class="d-block">{{ $label }} (UTC)<input type="datetime-local" class="form-control" name="{{ $key }}" required value="{{ old($key) }}"></label>
@endforeach
<button class="btn btn-primary">Publish challenge</button>
</form></div><div class="os-panel"><h2>Published challenges</h2>
@forelse($events as $event)
<h4>{{ $event->title }}</h4>
<p>{{ $totals->get($event->id,0) }} registered · {{ $event->status }} · Ends {{ $event->end_date }} UTC</p>
@if($event->status==='active')
<form method="post" action="{{ route('opensimchallenges.admin.archive') }}">@csrf
<button class="btn btn-secondary" name="event" value="{{ $event->id }}">Archive</button></form>
@endif
@empty
<p>No challenges yet.</p>
@endforelse
{{ $events->links() }}
</div></div>

</div>
@endsection
