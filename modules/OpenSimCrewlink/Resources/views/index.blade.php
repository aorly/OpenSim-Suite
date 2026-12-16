@extends('app')
@section('title','Shared cockpit')
@section('content')
@include('opensimcore::flight-board')
<div class="os-flight">
<header class="of-head"><div><div class="of-tag">Crew board</div><h1>Shared cockpit</h1></div>
<a href="{{ route('frontend.flights.bids') }}">My bids ↗</a></header>
@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@foreach($errors->all() as $error)<p role="alert" class="alert alert-danger">{{ $error }}</p>@endforeach
<section class="of-card" id="host" style="scroll-margin-top:94px">
@if($selected)
@php
    $flight=$selected->flight;
    $listed=$userListings['hosted']->first(fn($l)=>$l->bid_id==$selected->id && in_array($l->status,['open','paired']) && $l->departure_time>now('UTC'));
    $time=preg_match('/^([01]\d|2[0-3]):[0-5]\d/',(string)$flight->dpt_time)?now('UTC')->setTimeFromTimeString(substr($flight->dpt_time,0,5)):now('UTC')->addMinutes(30);
    if($time->isPast())$time->addDay();
@endphp
<div class="of-line">
<div><span class="of-tag">{{ $flight->ident }} · My reservation</span>
<div class="of-route">{{ $flight->dpt_airport_id }} <span>→</span> {{ $flight->arr_airport_id }}</div>
@if($selected->aircraft)<strong>{{ $selected->aircraft->registration }} · {{ $selected->aircraft->icao }}</strong>@endif
</div>
@if($bids->count()>1)
<form method="get" class="of-line"><label>Booking<select class="form-control" name="bid">
@foreach($bids as $bid)<option value="{{ $bid->id }}" @selected($bid->id===$selected->id)>{{ $bid->flight->ident }} · {{ $bid->flight->dpt_airport_id }} → {{ $bid->flight->arr_airport_id }}</option>@endforeach
</select></label><button class="btn btn-primary">Select</button></form>
@endif
</div>
@if($listed)<a class="btn btn-primary mt-2" href="#listing-{{ $listed->id }}">Manage listing</a>
@else
<form class="of-item" method="post" action="{{ route('sharedcockpit.store') }}">@csrf
<input type="hidden" name="bid_id" value="{{ $selected->id }}">
<div class="of-fields">
<label>Departure (UTC)<input class="form-control" type="datetime-local" name="departure_time" required value="{{ old('departure_time',$time->format('Y-m-d\TH:i')) }}"></label>
@if(!$selected->aircraft?->icao)<label>Planned aircraft type<input class="form-control" name="aircraft_type" maxlength="100" placeholder="A320" value="{{ old('aircraft_type') }}" required></label>@endif
@foreach(['simulator'=>['simulators','Simulator'],'connection_tool'=>['connection_tools','Connection'],'required_role'=>['roles','Seat offered']] as $field=>[$key,$caption])
<label>{{ $caption }}<select class="form-control" name="{{ $field }}">
@foreach(config('sharedcockpit.'.$key,[]) as $value=>$label)<option value="{{ $value }}" @selected(old($field)===$value)>{{ $label }}</option>@endforeach
</select></label>
@endforeach
<label>Contact for paired crew<input class="form-control" name="discord_tag" value="{{ old('discord_tag',$user->discord_id??'') }}" maxlength="100" required></label>
</div>
<details class="mt-2" @if(old('notes')) open @endif><summary>Session notes</summary>
<label>Aircraft add-on, voice channel or briefing instructions<textarea class="form-control" name="notes" maxlength="2000">{{ old('notes') }}</textarea></label></details>
<button class="btn btn-primary mt-2">List this flight</button>
</form>
@endif
@else
<div class="of-line"><div><div class="of-tag">Host a session</div><h2>Start with a booked flight</h2>
<p class="of-sub">Your bid supplies the flight number, route and reserved aircraft.</p></div>
<a href="{{ route('frontend.flights.index') }}" class="btn btn-primary">Find a flight →</a></div>
@endif
</section>
<section class="of-card">
<div class="of-line"><h2>Available seats · {{ $listings->total() }}</h2>
<form method="GET" class="of-line"><input class="form-control" style="width:auto;max-width:100%" aria-label="Search pairings" placeholder="Flight, airport or aircraft" name="search" value="{{ $filters['search'] }}"><button class="btn btn-primary">Search</button></form></div>
@forelse($listings as $listing)
<div class="of-item"><div class="of-line"><strong>{{ $listing->flight_number }} · {{ $listing->dpt_airport_id }} → {{ $listing->arr_airport_id }}</strong>
<span class="of-pill">{{ $listing->required_role }}</span></div>
<p>{{ $listing->departure_time }} UTC · {{ $listing->aircraft_type }} · {{ $listing->simulator }} · {{ $listing->connection_tool }}</p>
<p class="of-sub">{{ $listing->user?->name_private }} · {{ $listing->notes }}</p>
@if((int)$listing->user_id===(int)$user->id)<a href="#listing-{{ $listing->id }}">Your listing ↓</a>
@elseif($listing->status==='open' && !$listing->requests->contains('user_id',$user->id))
<details><summary>Request this seat</summary><form method="post" class="of-fields" action="{{ route('sharedcockpit.join',$listing->id) }}">@csrf
<label>Contact for the host<input class="form-control" name="discord_tag" maxlength="100" required></label><button class="btn btn-primary">Send request</button></form></details>
@elseif($listing->requests->contains('user_id',$user->id))Request sent
@endif</div>
@empty<p class="of-sub mt-3">No upcoming sessions match this view.</p>@endforelse
{{ $listings->withQueryString()->links() }}
</section>
<div class="of-grid">
@if($userListings['hosted']->isNotEmpty())
<section class="of-card"><h2>Your listings</h2>
@foreach($userListings['hosted'] as $listing)
@php
$inactive=$listing->bid_id && !$listing->bid?->flight ? 'Booking removed' : ($listing->departure_time<=now('UTC')?'Departure passed':null);
@endphp
<div class="of-item" id="listing-{{ $listing->id }}" style="scroll-margin-top:92px">
<strong>{{ $listing->flight_number }} · {{ $listing->departure_time }} UTC</strong>
<p>{{ $listing->dpt_airport_id }} → {{ $listing->arr_airport_id }} · {{ $listing->status==='open' ? ($inactive??'Open') : ucfirst($listing->status) }}</p>
@foreach($listing->requests as $application)
<p>{{ $application->user?->name_private }} · {{ $application->status }} · {{ $application->discord_tag }}</p>
@if($application->status==='pending' && $listing->status==='open' && !$inactive)
<form method="POST" action="{{ route('sharedcockpit.accept',[$listing->id,$application->id]) }}">@csrf<button class="btn btn-primary mb-2">Accept request</button></form>
@endif
@endforeach
@if(in_array($listing->status,['open','paired']))
<form method="POST" action="{{ route('sharedcockpit.cancel',$listing->id) }}">@csrf<button class="btn btn-outline-danger">Cancel listing</button></form>
@endif</div>
@endforeach
</section>
@endif
@if($userListings['applied']->isNotEmpty() || $userListings['joined']->isNotEmpty())
<section class="of-card"><h2>My crew requests</h2>
@foreach($userListings['applied'] as $requestRow)<p>{{ $requestRow->listing?->flight_number }} · {{ $requestRow->status }}</p>@endforeach
@foreach($userListings['joined'] as $pair)@if($pair->status==='paired')<p>{{ $pair->flight_number }} · Contact {{ $pair->discord_tag }}</p>@endif @endforeach
</section>
@endif
</div></div>
@endsection
