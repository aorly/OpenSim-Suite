@extends('app')
@section('title','Charters')
@section('content')
@include('opensimcharter::tag-style')
@php
    $filters=array_filter(['from'=>$from,'q'=>$query,'page'=>$missions->currentPage()],fn($value)=>$value!=='');
    $mode=$mapView?['view'=>'map']:[];
@endphp
<style>
@verbatim
.os-charter {--oc-line:var(--wire,var(--bs-border-color,#dee2e6));--oc-muted:var(--quiet,var(--bs-secondary-color,#526174));--oc-link:var(--link,var(--bs-link-color,#1756c5));--oc-pad:var(--gap,20px)}
.os-charter h1 {margin:0}
.os-charter .oc-head,.os-charter .oc-info,.os-charter .oc-bottom,.os-charter .oc-path {display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.os-charter .oc-head {margin:24px 0 18px}
.os-charter .oc-head nav {display:flex;gap:6px;flex-wrap:wrap}
.os-charter .oc-head nav a {padding:10px 14px;border-radius:12px;font-weight:600;font-size:14px}
.os-charter .oc-head nav a[aria-current] {background:var(--night,#142b4d);color:white!important}
.os-charter .oc-label {display:block;letter-spacing:.1em;text-transform:uppercase;font-size:12px;font-weight:700;color:var(--oc-link);margin-bottom:5px}
.os-charter .oc-search {display:grid;grid-template-columns:1fr 2fr auto auto;gap:14px;align-items:end;margin-bottom:24px;padding:var(--oc-pad)}
.os-charter .oc-search label {font-size:14px;font-weight:600;min-width:0;margin:0}
.os-charter .oc-search input {min-height:44px;margin-top:6px}
.os-charter .oc-search .btn {min-height:44px}
.os-charter .oc-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(410px,100%),1fr));gap:18px;margin-bottom:20px}
.os-charter .oc-mission {display:flex;flex-direction:column;gap:16px;padding:var(--oc-pad);overflow-wrap:anywhere;min-width:0}
.os-charter .oc-mission h2 {margin:0;flex:1;font-size:clamp(19px,1.6vw,24px);line-height:1.26}
.os-charter .oc-mission h2 a {color:var(--ink,inherit)}
.os-charter .oc-path {background:var(--mist,var(--bs-tertiary-bg,#eff5fb));padding:14px;border-radius:12px}
.os-charter .oc-path strong {font-size:22px;letter-spacing:-.03em}
.os-charter .oc-path strong span {color:var(--oc-link);margin:0 6px}
.os-charter .oc-tail {font-size:16px;font-weight:650}
.os-charter .oc-tail small {font-weight:500;color:var(--oc-muted)}
.os-charter .oc-info,.os-charter .oc-bottom {font-size:14px;color:var(--oc-muted)}
.os-charter .oc-bottom {border-top:1px dashed var(--oc-line);padding-top:14px}
.os-charter .oc-bottom a {font-weight:600}
.os-charter summary {font-weight:600;font-size:14px;cursor:pointer}
.os-charter details ul {font-size:14px;margin:8px 0 0;padding-left:18px}
.os-charter .oc-switch {display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;color:var(--oc-muted);font-size:14px}
.os-charter .oc-switch nav {display:flex;gap:4px;background:var(--paper,var(--bs-body-bg,#fff));border-radius:16px;padding:4px}
.os-charter .oc-switch a {display:flex;align-items:center;gap:8px;padding:10px 16px;border-radius:12px;font-weight:600}
.os-charter .oc-switch a[aria-current] {background:var(--night,#142b4d);color:white!important}
@media(max-width:740px){
    .os-charter .oc-search {grid-template-columns:minmax(0,1fr) auto}
    .os-charter .oc-search label {grid-column:1/-1}
    .os-charter .oc-info {gap:6px}
}
@endverbatim
</style>
<section class="os-charter">
    <div class="oc-head">
        <div><span class="oc-label">Charter desk · {{ $missions->total() }} results</span><h1>Charter missions</h1></div>
        <nav aria-label="Departure station">
            <a href="{{ route('opensimcharter.index',$mode+array_filter(['q'=>$query],'strlen')) }}" @if($from==='') aria-current="page" @endif>All stations</a>
            @if($station)
                <a href="{{ route('opensimcharter.index',$mode+array_filter(['from'=>$station,'q'=>$query],'strlen')) }}" @if($from===$station) aria-current="page" @endif>At {{ $station }}</a>
            @endif
        </nav>
    </div>
    @foreach($mine as $item)
        <section class="card card-body border-0 mb-3">
            <span class="oc-label">Assigned to you · {{ ucfirst($item->status) }}</span>
            @include('opensimcharter::tags')
            <h2 class="h4 mt-2"><a href="{{ route('opensimcharter.show',$item->id) }}">{{ $item->title }}</a></h2>
            <strong>{{ $item->dpt_airport_id }} → {{ $item->arr_airport_id }}</strong>
        </section>
    @endforeach
    <form class="card border-0 oc-search" method="get" action="{{ route('opensimcharter.index') }}">
        @if($mapView)<input type="hidden" name="view" value="map">@endif
        <label>Departure ICAO
            <input type="search" class="form-control" name="from" value="{{ $from }}" maxlength="5" placeholder="Any station">
        </label>
        <label>Mission, route or aircraft
            <input type="search" class="form-control" name="q" value="{{ $query }}" maxlength="64" placeholder="Search by name, airport, type or tail">
        </label>
        <button class="btn btn-primary">Find missions</button>
        <a class="btn btn-link" href="{{ route('opensimcharter.index',$mode) }}">Reset</a>
    </form>
    <div class="oc-switch">
        <span>{{ $missions->count() }} missions on this page</span>
        <nav aria-label="Charter view">
            <a href="{{ route('opensimcharter.index',$filters) }}" @unless($mapView) aria-current="page" @endunless><i class="bi bi-grid"></i> Cards</a>
            <a href="{{ route('opensimcharter.index',$filters+['view'=>'map']) }}" @if($mapView) aria-current="page" @endif><i class="bi bi-map"></i> Map</a>
        </nav>
    </div>
    <div @class(['oc-layout','oc-mapped'=>$mapView && $missions->count()])>
    @if($mapView && $missions->count())
        @include('opensimcharter::map')
    @endif
    <div class="oc-grid" id="oc-missions">
        @forelse($missions as $item)
            @php
                $issues=$item->data_quality_issues;
                $local=$station && $item->dpt_airport_id===$station;
                $briefing=route('opensimcharter.show',$item->id);
            @endphp
            <article class="card border-0 oc-mission" data-from="{{ $item->dpt_airport_id }}" data-to="{{ $item->arr_airport_id }}">
                @include('opensimcharter::tags')
                <h2><a href="{{ $briefing }}">{{ $item->title }}</a></h2>
                <div class="oc-path">
                    <strong>{{ $item->dpt_airport_id }}<span>→</span>{{ $item->arr_airport_id }}</strong>
                    <div class="oc-tail">{{ $item->aircraft?->registration ?: 'No tail assigned' }} <small>{{ $item->aircraft?->icao ?: $item->aircraft_type }}</small></div>
                </div>
                <div class="oc-info">
                    <span>{{ $item->pax_count }} {{ $item->pax_count==1?'passenger':'passengers' }} @if($item->cargo_kg>0) · {{ number_format($item->cargo_kg) }} kg cargo @endif</span>
                    @if($item->expires_at)<time datetime="{{ $item->expires_at->toIso8601String() }}">Closes {{ $item->expires_at->copy()->utc()->format('d M H:i') }} UTC</time>@endif
                </div>
                <div>
                @if($issues)
                    <details>
                        <summary>Operations review required · {{ count($issues) }}</summary>
                        <ul>@foreach($issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>
                    </details>
                @endif
                </div>
                <div class="oc-bottom">
                    @if($mapView && isset($coordinates[$item->dpt_airport_id],$coordinates[$item->arr_airport_id]))
                        <button class="oc-locate" type="button" hidden>Show route</button>
                    @elseif($mapView)
                        <span>Coordinates unavailable</span>
                    @endif
                    @if($local)
                        <span>At your station</span>
                    @elseif($station && app('router')->has('opensimdeadhead.index'))
                        <a href="{{ route('opensimdeadhead.index',['destination'=>$item->dpt_airport_id]) }}">Jumpseat to {{ $item->dpt_airport_id }}</a>
                    @endif
                    <a href="{{ $briefing }}" aria-label="View briefing for {{ $item->title }}">View briefing →</a>
                </div>
            </article>
        @empty
            <p class="card card-body border-0">{{ $from || $query ? 'No open missions match your filters.' : 'No open charters. Check back after the next board refresh.' }}</p>
        @endforelse
    </div>
    </div>
    {{ $missions->links('pagination.bootstrap-5') }}
</section>
@endsection
