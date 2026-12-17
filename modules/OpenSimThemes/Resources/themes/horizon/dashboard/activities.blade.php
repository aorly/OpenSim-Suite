@php
    $sections=[
        'pilot.assignments'=>['Assignments','opensimroster.index','calendar3'],
        'charter.missions'=>['Charters','opensimcharter.index','briefcase'],
        'pilot.challenges'=>['Events and tours','opensimchallenges.index','flag'],
        'crew.pairing'=>['Shared cockpit','sharedcockpit.index','people'],
    ];
@endphp
@foreach($sections as $source=>[$heading,$routeName,$icon])
    @continue(isset($onlySource) && $onlySource!==$source)
    @continue((!isset($activity[$source]) || ($activity[$source]->isEmpty() && empty($showEmpty) && $source!=='pilot.challenges')) || !app('router')->has($routeName))
    <section class="hz-panel hz-activity">
        <div class="hz-line"><h2><i class="bi bi-{{ $icon }}"></i> {{ $customTitle??$heading }}</h2><a href="{{ route($routeName) }}">View all ↗</a></div>
        @forelse($activity[$source] as $entry)
            @if($source==='charter.missions')
                <a class="hz-job" href="{{ route('opensimcharter.show',$entry->id) }}">
                    <strong>{{ $entry->title }}</strong>
                    <span><b>{{ $entry->dpt_airport_id }} → {{ $entry->arr_airport_id }}</b> · {{ $entry->aircraft?->registration }} {{ $entry->aircraft?->icao }}</span>
                    <small>{{ $entry->status!=='open'?'Yours':($entry->priority==='urgent'?'Urgent':'Open') }}</small>
                </a>
            @elseif($source==='pilot.challenges')
                <a class="hz-event" href="{{ route($routeName,['event'=>$entry->id]) }}#challenge-{{ $entry->id }}">
                    @if($entry->banner_url || $entry->badge_image_url)
                        <img src="{{ $entry->banner_url ?: $entry->badge_image_url }}" loading="lazy" alt="" referrerpolicy="no-referrer">
                    @else
                        <i class="bi bi-{{ ($entry->dpt_airport_id??null)?'signpost-split':'trophy' }}" aria-hidden="true"></i>
                    @endif
                    <strong>{{ $entry->title }}</strong>
                    <span>
                        @if($entry->dpt_airport_id??null)
                            {{ $entry->progress_percent===null?'First leg':'Next leg' }} · <b>{{ $entry->dpt_airport_id }} → {{ $entry->arr_airport_id }}</b>
                        @endif
                        @if($entry->progress_percent!==null) {{ ($entry->dpt_airport_id??null)?'·':'Progress' }} {{ $entry->progress_percent }}% @endif
                    </span>
                    <small>Ends {{ date('j M',strtotime($entry->end_date)) }}</small>
                </a>
            @elseif($source==='pilot.assignments')
                <a href="{{ route($routeName) }}"><strong>{{ $entry->flight_ident }} · {{ $entry->departure }} → {{ $entry->arrival }}</strong>
                    <span>Due {{ substr($entry->ends_at,0,16) }} UTC</span>
                </a>
            @else
                <a href="{{ route($routeName) }}"><strong>{{ $entry->dpt_airport_id }} → {{ $entry->arr_airport_id }} · {{ $entry->required_role }}</strong>
                    <span>{{ $entry->simulator }} · {{ substr((string)$entry->departure_time,0,16) }} UTC</span>
                </a>
            @endif
        @empty
            <a class="hz-empty-link" href="{{ route($routeName) }}">{{ ['pilot.assignments'=>'Open your monthly roster →','crew.pairing'=>'Find a crew or share a booking →','pilot.challenges'=>'No open events · Browse challenges →'][$source]??'View all' }}</a>
        @endforelse
    </section>
@endforeach
