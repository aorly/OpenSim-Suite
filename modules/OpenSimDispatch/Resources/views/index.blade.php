@extends('opensimdispatch::layout')
@section('title','Free Route Dispatch')
@section('dispatch')
@if(!$ready)<section class="jgd-panel"><h2>Dispatch is being prepared.</h2><p>The airline needs to install the dispatch database.</p>@if(auth()->user()->hasRole('admin'))<a href="{{ route('opensimdispatch.admin.index') }}">Set up Free Route Dispatch</a>@endif</section>
@elseif(!$policy['enabled'])<section class="jgd-panel"><h2>Dispatch is currently closed.</h2><p>The airline has temporarily disabled new free-route flights. Your existing bookings remain available.</p></section>
@else
<nav class="of-line" style="margin-bottom:16px;justify-content:flex-start">
@if(\Illuminate\Support\Facades\Route::has('opensimdeadhead.index') && $origin && $origin !== (auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id))
<a class="btn btn-outline-primary" href="{{ route('opensimdeadhead.index',['destination'=>$origin]) }}">Jumpseat to {{ $origin }}</a>
@endif
@if(\Illuminate\Support\Facades\Route::has('opensimreposition.index'))
<a class="btn btn-outline-primary" href="{{ route('opensimreposition.index') }}">Transfer aircraft to my station</a>
@endif
@if($booking && \Illuminate\Support\Facades\Route::has('loadsheet.index'))
<a class="btn btn-primary" href="{{ route('loadsheet.index',['bid'=>$booking->id]) }}">Plan booked load</a>
@endif
@if($booking && \Illuminate\Support\Facades\Route::has('standplan.index'))
<a class="btn btn-outline-primary" href="{{ route('standplan.index') }}">Gate assignments</a>
@endif
</nav>
@if($booking)<aside class="jgd-notice"><strong>You have a reservation</strong><span>{{ optional($booking->flight)->ident }} · {{ optional($booking->flight)->dpt_airport_id }} → {{ optional($booking->flight)->arr_airport_id }}</span><a href="{{ route('frontend.flights.bids') }}">Manage booking</a><p>Dispatch never replaces an existing booking. Your airline’s reservation limits still apply.</p></aside>@endif
<form method="post" action="{{ route('opensimdispatch.store') }}" class="jgd-workbench" data-jgd-airports="{{ route('opensimdispatch.airports') }}" data-jgd-preview="{{ route('opensimdispatch.preview') }}" data-jgd-choices="{{ route('opensimdispatch.aircraft') }}">
@csrf<input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
<div><section class="jgd-panel"><p class="jgd-eyebrow">01 / ROUTE</p><h2>Where are we flying?</h2><div class="jgd-grid">
<div><label for="jgd-from">Departure ICAO</label><input data-jgd-airport id="jgd-from" name="dpt_airport_id" value="{{ $origin }}" maxlength="4" pattern="[A-Za-z0-9]{4}" required><small>Current station: {{ auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id ?: 'not assigned' }}</small></div>
<div><label for="jgd-to">Destination ICAO</label><input data-jgd-airport id="jgd-to" name="arr_airport_id" value="{{ old('arr_airport_id', request('arr_airport_id')) }}" maxlength="4" pattern="[A-Za-z0-9]{4}" required><small>Search the worldwide directory by ICAO.</small></div>
</div><div class="jgd-route-summary" aria-live="polite"><strong data-jgd-distance>Choose two airports</strong><span data-jgd-route-caption>Great-circle distance from airport coordinates. SimBrief calculates the flown route and flight time.</span></div>
<div class="jgd-grid"><div><label for="jgd-type">Operation</label><select id="jgd-type" name="flight_type">@foreach(['C'=>'Passenger','H'=>'Cargo','P'=>'Positioning','K'=>'Training'] as $code=>$label)<option value="{{ $code }}" @selected(old('flight_type',request('flight_type','C'))===$code)>{{ $label }}</option>@endforeach</select></div><div><label for="jgd-alt">Alternate ICAO <span>optional</span></label><input data-jgd-airport id="jgd-alt" name="alt_airport_id" value="{{ old('alt_airport_id') }}" maxlength="4" pattern="[A-Za-z0-9]{4}"></div></div></section>
<section class="jgd-panel"><p class="jgd-eyebrow">02 / AIRCRAFT</p><h2>Select aircraft</h2><p>Your rank, type ratings, station rules and aircraft availability apply.</p><label for="jgd-aircraft">Aircraft</label><select id="jgd-aircraft" name="aircraft_id" required><option value="">Choose an aircraft</option>@foreach($choices as $a)<option value="{{ $a['id'] }}" @disabled(!$a['available']) @selected((string)old('aircraft_id', request('aircraft_id'))===(string)$a['id'])>{{ $a['registration'] }} · {{ $a['icao'] }} · {{ $a['station'] }}{{ $a['reason'] ? ' — '.$a['reason'] : '' }}</option>@endforeach</select><p class="jgd-hint" data-jgd-availability aria-live="polite">{{ $choices->where('available',true)->count() }} aircraft available for this departure. Availability is checked again when reserving.</p></section>
@includeIf('opensimloadsheet::dispatch')
<section class="jgd-panel"><details><summary>Routing & planning notes <span>optional</span></summary><div class="jgd-details"><label for="jgd-route">Planned ATC route</label><textarea id="jgd-route" name="route" maxlength="1000" rows="3">{{ old('route') }}</textarea><label for="jgd-duration">Planning estimate in minutes</label><input id="jgd-duration" name="planning_minutes" type="number" min="1" max="1440" value="{{ old('planning_minutes', request('planning_minutes')) }}" aria-describedby="jgd-duration-help"><small id="jgd-duration-help">Leave empty to let SimBrief determine the duration. This is an estimate, not recorded flight time.</small><label for="jgd-notes">Dispatch notes</label><textarea id="jgd-notes" name="notes" maxlength="500" rows="2">{{ old('notes') }}</textarea></div></details></section></div>
<aside class="jgd-panel jgd-review"><p class="jgd-eyebrow">03 / PREPARE</p><h2>Reservation summary</h2><dl><div><dt>Flight number</dt><dd>Next unused number</dd></div><div><dt>ATC callsign</dt><dd>Numbers + letters</dd></div><div><dt>Cruise altitude</dt><dd>Automatic · SimBrief</dd></div><div><dt>Payload & fuel</dt><dd>Next: dispatch planning</dd></div></dl><p>This creates a private flight and reserves your selected aircraft. If SimBrief is configured, its preparation form opens next. Otherwise you’ll see your bookings.</p><button class="jgd-primary" type="submit">Reserve & prepare <i class="fas fa-arrow-right" aria-hidden="true"></i></button><small>Review payload, fuel and performance before departure.</small></aside>
</form>
@endif
@if($history->isNotEmpty()||$legacy->isNotEmpty())<section class="jgd-panel"><h2>Your recent free routes</h2><div class="jgd-history">@foreach($history as $row)<a href="{{ route('frontend.flights.show',$row->flight_id) }}"><strong>{{ $row->origin }} → {{ $row->destination }}</strong><span>{{ number_format($row->distance_nm) }} nmi · {{ \Carbon\Carbon::parse($row->created_at)->format('d M Y') }}</span><span>Flight details →</span></a>@endforeach
@foreach($legacy as $row)<a href="{{ route('frontend.flights.bids') }}"><strong>{{ $row->dpt_airport_id }} → {{ $row->arr_airport_id }}</strong><span>Earlier dispatch · {{ \Carbon\Carbon::parse($row->created_at)->format('d M Y') }}</span><span>My bookings →</span></a>@endforeach</div></section>@endif
@endsection
