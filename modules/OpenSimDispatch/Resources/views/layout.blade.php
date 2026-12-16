@extends('app')
@section('css')@include('opensimdispatch::style')@endsection
@section('scripts') @parent @include('opensimdispatch::script') @endsection
@section('content')@include('opensimcore::flight-board')
<style>
.os-flight.jgd{--gd-soft:var(--sky,#eef4fb);--gd-bg:var(--surface);--gd-muted:var(--sub);--gd-text:var(--ink,#162b48);--gd-accent:var(--link,#1756c5);--gd-line:var(--line);padding:0;max-width:none;color:var(--ink,#142b4d)}
.os-flight.jgd .jgd-panel,.os-flight.jgd .jgd-notice{background:var(--surface);color:inherit;border:0;border-radius:var(--curve,18px);box-shadow:0 3px 18px #142b4d0a}
.os-flight.jgd :is(input,select,textarea,.jgd-route-summary){background:var(--sky,#edf3fa);color:inherit;border:1px solid var(--line)}
.os-flight.jgd .jgd-route-summary{background:var(--night,#142b4d);color:white}
.os-flight.jgd .jgd-route-summary span{color:#d7e8ff}
.os-flight.jgd .jgd-primary{background:var(--action,#1756c5);color:white}
.os-flight.jgd .jgd-workbench>*{min-width:0}
</style>
<div class="jgd os-flight"><header class="of-head"><div><p class="jgd-eyebrow">FLIGHT DISPATCH</p><h1>Free route</h1><p>Choose your airports and aircraft to reserve a private flight.</p></div><a href="{{ route('frontend.flights.bids') }}">My bookings <i class="fas fa-arrow-right" aria-hidden="true"></i></a></header>
@if($errors->any())<div class="jgd-error" role="alert"><h2>Check your dispatch</h2><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('dispatch')
</div>@endsection
