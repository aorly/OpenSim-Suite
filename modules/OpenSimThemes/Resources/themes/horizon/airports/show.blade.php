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
