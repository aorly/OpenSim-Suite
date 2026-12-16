@php
    $bands=[90=>'90 min',180=>'3 hours',300=>'5 hours'];
    $options=$departures['bands']??[];
    $first=array_key_first($options)??90;
@endphp
<section class="hz-panel hz-departures" aria-label="Departures today">
    <div class="hz-line">
        <h2><span class="hz-kicker">Today · {{ $current_airport }}</span>{{ $departureTitle??'Choose a departure' }}</h2>
        @if($options)
        <div class="hz-times" role="group" aria-label="Total time available">
            @foreach($bands as $mins=>$title)
                <button type="button" aria-controls="hz-band-{{ $mins }}" aria-pressed="{{ $first===$mins?'true':'false' }}">{{ $title }}</button>
            @endforeach
        </div>
        @endif
    </div>
    @if($options)
    <p class="hz-sub">UTC · Includes 30 minutes for preparation and arrival</p>
    @endif
    @foreach($bands as $mins=>$title)
        <div class="hz-band" id="hz-band-{{ $mins }}" @if($first!==$mins) hidden @endif>
            @forelse($options[$mins]??[] as $pick)
                @php
                    $leg=$pick['flight'];
                    $duration=(int)$leg->flight_time;
                @endphp
                @if(!empty($pick['suggestion']))
                    <a href="{{ route('opensimdispatch.index',['dpt_airport_id'=>$current_airport,'arr_airport_id'=>$leg->dpt_airport_id]) }}">
                        <span>Free route idea ↗</span>
                        <strong class="hz-sector">{{ $current_airport }}<i class="bi bi-airplane-fill" aria-hidden="true"></i><span class="visually-hidden"> to </span>{{ $leg->dpt_airport_id }}</strong>
                        <span>~{{ intdiv($duration,60) }}h {{ sprintf('%02d',$duration%60) }}m · Based on the return sector. Check in dispatch.</span>
                    </a>
                @else
                <a href="{{ route('frontend.flights.show',$leg->id) }}">
                    <span class="hz-line"><small>{{ $leg->ident }}</small><i class="bi bi-arrow-up-right"></i></span>
                    <strong class="hz-sector">{{ $current_airport }}<i class="bi bi-airplane-fill" aria-hidden="true"></i><span class="visually-hidden"> to </span>{{ $leg->arr_airport_id }}</strong>
                    <span>{{ intdiv($duration,60) }}h {{ sprintf('%02d',$duration%60) }}m · {{ $pick['types'] ?: 'Local aircraft' }}</span>
                </a>
                @endif
            @empty
                <p>{{ $departures===null?'Availability could not be checked.':($departures['notice']??'No matching departures with a local aircraft in this time range.') }}</p>
            @endforelse
        </div>
    @endforeach
    @if(($finder??false) && $options)
        @include('flights.route-map')
    @endif
    @unless($finder??false)
    <div class="hz-tool-grid">
        <a href="{{ route('frontend.flights.index') }}"><i class="bi bi-calendar3"></i>Full schedule</a>
        @foreach(['opensimdispatch.index'=>['Free route','airplane'],'opensimcharter.index'=>['Charters','briefcase'],'opensimroster.index'=>['Assignments','calendar-check']] as $name=>[$title,$icon])
            @if(app('router')->has($name))<a href="{{ route($name) }}"><i class="bi bi-{{ $icon }}"></i>{{ $title }}</a>@endif
        @endforeach
    </div>
    @endunless
</section>
<script>
document.querySelectorAll('.hz-times button').forEach(button=>button.onclick=()=>{
    document.querySelectorAll('.hz-times button').forEach(item=>{
        item.setAttribute('aria-pressed',String(item===button));
        document.getElementById(item.getAttribute('aria-controls')).hidden=item!==button;
    });
});
</script>
