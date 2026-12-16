@extends('opensimoperations::maintenance.layout')
@section('title', 'Report an aircraft issue')
@section('hangar')
<header class="jm-heading"><div><a href="{{ route('opensimoperations.defects') }}">My reports</a><h1>What did you notice?</h1><p>Describe an issue observed during your simulator flight. Maintenance staff will review it against the aircraft and flight report.</p></div></header>
@if($flights->count())
<form class="jm-panel jd-report-form" action="{{ route('opensimoperations.defects.store') }}" method="POST">@csrf<input type="hidden" name="request_key" value="{{ $requestKey }}">
<label class="jm-label" for="defect-flight">Flight report</label><select id="defect-flight" name="pirep_id" required><option value="">Choose your submitted flight</option>
@foreach($flights as $flight)
<option value="{{ $flight->id }}" @if(old('pirep_id',$selected) === $flight->id) selected @endif>{{ $flight->ident }} · {{ optional($flight->aircraft)->registration ?: 'Aircraft unavailable' }} · {{ $flight->dpt_airport_id }} → {{ $flight->arr_airport_id }} · {{ $flight->submitted_at->utc()->format('d M Y') }}</option>
@endforeach
</select><p class="jm-note">Your latest 50 submitted flights awaiting approval or accepted are listed. The aircraft is taken from the selected flight.</p>
<label class="jm-label" for="defect-title">Issue summary</label><input id="defect-title" name="title" type="text" minlength="5" maxlength="120" required value="{{ old('title') }}">
<div class="jd-form-columns"><div><label class="jm-label" for="defect-component">Aircraft area</label><select id="defect-component" name="component" required><option value="">Choose an aircraft area</option>
@foreach(['airframe'=>'Airframe','engines'=>'Engines','gear'=>'Landing gear & brakes','avionics'=>'Avionics','cabin'=>'Cabin','other'=>'Other'] as $key=>$label)
<option value="{{ $key }}" @if(old('component') === $key) selected @endif>{{ $label }}</option>
@endforeach
</select></div><div><label class="jm-label" for="defect-phase">Flight phase</label><select id="defect-phase" name="phase" required><option value="">Choose the flight phase</option>
@foreach(['taxi','takeoff','cruise','landing','parking'] as $phase)
<option value="{{ $phase }}" @if(old('phase') === $phase) selected @endif>{{ ucfirst($phase) }}</option>
@endforeach
</select></div><div><label class="jm-label" for="defect-priority">Your requested priority</label><select id="defect-priority" name="priority" required>
@foreach(['low','normal','high'] as $priority)
<option value="{{ $priority }}" @if(old('priority','normal') === $priority) selected @endif>{{ ucfirst($priority) }}</option>
@endforeach
</select></div></div><label class="jm-label" for="defect-description">What happened?</label><textarea id="defect-description" name="description" rows="7" minlength="20" maxlength="3000" required aria-describedby="defect-description-help">{{ old('description') }}</textarea><p id="defect-description-help" class="jm-note">Include what you observed, when it happened, any indications and actions taken. Reporting alone does not change aircraft availability.</p><button class="jm-primary" type="submit">Submit for maintenance review</button></form>
@else
<section class="jm-empty"><h2>No eligible flight reports.</h2><p>A submitted flight awaiting approval or accepted, with an assigned aircraft, is required before reporting an issue.</p><a href="{{ route('frontend.pireps.index') }}">Open flight reports</a></section>
@endif
@endsection
