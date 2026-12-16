    @php
        $station=$user->curr_airport_id ?: $user->home_airport_id;
        $desk=app()->bound('horizon.desk') ? app('horizon.desk') : null;
        $viewMode=$showBids ? 'bids' : (request('desk')==='briefings' ? 'briefings' : (request('desk')==='today' && $station && $desk ? 'today' : 'schedule'));
        $planning=$desk?->planning() ?? ['configured'=>(bool)$simbrief,'bids'=>(bool)$simbrief_bids];
        $reservations=$user->bids()->with(['flight','aircraft'])->whereHas('flight')->latest('id')->get()->keyBy('flight_id');
        $plans=\App\Models\SimBrief::where('user_id',$user->id)->whereNull('pirep_id')
            ->whereHas('flight')->whereNotNull('ofp_xml')->where('ofp_xml','!=','')
            ->with(['flight','aircraft'])->latest()->get(['id','flight_id','aircraft_id','created_at']);
    @endphp
    @include('flights.desk-style')
    <header class="hz-dispatch">
        <div>
            <span class="hz-kicker">{{ $station ?: 'Flight operations' }} · {{ gmdate('D d M') }} UTC</span>
            <h1>{{ ['bids'=>'My bids','schedule'=>'Find a flight','today'=>'Departures today','briefings'=>'My briefings'][$viewMode] }}</h1>
        </div>
        <nav aria-label="Flight desk">
            <a href="{{ route('frontend.flights.index') }}" @if($viewMode==='schedule') aria-current="page" @endif>Schedule</a>
            @if($station && $desk)
                <a href="{{ route('frontend.flights.index',['desk'=>'today']) }}" @if($viewMode==='today') aria-current="page" @endif>From {{ $station }}</a>
            @endif
            <a href="{{ route('frontend.flights.bids') }}" @if($viewMode==='bids') aria-current="page" @endif>My bids · {{ count($saved) }}</a>
            <a href="{{ route('frontend.flights.index',['desk'=>'briefings']) }}" @if($viewMode==='briefings') aria-current="page" @endif>Briefings · {{ $plans->count() }}</a>
        </nav>
    </header>
    @if($viewMode==='briefings')
        @include('flights.plans')
    @elseif($viewMode==='today')
        @include('dashboard.departures',['current_airport'=>$station,'departures'=>$desk->departures($user,$station),'finder'=>true])
    @else
        @if($showBids)
            <section class="hz-results" aria-label="Reserved flights">
                @if(count($flights))
                    @php(\Illuminate\Database\Eloquent\Collection::make($flights)->loadMissing(['airline','dpt_airport','arr_airport','subfleets']))
                    @include('flights.tickets')
                @else
                    <div class="hz-panel">
                        <h2>No current reservations</h2>
                        <a href="{{ route('frontend.flights.index') }}">Find a flight →</a>
                    </div>
                @endif
            </section>
        @else
            @include('flights.find')
        @endif
        @if(setting('bids.block_aircraft',false))
            @include('flights.bids_aircraft')
        @endif
        @include('flights.scripts')
    @endif
    @if($desk)
        <nav class="hz-context mt-3" aria-label="Other flight options">
            @foreach(($desk->groups()['Choose a flight']??[]) as $name=>[$title,$icon])
                <a href="{{ route($name) }}"><i class="bi bi-{{ $icon }}"></i> {{ $title }}</a>
            @endforeach
        </nav>
    @endif
