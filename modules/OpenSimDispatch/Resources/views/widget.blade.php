<form class="jgd-widget" method="get" action="{{ route('opensimdispatch.index') }}" data-jgd-airports="{{ route('opensimdispatch.airports') }}">
<div><label for="jgd-widget-from">Departure ICAO</label><input id="jgd-widget-from" data-jgd-airport name="dpt_airport_id" value="{{ $currIcao ?? (auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id) }}" maxlength="4" pattern="[A-Za-z0-9]{4}" required></div>
<div><label for="jgd-widget-to">Destination ICAO</label><input id="jgd-widget-to" data-jgd-airport name="arr_airport_id" maxlength="4" pattern="[A-Za-z0-9]{4}" required></div>
<div><label for="jgd-widget-type">Operation</label><select id="jgd-widget-type" name="flight_type"><option value="C">Passenger</option><option value="H">Cargo</option><option value="P">Positioning</option><option value="K">Training</option></select></div><button type="submit">Choose aircraft <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
</form><p class="jgd-hint">Search airports by city, name or code. Aircraft access and maintenance are checked before reservation.</p>
@once
@include('opensimdispatch::style')@include('opensimdispatch::script')
@endonce
