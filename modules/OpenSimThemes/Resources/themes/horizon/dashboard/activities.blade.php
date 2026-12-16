@php
    $sections=[
        'pilot.assignments'=>['Assignments','opensimroster.index','calendar3'],
        'charter.missions'=>['Charters','opensimcharter.index','briefcase'],
        'pilot.challenges'=>['Events and tours','opensimchallenges.index','flag'],
        'crew.pairing'=>['Shared cockpit','sharedcockpit.index','people'],
    ];
@endphp
@once
<style>
.hz-tour-thumb{position:relative;overflow:hidden;border-radius:12px;aspect-ratio:1.55;background:linear-gradient(165deg,#234973,#77a0bc 31%,#f7b17e 58%,#304565)}
.hz-tour-thumb .tour-art,.hz-tour-thumb .tour-art>*{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
</style>
@endonce
@foreach($sections as $source=>[$heading,$routeName,$icon])
    @continue(isset($onlySource) && $onlySource!==$source)
    @continue((!isset($activity[$source]) || ($activity[$source]->isEmpty() && empty($showEmpty) && $source!=='pilot.challenges')) || !app('router')->has($routeName))
    <section class="hz-panel hz-activity">
        <div class="hz-line"><h2><i class="bi bi-{{ $icon }}"></i> {{ $customTitle??$heading }}</h2><a href="{{ route($routeName) }}">View all ↗</a></div>
        @forelse($activity[$source] as $entry)
            @if($source==='charter.missions')
                <a href="{{ route('opensimcharter.show',$entry->id) }}">
                    <strong>{{ $entry->title }}</strong>
                    <span>{{ $entry->dpt_airport_id }} → {{ $entry->arr_airport_id }} · {{ $entry->aircraft?->registration }} {{ $entry->aircraft?->icao }}</span>
                    <small>{{ $entry->status==='open'?'Open charter':'Assigned to you' }}</small>
                </a>
            @elseif($source==='pilot.challenges')
                <a href="{{ route($routeName,['event'=>$entry->id]) }}#challenge-{{ $entry->id }}" style="display:grid;grid-template-columns:clamp(72px,26%,164px) minmax(0,1fr);align-items:center;gap:14px">
                    <div class="hz-tour-thumb">
                        @includeIf('opensimchallenges::cover',['event'=>$entry])
                    </div>
                    <div style="display:grid;gap:5px">
                    <strong>@if($entry->badge_image_url)<img src="{{ $entry->badge_image_url }}" width="28" height="28" alt="" referrerpolicy="no-referrer">@endif {{ $entry->title }}</strong>
                    @if($entry->dpt_airport_id??null)
                        <span>{{ $entry->progress_percent===null?'First leg':'Next leg' }} · <b>{{ $entry->dpt_airport_id }} → {{ $entry->arr_airport_id }}</b></span>
                    @endif
                    @if($entry->progress_percent!==null)<span>{{ $entry->progress_percent }}% completed</span><progress aria-label="Tour progress" max="100" value="{{ $entry->progress_percent }}" style="width:100%"></progress>@endif
                    <span>{{ substr($entry->start_date,0,10) }} – {{ substr($entry->end_date,0,10) }} UTC</span>
                    </div>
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
            <a href="{{ route($routeName) }}">{{ ['pilot.assignments'=>'Open your monthly roster →','crew.pairing'=>'Find a crew or share a booking →','pilot.challenges'=>'No open events · Browse challenges →'][$source]??'View all' }}</a>
        @endforelse
    </section>
@endforeach
