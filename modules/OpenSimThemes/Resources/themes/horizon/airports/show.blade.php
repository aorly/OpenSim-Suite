@extends('app')
@section('title',$airport->full_name)
@section('content')
    <div class="hz-line">
        <h1>{{ $airport->full_name }}</h1>
        @if(filled($airport->elevation))
            <span class="hz-sub">{{ $airport->elevation }} ft</span>
        @endif
    </div>
    <div class="hz-library">
        <section class="hz-panel">
            <h2>@lang('dashboard.weatherat',['ICAO'=>$airport->icao])</h2>
            {{ Widget::Weather(['icao'=>$airport->icao]) }}
            @if(filled($airport->notes))
                <h3 class="mt-4">@lang('airports.notes')</h3>
                {!! $airport->notes !!}
            @endif
            @if(auth()->check() && count($airport->files))
                <h3 class="mt-4">{{ trans_choice('common.download',2) }}</h3>
                @include('downloads.table',['files'=>$airport->files])
            @endif
        </section>
        <section class="hz-panel">
            <h2>@lang('common.map')</h2>
            {{ Widget::AirspaceMap(['width'=>'100%','height'=>'370px','lat'=>$airport->lat,'lon'=>$airport->lon]) }}
        </section>
    </div>
    @auth
        @if(app()->bound('horizon.desk') && method_exists(app('horizon.desk'),'atAirport'))
            @php($parked=app('horizon.desk')->atAirport(auth()->user(),$airport->id))
            @if($parked!==null)
                <section class="hz-panel mt-4">
                    <div class="hz-line">
                        <h2>Fleet at {{ $airport->icao }}</h2>
                        @if(app('router')->has('opensimhangar.index'))
                            <a href="{{ route('opensimhangar.index',['q'=>$airport->id]) }}">Browse fleet →</a>
                        @endif
                    </div>
                    @forelse(array_slice($parked,0,6) as $entry)
                        <div class="hz-leg">
                            <strong>{{ $entry['tail']->registration }}</strong>
                            <span>{{ $entry['tail']->icao }} · {{ $entry['reason'] ?: 'Available for route checks' }}</span>
                            @if(!$entry['reason'])
                                <a href="{{ route('frontend.flights.search',['dep_icao'=>$airport->id,'subfleet_id'=>$entry['tail']->subfleet_id]) }}">Flights</a>
                            @endif
                        </div>
                    @empty
                        <p>No aircraft from your permitted subfleets at this station.</p>
                    @endforelse
                    @if($airport->id===(auth()->user()->curr_airport_id ?: auth()->user()->home_airport_id) && app('router')->has('opensimreposition.index'))
                        <a href="{{ route('opensimreposition.index') }}">Review aircraft transfers →</a>
                    @endif
                </section>
            @endif
        @endif
    @endauth
    <div class="hz-library mt-4">
        @foreach(['outbound'=>$outbound_flights,'inbound'=>$inbound_flights] as $direction=>$legs)
            @php($out=$direction==='outbound')
            <section class="hz-panel">
                <h2>{{ __('flights.'.$direction) }}</h2>
                @forelse($legs ?: [] as $leg)
                    @php($code=$out?$leg->arr_airport_id:$leg->dpt_airport_id)
                    <div class="hz-leg">
                        <a href="{{ route('frontend.flights.show',[$leg->id]) }}">{{ $leg->ident }}</a>
                        <span><a href="{{ route('frontend.airports.show',[$code]) }}">{{ $code }}</a>
                            {{ $out?$leg->arr_airport?->name:$leg->dpt_airport?->name }}</span>
                        <small>{{ $leg->dpt_time }} → {{ $leg->arr_time }}</small>
                    </div>
                @empty
                    <p>@lang('flights.none')</p>
                @endforelse
            </section>
        @endforeach
    </div>
@endsection
