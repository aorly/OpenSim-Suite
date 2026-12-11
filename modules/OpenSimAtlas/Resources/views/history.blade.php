<h1>{{ $pilot->name_private }} · Pilot passport</h1>
<p>{{ $airports_visited_count }} airports · {{ $visited_countries_count }} countries and territories · {{ $flight_time }} · Distance: {{ $total_distance }}</p>
@if(!$is_viewing_other && \Illuminate\Support\Facades\Route::has('pilotlogbook.index'))<a href="{{ route('pilotlogbook.index') }}">Open your logbook</a>@endif
<h2 class="h4 mt-4">Passport stamps</h2><div class="row">@forelse($visited_countries as $country)<div class="col-md-4 mb-2"><div class="card card-body"><strong>{{ $country['name'] }}</strong><span>First visit: {{ $country['first_visited'] }}</span></div></div>@empty<p class="col">Your first accepted flight will add a stamp when an airport country is recorded.</p>@endforelse</div>
<h2 class="h4 mt-4">Countries to visit</h2><ul>@forelse($recommended_destinations as $dest)<li>{{ $dest['name'] }}</li>@empty<li>No new countries on today's published schedule.</li>@endforelse</ul>
<details><summary>Visited airports</summary><ul>@foreach($airports_geo_list as $airport)<li>{{ $airport['icao'] }} · {{ $airport['name'] }}</li>@endforeach</ul></details>
<details><summary>Less frequently visited destinations</summary><ul>@foreach($rare_destinations as $dest)<li><a href="{{ $dest['search_url'] }}">{{ $dest['icao'] }} · {{ $dest['name'] }}</a></li>@endforeach</ul></details>
