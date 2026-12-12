@php
    $review=request()->routeIs('frontend.pireps.show','opensimacars.debrief.show') && isset($pirep)
        && (int)$pirep->user_id===(int)auth()->id()
        && !in_array((int)$pirep->state,[\App\Models\Enums\PirepState::IN_PROGRESS,\App\Models\Enums\PirepState::PAUSED],true);
    $journey=$review ? null : app('horizon.desk')->current(auth()->user());
    $sector=$review ? $pirep : ($journey['leg']??null);
    $tracking=in_array($journey['status']??null,['Paused','Tracking'],true);
    $selected=request()->routeIs('frontend.flights.show','frontend.simbrief.generate') && isset($flight) ? $flight : null;
    $stage=$review ? 4 : ($tracking ? 3 : ($sector || request()->routeIs('frontend.simbrief.*') ? 2 : ($selected?1:0)));
@endphp
<section class="hz-journey hz-panel mb-3" aria-label="Flight progress">
    <div>
        @if($sector)
            <strong>{{ $sector->dpt_airport_id }} → {{ $sector->arr_airport_id }}</strong>
            <span class="hz-sub">{{ $review?'Flight report':$journey['status'] }}</span>
            @if(!$review && !empty($journey['note']))<div class="hz-sub">{{ $journey['note'] }}</div>@endif
        @else
            @if($selected)
                <strong>{{ $selected->dpt_airport_id }} → {{ $selected->arr_airport_id }}</strong>
            @else
            <strong>{{ auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id }}</strong>
            @endif
            <span class="hz-sub">No active booking</span>
        @endif
    </div>
    <ol>
        @foreach(['Choose','Reserve','Prepare','Fly','Debrief'] as $step=>$text)
            <li @if($stage===$step) aria-current="step" @endif>{{ $text }}</li>
        @endforeach
    </ol>
    @if($journey && $journey['url']!==request()->fullUrl())
        <a class="btn btn-primary" href="{{ $journey['url'] }}">{{ $journey['action'] }} →</a>
    @elseif(!$journey && !request()->routeIs('frontend.flights.index','frontend.flights.search'))
        <a href="{{ route('frontend.flights.index') }}">Find flights →</a>
    @endif
</section>
