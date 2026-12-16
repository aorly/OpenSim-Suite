@extends('app')
@section('title','Cargo planner')
@section('content')
<style>
.os-cargo{max-width:1080px;margin:auto;padding:16px 0;color:var(--ink,inherit)}
.os-cargo h1{font-size:clamp(28px,4vw,42px);letter-spacing:-.04em;margin:8px 0 20px}
.os-cargo .oc-grid{display:grid;grid-template-columns:minmax(230px,1fr) minmax(0,2fr);gap:18px;margin-block:18px}
.os-cargo .oc-options,.os-cargo .oc-card{border-radius:20px;padding:clamp(18px,2.4vw,30px)}
.os-cargo .oc-options{background:linear-gradient(140deg,#142c53,#183e72);color:#fff;display:flex;flex-direction:column;gap:14px}
.os-cargo .oc-options a{color:white;text-decoration:underline}
.os-cargo .oc-options select{display:block;width:100%;margin-top:5px;padding:10px;border:none;border-radius:9px;color:#142c53;background:#fff}
.os-cargo .oc-options button{background:#b4edff;color:#10294d;border:0;border-radius:10px;padding:12px;font-weight:700}
.os-cargo .oc-card{background:var(--paper,#fff);box-shadow:0 10px 32px #1237650c;margin-bottom:16px}
.os-cargo .oc-grid .oc-card{margin:0}
.os-cargo summary{cursor:pointer;font-weight:650}
.os-cargo .os-load>div:first-of-type{background:var(--sky,#eaf4fc);padding:16px;border-radius:14px;justify-content:space-between}
.os-cargo small{font-size:.875em}
@media(max-width:740px){.os-cargo .oc-grid{grid-template-columns:minmax(0,1fr)}}
</style>
<div class="container os-cargo">
<small>Flight operations / Load control</small>
<h1>Cargo planner</h1>
@if(session('message'))<p role="status">{{ session('message') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<div class="oc-grid">
<form class="oc-options" method="get" action="{{ route('loadsheet.index') }}">
@if($bids->isNotEmpty())
<label>Booking<select name="bid" onchange="this.form.submit()">
@foreach($bids as $b)<option value="{{ $b->id }}" @selected($selected==$b->id)>{{ $b->flight->dpt_airport_id }} → {{ $b->flight->arr_airport_id }} · {{ $b->aircraft?->registration ?? 'Unassigned' }}</option>@endforeach
</select></label>
@endif
@if($assigned)
<strong>{{ $current->flight->ident }} · {{ $current->aircraft->registration }}</strong>
@if(Route::has('frontend.simbrief.generate') && setting('simbrief.api_key'))
<a href="{{ route('frontend.simbrief.generate',['flight_id'=>$current->flight_id,'aircraft_id'=>$current->aircraft_id]) }}">Open SimBrief →</a>
@endif
@else
<strong>Try a sample load</strong>
<label>Operation<select name="operation"><option value="C">Passenger</option><option value="H" @selected($operation==='H')>Cargo only</option></select></label>
<label>Freight mix<select name="profile"><option value="auto">Surprise me</option>
@foreach($profiles as $key=>$name)<option value="{{ $key }}" @selected($key===$profile)>{{ $name }}</option>@endforeach
</select></label>
<button type="submit">Generate another load ↻</button>
@endif
</form>
<div class="oc-card">
<strong>{{ $assigned ? 'Booking load' : 'A320 · Sample only' }}</strong>
@include('opensimloadsheet::summary',['load'=>$sample,'expanded'=>true])
@if(!$assigned)<p>Choose an aircraft during dispatch to see its own load. Samples leave bookings unchanged.</p>@endif
<a href="{{ route('frontend.flights.index') }}">Flight schedule →</a>
@if(Route::has('opensimdispatch.index')) &nbsp; <a href="{{ route('opensimdispatch.index') }}">Free Route →</a>@endif
</div>
</div>
@include('opensimloadsheet::planner')
</div>
@endsection