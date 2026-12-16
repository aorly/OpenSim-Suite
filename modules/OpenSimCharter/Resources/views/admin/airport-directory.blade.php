@extends('opensimcore::admin-layout')
@section('title','Airports')
@section('os_actions')
<a href="{{ route('admin.airports.create') }}">Add airport</a>
<a href="{{ route('admin.airports.import') }}">Import airports</a>
<a href="{{ route('admin.airports.export') }}">Export airline airports</a>
@endsection
@section('os_body')
<style>
.os-directory{padding:20px}
.os-directory header,.os-directory form{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.os-directory header{justify-content:space-between;margin-bottom:16px}
.os-directory .table{margin:12px 0}
.os-directory .table td{vertical-align:middle}
.os-directory .table small{display:block;color:#637283}
.os-directory .table th,.os-directory .table td:last-child{white-space:nowrap}
.os-directory .os-code{font-weight:700;font-size:15px}
.os-directory input{max-width:180px;text-transform:uppercase}
.os-directory footer{text-align:center}
</style>
<section class="card os-directory">
<header>
<div><strong style="font-size:20px">{{ number_format($codes->total()) }} {{ $codes->total()===1?'airport':'airports' }}</strong>
 &nbsp; <a href="{{ route('admin.airports.index',['scope'=>'airline']) }}">Airline airports →</a></div>
<a class="btn btn-primary btn-sm" href="{{ route('opensimcharter.manage.runways') }}">Manage runways</a>
</header>
<form method="get" action="{{ route('admin.airports.index') }}">
<label for="os-code">ICAO</label>
<input id="os-code" class="form-control" name="code" maxlength="5" placeholder="e.g. LP" value="{{ $search }}">
<button class="btn btn-sm btn-primary">Search</button>
@if($search!=='')<a href="{{ route('admin.airports.index') }}">Clear</a>@endif
<span>Showing {{ $codes->firstItem() ?? 0 }}–{{ $codes->lastItem() ?? 0 }} of {{ number_format($codes->total()) }}</span>
</form>
<div style="overflow:auto">
<table class="table table-hover" id="os-airport-directory">
<thead><tr><th>Airport</th><th>Latitude / Longitude</th><th>Runway directions</th><th>Longest runway</th><th>Review status</th><th>Airline network</th></tr></thead>
<tbody>
@forelse($codes as $entry)
@php
$code=$entry->code;
$rows=$directions->get($code,collect());
$point=$points->get($code);
$airport=$registered->get($code);
$pending=$rows->where('surface','UNKNOWN')->count();
$url=route('opensimcharter.manage.runways',['airport'=>$code]);
@endphp
<tr>
<td><a class="os-code" href="{{ $url }}">{{ $code }}</a>
@if($airport)<small>{{ $airport->name }} {{ $airport->iata }}</small>@endif</td>
<td>@if($point){{ $point->lat }}<br>{{ $point->lon }}@else — @endif</td>
<td><a href="{{ $url }}">{{ $rows->pluck('designator')->join(' · ') ?: 'Add runway' }}</a></td>
<td>{{ $rows->count()?number_format($rows->max('length_m')).' m':'—' }}</td>
<td>{{ !$rows->count()?'No data':($pending?$pending.' pending':'Reviewed') }}</td>
<td>@if($airport)<a href="{{ route('admin.airports.edit',$code) }}">Edit airport</a>
@else<a href="{{ route('admin.airports.create',['icao'=>$code]) }}">+ Add to airline</a>@endif</td>
</tr>
@empty
<tr><td colspan="6">No airport matches this ICAO prefix.</td></tr>
@endforelse
</tbody>
</table>
</div>
<footer>{{ $codes->onEachSide(1)->links('admin.pagination.default') }}</footer>
</section>
@endsection
