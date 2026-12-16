@extends('app')
@section('title','SimBrief · Aircraft')
@section('content')
    @php([$here,$away]=collect($aircrafts)->partition(fn($tail)=>$tail->airport_id===$flight->dpt_airport_id))
    <section class="hz-panel">
        <p class="hz-sub">{{ $flight->ident }} · {{ $flight->dpt_airport_id }} → {{ $flight->arr_airport_id }}</p>
        <h1>Choose an aircraft</h1>
        @if($here->isEmpty() && $away->isEmpty())
            <p>No aircraft supplied for this flight. Check your booking and fleet access.</p>
            <a href="{{ route('frontend.flights.bids') }}">Review bookings</a>
        @else
            <form method="get" action="{{ route('frontend.simbrief.generate') }}">
                <input type="hidden" name="flight_id" value="{{ $flight->id }}">
                <label for="hz-tail-search" class="form-label">Filter by registration, type or station</label>
                <input id="hz-tail-search" type="search" class="form-control mb-3">
                @foreach([$here,$away] as $set)
                    @continue($set->isEmpty())
                    <fieldset class="mb-3 hz-tails">
                        <legend class="h5">{{ $set===$here ? 'At '.$flight->dpt_airport_id : 'Other or unknown stations' }}</legend>
                        <div class="hz-tail-grid">
                            @foreach($set as $tail)
                                <label>
                                    <input type="radio" name="aircraft_id" value="{{ $tail->id }}" required>
                                    <span><strong>{{ $tail->registration }}</strong> · {{ $tail->icao }}
                                        <small>{{ $tail->airport_id ?: 'Station unknown' }} · {{ $tail->name }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <p id="hz-no-tails" hidden>No matching aircraft. Try a different filter.</p>
                @if(!$flight->user_id || $flight->route_code==='FREE')
                    @includeIf('opensimloadsheet::dispatch',['scheduled'=>true])
                @endif
                <div class="hz-line">
                    <span class="hz-sub">Planning selection only. Your reservation stays unchanged.</span>
                    <button class="btn btn-primary" type="submit">Continue to planning →</button>
                </div>
            </form>
            <script>
                document.getElementById('hz-tail-search').oninput=function(){
                    const filter=this.value.toLowerCase().trim();
                    for(const group of this.form.querySelectorAll('fieldset.hz-tails')){
                        for(const label of group.querySelectorAll('label')){
                            label.hidden=!label.textContent.toLowerCase().includes(filter);
                            const radio=label.querySelector('input[name="aircraft_id"]');
                            if(label.hidden && radio.checked){
                                radio.checked=false;
                                radio.dispatchEvent(new Event('change',{bubbles:true}));
                            }
                        }
                        group.hidden=!group.querySelector('label:not([hidden])');
                    }
                    const empty=!this.form.querySelector('fieldset.hz-tails:not([hidden])');
                    document.getElementById('hz-no-tails').hidden=!empty;
                    this.form.querySelector('button[type="submit"]').disabled=empty;
                };
            </script>
        @endif
    </section>
@endsection
