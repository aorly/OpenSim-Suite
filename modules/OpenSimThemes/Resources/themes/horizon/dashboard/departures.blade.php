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
    <p class="hz-sub">Includes 30 minutes for preparation and arrival</p>
    @endif
    @foreach($bands as $mins=>$title)
        <div class="hz-band" id="hz-band-{{ $mins }}" @if($first!==$mins) hidden @endif>
            @forelse($options[$mins]??[] as $pick)
                @php
                    $leg=$pick['flight'];
                    $duration=(int)$leg->flight_time;
                @endphp
                @if(!($finder??false))
                    @php
                        $idea=!empty($pick['suggestion']);
                        $airport=$idea?$leg->dpt_airport:$leg->arr_airport;
                        $dest=$idea?$leg->dpt_airport_id:$leg->arr_airport_id;
                        $city=trim(explode(',',(string)$airport?->location)[0]) ?: ($airport?->name ?: $dest);
                    @endphp
                    <a class="hz-ticket" href="{{ $idea ? route('opensimdispatch.index',['dpt_airport_id'=>$current_airport,'arr_airport_id'=>$dest]) : route('frontend.flights.show',$leg->id) }}">
                        <span class="hz-ticket-sky">
                            <svg viewBox="0 0 320 90" preserveAspectRatio="none" aria-hidden="true">
                                @if($loop->index%3===0)
                                    <path fill="#fff" opacity=".14" d="M0 85V68H60V56H70V63H108V46H122V77H154V54H172V31H186V59H204V43H227V15H232V6H234V15H240V40H245V75H271V36H286V67H302V42H312V51H320V90H0Z"/>
                                    <path fill="#0b2444" opacity=".42" d="M0 90V74H91V65H105V83H174V66H182V78H220V50H233V61H261V47H278V72H296V59H320V90Z"/>
                                @elseif($loop->index%3===1)
                                    <path fill="#fff" opacity=".16" d="M0 90V65Q94 29 184 58T320 33V90Z"/>
                                    <path fill="#0b2444" opacity=".46" d="M0 77Q93 50 193 71T320 52V90H0Z"/>
                                    <path stroke="#fff" stroke-width="1.6" opacity=".65" fill="none" d="M243 48q8 -5 16 1 4 -8 16 -9M211 31q7 -3 12 1 3 -6 11 -7"/>
                                @else
                                <path fill="#fff" opacity=".14" d="M0 75 54 46 76 52 117 28 180 66 226 41 263 49 302 30 320 33V90H0Z"/>
                                <path fill="#0b2444" opacity=".38" d="M0 74 40 77 91 56 136 71 189 60 214 66 271 41 307 56 320 54V90H0Z"/>
                                @endif
                                <path fill="#0b2444" opacity=".55" d="M0 72 Q80 100 180 78 T320 67 V90H0Z"/>
                            </svg>
                            <b>{{ $idea?'Free route idea':$leg->ident }}</b>
                            <strong>{{ $city }}</strong>
                            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </span>
                        <strong class="hz-sector">{{ $current_airport }}<i class="bi bi-airplane-fill" aria-hidden="true"></i><span class="visually-hidden"> to </span>{{ $dest }}</strong>
                        <span class="hz-ticket-foot"><b>{{ $idea?'~':'' }}{{ $duration>=60?intdiv($duration,60).'h ':'' }}{{ $duration%60?($duration%60).' min':'' }}</b> {{ $idea?'Check in dispatch':($pick['types'] ?: 'Local aircraft') }}</span>
                    </a>
                @elseif(!empty($pick['suggestion']))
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
