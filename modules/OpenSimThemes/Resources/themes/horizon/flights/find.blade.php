<form class="hz-panel hz-find" method="get" action="{{ route('frontend.flights.search') }}">
    <div class="hz-fields">
        @foreach(['dep_icao'=>__('airports.departure'),'arr_icao'=>__('airports.arrival')] as $field=>$label)
            <div>
                <label for="{{ $field }}">{{ $label }}</label>
                <select id="{{ $field }}" name="{{ $field }}" class="airport_search form-select" placeholder="Airport name or code">
                    @if(request()->filled($field))
                        <option value="{{ request($field) }}" selected>{{ request($field) }}</option>
                    @endif
                </select>
            </div>
            @if($loop->first)
                <button hidden class="hz-swap" type="button" aria-label="Swap departure and arrival"><i class="bi bi-arrow-left-right"></i></button>
            @endif
        @endforeach
        <div><label for="flight_number">@lang('flights.flightnumber')</label>
            <input id="flight_number" name="flight_number" class="form-control" placeholder="Any number" value="{{ $flight_number }}">
        </div>
        <button class="btn btn-primary" type="submit">Search flights</button>
    </div>
    <div class="hz-more">
        <details @if(request()->anyFilled(['airline_id','flight_type','route_code','subfleet_id','type_rating_id','icao_type'])) open @endif>
            <summary><i class="bi bi-sliders me-2"></i>More filters</summary>
            <div class="hz-criteria">
                @foreach(['airline_id'=>[__('common.airline'),$airlines],'flight_type'=>[__('flights.flighttype'),$flight_types],'subfleet_id'=>[__('common.subfleet'),$subfleets]] as $key=>[$caption,$choices])
                    <div><label for="{{ $key }}">{{ $caption }}</label>
                        <select class="form-select" id="{{ $key }}" name="{{ $key }}">
                            @foreach($choices as $value=>$option)
                                <option value="{{ $value }}" @selected((string)request($key)===(string)$value)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div><label for="route_code">@lang('flights.code')</label><input id="route_code" class="form-control" name="route_code" value="{{ request('route_code') }}"></div>
                @if(filled($type_ratings))
                    <div><label for="type_rating_id">Type rating</label>
                        <select id="type_rating_id" name="type_rating_id" class="form-select"><option value="">All ratings</option>
                            @foreach($type_ratings as $rating)
                                <option value="{{ $rating->id }}" @selected(request('type_rating_id')==$rating->id)>{{ $rating->type }} · {{ $rating->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if(filled($icao_codes))
                    <div><label for="icao_type">ICAO type</label>
                        <select id="icao_type" name="icao_type" class="form-select"><option value="">All aircraft</option>
                            @foreach($icao_codes as $code)
                                <option value="{{ $code }}" @selected(request('icao_type')==$code)>{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </details>
        <a href="{{ route('frontend.flights.index') }}">@lang('common.reset')</a>
    </div>
</form>
<section class="hz-results" aria-label="Flight results">
    <div class="hz-line">
        <h2>{{ $flights->total() }} {{ trans_choice('common.flight',$flights->total()) }}</h2>
        @if($flights->total())
            <details class="hz-sort">
                <summary>Sort flights</summary>
                <div>
                    @sortablelink('airline_id', __('common.airline'))
                    @sortablelink('flight_number', __('flights.flightnumber'))
                    @sortablelink('dpt_airport_id', __('airports.departure'))
                    @sortablelink('arr_airport_id', __('airports.arrival'))
                    @sortablelink('dpt_time', 'STD')
                    @sortablelink('arr_time', 'STA')
                    @sortablelink('distance', 'Distance')
                    @sortablelink('flight_time', 'Flight time')
                </div>
            </details>
        @endif
    </div>
    @if(count($flights))
        @include('flights.route-map',['scheduleMap'=>true,'options'=>['page'=>$flights->getCollection()->map(fn($item)=>['flight'=>$item])]])
    @endif
    @include('flights.tickets')
    @if(!count($flights))
        <div class="hz-panel">No flights match this search. <a href="{{ route('frontend.flights.index') }}">Clear filters</a></div>
    @endif
    {{ $flights->withQueryString()->links('pagination.bootstrap-5') }}
</section>
<script>
window.addEventListener('load',()=>{
    const from=document.getElementById('dep_icao').tomselect, to=document.getElementById('arr_icao').tomselect;
    if(!from || !to)return;
    const swap=document.querySelector('.hz-swap');
    swap.hidden=false;
    swap.onclick=()=>{
        const values=[to,from].map(box=>box.options[box.getValue()]);
        [from,to].forEach((box,i)=>{
            box.clear();
            if(values[i]){
                box.addOption({...values[i]});
                box.setValue(values[i].id);
            }
        });
    };
});
</script>
