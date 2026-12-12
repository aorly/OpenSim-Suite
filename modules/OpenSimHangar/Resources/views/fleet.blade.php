@extends('app')
@section('title','Fleet')
@section('content')
    <section class="card border-0">
        <div class="card-body">
            <h1>Fleet</h1>
            <form method="get" action="{{ route('opensimhangar.index') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="os-tail">Registration, ICAO type or station</label>
                    <input type="search" class="form-control" id="os-tail" name="q" value="{{ $search }}" maxlength="48">
                </div>
                <div class="col-md-auto">
                    <label class="form-label" for="os-local">Location</label>
                    <select class="form-select" id="os-local" name="local">
                        <option value="0">All stations</option>
                        @if($station)<option value="1" @selected($local)>At {{ $station }}</option>@endif
                    </select>
                </div>
                <div class="col-md-auto"><button class="btn btn-primary">Search fleet</button></div>
            </form>
            <p>{{ $fleet->total() }} aircraft in your permitted subfleets. Dispatch checks the selected route separately.</p>
            <div class="row g-3">
                @forelse($fleet as $tail)
                    <div class="col-md-6 col-xl-4">
                        <article class="card h-100 bg-body-tertiary border-0">
                            <div class="card-body">
                                <h2 class="h5">{{ $tail->registration }} · {{ $tail->icao }}</h2>
                                <p>{{ $tail->subfleet?->name }}
                                    @isset($seats[$tail->id]) · {{ $seats[$tail->id] }} seats @endisset
                                </p>
                                @if($tail->airport_id)
                                    <a href="{{ route('frontend.airports.show',[$tail->airport_id]) }}">{{ $tail->airport_id }}</a>
                                @endif
                                <p class="mt-2">{{ $reasons[$tail->id] ?? 'Available for route checks' }}</p>
                                @if($history!==null)
                                    <details class="mb-3">
                                        <summary>Recent maintenance</summary>
                                        @forelse($history->get($tail->id,[]) as $work)
                                            <div class="mt-2">
                                                <strong>{{ ucfirst(str_replace('_',' ',$work->kind)) }}</strong>
                                                <div>{{ $work->status==='completed'?'Completed':'In progress since' }}
                                                    {{ $work->status==='completed'?($work->completed_at ?: '· date unavailable'):$work->started_at }}</div>
                                            </div>
                                        @empty
                                            <p>No recorded maintenance for this aircraft.</p>
                                        @endforelse
                                    </details>
                                @endif
                                @if(!$reasons[$tail->id])
                                    <a href="{{ route('frontend.flights.search',['dep_icao'=>$station,'subfleet_id'=>$tail->subfleet_id]) }}">Find flights for this subfleet</a>
                                @elseif($tail->airport_id && $tail->airport_id !== $station && app('router')->has('opensimdeadhead.index'))
                                    <a href="{{ route('opensimdeadhead.index',['destination'=>$tail->airport_id]) }}">Review jumpseat</a>
                                @endif
                            </div>
                        </article>
                    </div>
                @empty
                    <p>No matching aircraft. <a href="{{ route('opensimhangar.index') }}">Clear filters</a></p>
                @endforelse
            </div>
            <div class="mt-4">{{ $fleet->links('pagination.bootstrap-5') }}</div>
        </div>
    </section>
@endsection
