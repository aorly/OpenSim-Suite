@extends('app')
@section('title','Charters')
@section('content')
<h1>Charter missions</h1>
@foreach($mine as $item)
    <section class="card card-body border-0 mb-3">
        <strong>Assigned to you · {{ ucfirst($item->status) }}</strong>
        <h2 class="h4"><a href="{{ route('opensimcharter.show',$item->id) }}">{{ $item->title }}</a></h2>
        <span>{{ $item->dpt_airport_id }} → {{ $item->arr_airport_id }}</span>
    </section>
@endforeach
<form class="d-flex gap-2 flex-wrap align-items-end mb-4" method="get" action="{{ route('opensimcharter.index') }}">
    <label>Departure ICAO
        <input type="search" class="form-control" name="from" value="{{ $from }}" maxlength="5" placeholder="Any station">
    </label>
    <label>Mission, route or aircraft
        <input type="search" class="form-control" name="q" value="{{ $query }}" maxlength="64">
    </label>
    <button class="btn btn-primary">Find missions</button>
    @if($station)<a class="btn btn-secondary" href="{{ route('opensimcharter.index',['from'=>$station]) }}">At {{ $station }}</a>@endif
    <a class="btn btn-link" href="{{ route('opensimcharter.index') }}">All missions</a>
</form>
<div class="row g-3 mb-4">
    @forelse($missions as $item)
        <article class="col-lg-6">
            <div class="card card-body border-0 h-100">
                <h2 class="h4"><a href="{{ route('opensimcharter.show',$item->id) }}">{{ $item->title }}</a></h2>
                <div class="d-flex gap-2 flex-wrap align-items-center justify-content-between mb-2">
                    <strong class="fs-5">{{ $item->dpt_airport_id }} → {{ $item->arr_airport_id }}</strong>
                    <strong>{{ $item->aircraft?->registration ?: 'No tail assigned' }} {{ $item->aircraft?->icao }}</strong>
                </div>
                <p>{{ $item->pax_count }} passengers · {{ $item->cargo_kg }} kg
                    @if($item->expires_at) · Closes {{ $item->expires_at->copy()->utc()->format('d M H:i') }} UTC @endif
                </p>
                @if($item->data_quality_issues)<small>Operations review required</small>@endif
                @if($station && $item->dpt_airport_id!==$station && app('router')->has('opensimdeadhead.index'))
                    <a href="{{ route('opensimdeadhead.index',['destination'=>$item->dpt_airport_id]) }}">Review jumpseat to {{ $item->dpt_airport_id }} →</a>
                @endif
            </div>
        </article>
    @empty
        <p>{{ $from || $query ? 'No open missions match your filters.' : 'No open charters. Check back after the next board refresh.' }}</p>
    @endforelse
</div>
{{ $missions->links('pagination.bootstrap-5') }}
@endsection
