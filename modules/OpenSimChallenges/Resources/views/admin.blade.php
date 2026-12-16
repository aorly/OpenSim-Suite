@extends('opensimcore::admin-layout')
@section('title', 'Manage challenges')
@section('os_intro')Build a multi-leg tour, host a group flight or set a flying target.@endsection
@section('os_actions')
<a href="#library">Challenge library</a>
<a class="btn-primary" href="{{ route('opensimchallenges.admin.index') }}">New challenge</a>
@endsection
@section('os_body')
<style>
.os-admin .tc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(204px,100%),1fr));gap:12px}
.os-admin .tc-grid>*{min-width:0}
.os-admin .tc-row{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.os-admin .tc-row>*{min-width:0;overflow-wrap:anywhere}
.os-admin .tc-leg,.os-admin .tc-entry{padding:16px 0;border-top:1px solid var(--line)}
.os-admin .tc-leg:first-child{margin-top:14px}
.os-admin .tc-main{display:grid;grid-template-columns:repeat(2,minmax(78px,1fr)) minmax(140px,3fr) repeat(2,minmax(82px,1fr));gap:10px;margin-top:8px}
.os-admin .tc-main input[data-airport]{text-transform:uppercase;font-weight:bold}
.os-admin .tc-note{color:var(--muted);font-size:13px}
.os-admin .tc-tools{background:var(--wash);padding:10px 14px;border-radius:12px;margin:12px 0}
.os-admin .tc-gap{color:#92400e;font-size:13px}
.os-admin .tc-row input[type=file]{max-width:100%}
.os-admin .tc-row form{margin:0}
.os-admin .tc-entry strong{font-size:16px}
@media(max-width:980px){.os-admin .tc-main{grid-template-columns:repeat(2,minmax(0,1fr))}.tc-main label:nth-child(3){grid-column:1/-1}}
</style>
@php
$home=route('opensimchallenges.admin.index');
$formats=['tour'=>'Tour','group_flight'=>'Group flight','target_hours'=>'Hours','target_flights'=>'Flights'];
@endphp
@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if($locked)
<form class="os-panel" action="{{ route('opensimchallenges.admin.artwork') }}" method="post" enctype="multipart/form-data">@csrf
<h2>{{ $item->title }} · Artwork</h2>
@include('opensimchallenges::images')
<button name="event" value="{{ $item->id }}" class="btn btn-primary">Save artwork</button>
</form>
<div class="os-panel">This edition is locked to preserve progress. <a href="{{ $home }}?copy={{ $item->id }}">Copy to a new challenge</a></div>
@else
<form method="post" id="tc-editor" enctype="multipart/form-data" action="{{ route('opensimchallenges.admin.save') }}">@csrf
@if($editing)<input type="hidden" name="event" value="{{ $item->id }}">@endif
<section class="os-panel">
<h2>{{ $editing?'Edit challenge':($item?'New edition':'New challenge') }}</h2>
<div class="tc-grid">
<label>Title<input name="title" value="{{ old('title',$item->title??'') }}" maxlength="150" placeholder="Atlantic island tour" required></label>
<label>Format<select name="type">
@foreach($formats as $key=>$label)
<option value="{{ $key }}" @selected(old('type',$item->type??'tour')===$key)>{{ $label }}</option>
@endforeach
</select></label>
<label id="tc-target">Target<input type="number" min="1" max="10000" name="target_value" value="{{ old('target_value',$item->target_value??'') }}"></label>
@foreach(['start_date'=>'Starts','end_date'=>'Ends'] as $key=>$label)
<label>{{ $label }} (UTC)<input type="datetime-local" name="{{ $key }}" required value="{{ old($key,$editing?str_replace(' ','T',substr($item->$key,0,16)):'') }}"></label>
@endforeach
</div>
<label style="width:100%">Pilot briefing<textarea rows="2" name="description" maxlength="4000" placeholder="What should pilots know before joining?">{{ old('description',$item->description??'') }}</textarea></label>
<details><summary>Images, branding &amp; completion award</summary>
<div class="tc-grid">
<label>Route code<input name="route_code" maxlength="10" value="{{ old('route_code',$item->route_code??'EVNT') }}"></label>
<label>Completion award<select name="award_id"><option value="">No award</option>
@foreach($awards as $id=>$name)<option value="{{ $id }}" @selected(old('award_id',$item->award_id??null)==$id)>{{ $name }}</option>@endforeach
</select></label>
</div>@include('opensimchallenges::images')</details>
</section>
<section class="os-panel" id="tc-route">
<div class="tc-row"><h2>Itinerary</h2><strong id="tc-summary"></strong></div>
<p class="tc-note">Pilots fly legs in order. Only the two airports are required for each leg.</p>
<input type="hidden" name="legs" value="{{ old('legs',json_encode($rows)) }}">
<div class="tc-tools">
<details><summary>Build from airport codes</summary>
<div class="tc-row"><input style="flex:1 1 200px" id="tc-chain" aria-label="Airport sequence" placeholder="KJFK EGLL KJFK"><button type="button" class="btn" id="tc-build">Add sequence</button></div></details>
<details><summary>Import legs from CSV</summary>
<p>Use UTF-8, comma separators and flight order. Up to 100 legs and 1 MB. <a href="{{ route('opensimchallenges.admin.export') }}">Download CSV template</a></p>
<div class="tc-row"><input aria-label="Tour CSV" type="file" id="tc-file" accept=".csv,text/csv">
<button type="button" class="btn" id="tc-preview" data-url="{{ route('opensimchallenges.admin.preview') }}">Preview CSV</button></div>
<div id="tc-review" hidden><p id="tc-list" style="overflow-wrap:anywhere"></p>
<div class="tc-row"><button type="button" class="btn" id="tc-append">Append legs</button><button type="button" class="btn" id="tc-replace">Replace itinerary</button></div></div>
</details>
</div>
<p id="tc-message" role="status"></p>
<div id="tc-legs"></div>
<button type="button" class="btn" id="tc-add">+ Add leg</button>
<template id="tc-template">
<article class="tc-leg">
<div class="tc-row"><strong></strong><span class="tc-gap"></span>
<div class="tc-row">
<button type="button" class="btn btn-sm" data-act="up">↑ Up</button>
<button type="button" class="btn btn-sm" data-act="down">↓ Down</button>
<button type="button" class="btn btn-sm" data-act="reverse">Return leg</button>
<button type="button" class="btn btn-sm btn-danger" data-act="remove">Remove</button>
</div></div>
<div class="tc-main">
<label>From<input data-key="dpt_airport_id" data-airport maxlength="4" required pattern="[a-zA-Z0-9]{3,4}" placeholder="ICAO"></label>
<label>To<input data-key="arr_airport_id" data-airport maxlength="4" required pattern="[a-zA-Z0-9]{3,4}" placeholder="ICAO"></label>
<label>Leg title<input data-key="title" maxlength="120" placeholder="Optional"></label>
<label>NM<input data-key="distance" type="number" min="1" max="30000"></label>
<label>Minutes<input data-key="flight_time" type="number" min="1" max="30000"></label>
</div>
<details><summary>ATC route &amp; pilot notes</summary>
<div class="tc-grid"><label>Suggested route<textarea data-key="route" maxlength="2000"></textarea></label>
<label>Pilot notes<textarea data-key="notes" maxlength="2000"></textarea></label></div></details>
</article>
</template>
</section>
<div class="os-panel tc-row">
<span class="tc-note">Drafts stay hidden. Registration locks the itinerary.</span>
<div class="tc-row">
@if(!$editing || $item->status==='draft')<button class="btn" name="status" value="draft">Save draft</button>@endif
<button class="btn btn-primary" name="status" value="active">{{ $editing && $item->status==='active'?'Update challenge':'Publish challenge' }}</button>
</div></div>
</form>
@include('opensimchallenges::editor')
@endif
<section class="os-panel" id="library">
<h2>Challenge library</h2>
@forelse($events as $event)
<div class="tc-row tc-entry">
<div><strong>{{ $event->title }}</strong> · {{ ucfirst($event->status) }}
<div class="tc-note">{{ $formats[$event->type]??$event->type }} · {{ $event->target_value }} {{ \Illuminate\Support\Str::plural(match($event->type){'target_hours'=>'hour','target_flights'=>'flight',default=>'leg'},$event->target_value) }} · {{ $totals->get($event->id,0) }} registered · Ends {{ $event->end_date }} UTC</div></div>
<div class="tc-row">
@if(!$totals->get($event->id) && in_array($event->status,['draft','active']))<a class="btn" href="{{ $home }}?edit={{ $event->id }}">Edit</a>@else<a class="btn" href="{{ $home }}?edit={{ $event->id }}">Artwork</a>@endif
<a class="btn" href="{{ $home }}?copy={{ $event->id }}">Copy</a>
@if(in_array($event->type,['tour','group_flight']))<a class="btn" href="{{ route('opensimchallenges.admin.export',$event->id) }}">Export legs CSV</a>@endif
@if(in_array($event->status,['draft','active']))
<form method="post" action="{{ route('opensimchallenges.admin.archive') }}" onsubmit="return confirm('Archive this challenge and stop registrations?')">@csrf
<button class="btn btn-danger" name="event" value="{{ $event->id }}">Archive</button></form>
@endif
</div></div>
@empty
<p>Your saved drafts and published challenges will appear here.</p>
@endforelse
{{ $events->fragment('library')->links() }}
</section>
@endsection
