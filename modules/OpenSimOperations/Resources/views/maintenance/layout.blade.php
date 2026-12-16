@extends('app')
@section('css')
@parent
@include('opensimoperations::assets.maintenance')
@include('opensimoperations::assets.defects')
@endsection
@section('content')
<main class="jmaintenance">
@include('opensimoperations::pilot-nav')
@if(session('success'))
<p class="jm-feedback" role="status">{{ session('success') }}</p>
@endif
@if($errors->any())
<div class="jm-feedback" role="alert"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
@yield('hangar')
</main>
@endsection
@section('scripts')
@parent
@include('opensimoperations::assets.maintenance')
@endsection
