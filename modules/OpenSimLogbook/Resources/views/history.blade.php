<h1>Logbook · {{ $targetUser->name_private }}</h1>
<p>{{ $career['total_flights'] }} accepted flights · {{ $career['hours_formatted'] }} flown</p>
@if(\Illuminate\Support\Facades\Route::has('pilotpassport.index') && $isOwnLogbook)<a href="{{ route('pilotpassport.index') }}">Open your passport</a>@endif
<form class="row my-3" method="GET">
@if(!$isOwnLogbook)<input type="hidden" name="user_id" value="{{ $targetUser->id }}">@endif
<div class="col-md-6 mb-2">
    <label for="flight-history">Flight history</label>
    <select id="flight-history" name="history" class="form-control">
        <option value="accepted">Accepted flights</option>
        <option value="submissions" @selected($recent)>All submitted reports</option>
    </select>
</div>
@if($providers)
<div class="col-md-6 mb-2">
    <label for="flight-recording">Detailed recording</label>
    <select id="flight-recording" name="telemetry" class="form-control">
        <option value="">All recordings</option>
        <option value="detailed" @selected(request('telemetry')==='detailed')>Available</option>
        <option value="missing" @selected(request('telemetry')==='missing')>Missing</option>
    </select>
</div>
@endif
<div class="col-md-5"><label for="flight-search">Airport or flight number</label><input id="flight-search" name="search" class="form-control" value="{{ request('search') }}"></div>
<div class="col-md-4"><label for="flight-type">Aircraft</label><select id="flight-type" name="aircraft" class="form-control"><option value="">All types</option>@foreach($flownAircraftTypes as $type)<option @selected(request('aircraft')===$type)>{{ $type }}</option>@endforeach</select></div>
<div class="col-md-3 align-self-end"><button class="btn btn-primary">Filter flights</button></div></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Flight</th><th>Departure</th><th>Arrival</th><th>Flight time</th>@if($recent)<th>Review</th>@endif @if($flightPoints !== null)<th>Points</th>@endif</tr></thead><tbody>
@forelse($flights as $flight)<tr><td><a href="{{ route('frontend.pireps.show',$flight->id) }}">{{ $flight->flight_number }}</a></td><td>{{ $flight->dpt_airport_id }}</td><td>{{ $flight->arr_airport_id }}</td><td>{{ $flight->flight_time === null ? 'Not recorded' : sprintf('%dh %02dm',intdiv($flight->flight_time,60),$flight->flight_time%60) }}</td>@if($recent)<td>{{ $rows[$loop->index]['reviewStatus'] }}</td>@endif @if($flightPoints !== null)<td>{{ $flightPoints[$flight->id] ?? '—' }}</td>@endif</tr>@empty<tr><td colspan="{{ 4 + (int)$recent + (int)($flightPoints !== null) }}">No flights match these filters.</td></tr>@endforelse
</tbody></table></div>{{ $flights->links() }}
<details><summary>Aircraft and monthly activity</summary><ul>@foreach($aircraftStats['list'] as $type)<li>{{ $type['code'] }} · {{ $type['flights_count'] }} flights · {{ $type['hours_formatted'] }}</li>@endforeach</ul>
<table class="table"><tr><th>Month</th><th>Flights</th><th>Hours</th></tr>@foreach($monthlyStats['labels'] as $i=>$label)<tr><td>{{ $label }}</td><td>{{ $monthlyStats['flights'][$i] }}</td><td>{{ $monthlyStats['hours'][$i] }}</td></tr>@endforeach</table></details>
