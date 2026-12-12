<section class="card card-body border-0 mb-3">
    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
        <h1>{{ $pilot->name_private }} · Pilot passport</h1>
        @if(!$is_viewing_other && app('router')->has('pilotlogbook.index'))
            <a href="{{ route('pilotlogbook.index') }}">Open your logbook →</a>
        @endif
    </div>
    <dl class="row g-2">
        @foreach(['Airports'=>$airports_visited_count,'Countries and territories'=>$visited_countries_count,'Flight time'=>$flight_time,'Distance'=>$total_distance] as $label=>$value)
            <div class="col-6 col-lg-3"><dt>{{ $label }}</dt><dd class="fs-4">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <label for="os-coverage">{{ $visited_countries_count }} of {{ $total_countries_count }} countries and territories</label>
    <progress id="os-coverage" class="w-100" max="{{ max(1,$total_countries_count) }}" value="{{ $visited_countries_count }}"></progress>
</section>
@php($byCountry=collect($airports_geo_list)->groupBy('country'))
<section class="card card-body border-0 mb-3">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3">
        <h2 class="h4">Passport stamps</h2>
        @if($airports_visited_count)
            <input id="os-stamp-search" type="search" class="form-control" style="max-width:22rem" aria-label="Find a stamp" placeholder="Country, airport or ICAO">
        @endif
    </div>
    <div class="row g-3" id="os-stamps">
        @forelse($visited_countries as $country)
            <div class="col-sm-6 col-xl-4">
                <details class="p-3 bg-body-tertiary rounded-3">
                    <summary><strong>{{ $country['name'] }}</strong> · {{ $country['code'] }}
                        <small class="d-block mt-2">First visit · {{ $country['first_visited'] }}</small>
                    </summary>
                    @foreach($byCountry->get($country['code'],[]) as $airport)
                        <a class="d-block mt-2" href="{{ route('frontend.airports.show',[$airport['icao']]) }}">{{ $airport['icao'] }} · {{ $airport['name'] }}</a>
                    @endforeach
                </details>
            </div>
        @empty
            <p>Your first accepted flight will add a stamp when an airport country is recorded.</p>
        @endforelse
        @foreach($byCountry->except(array_column($visited_countries,'code'))->flatten(1) as $airport)
            <div class="col-sm-6 col-xl-4"><a href="{{ route('frontend.airports.show',[$airport['icao']]) }}">{{ $airport['icao'] }} · {{ $airport['name'] }}</a></div>
        @endforeach
    </div>
    <output id="os-stamp-result"></output>
</section>
<section class="card card-body border-0">
    <h2 class="h4">Countries to visit</h2>
    <ul>@forelse($recommended_destinations as $dest)<li>{{ $dest['name'] }}</li>@empty<li>No new countries on today's published schedule.</li>@endforelse</ul>
    <details><summary>Less frequently visited destinations</summary>
        @foreach($rare_destinations as $dest)
            <a class="d-block mt-2" href="{{ route('frontend.flights.search',['arr_icao'=>$dest['icao']]) }}">{{ $dest['icao'] }} · {{ $dest['name'] }}</a>
        @endforeach
    </details>
</section>
<script>
document.getElementById('os-stamp-search')?.addEventListener('input',function(){
    const query=this.value.toLowerCase().trim();
    let matches=0;
    for(const entry of document.querySelectorAll('#os-stamps > div')){
        entry.hidden=!entry.textContent.toLowerCase().includes(query);
        if(!entry.hidden)matches++;
        const stamp=entry.querySelector('details');
        if(stamp)stamp.open=!!query&&!entry.hidden;
    }
    document.getElementById('os-stamp-result').textContent=query?matches+' matches':'';
});
</script>
