@extends('app')
@section('css')@include('opensimdeadhead::jumpseat-css')@endsection
@section('content')<div class="jjs"><header class="jjs-heading"><div><h1>@yield('jumpseat_title','JumpSeat travel')</h1><p>Change your pilot station as a passenger. Your aircraft stays where it is.</p></div><a href="{{ route('frontend.dashboard.index') }}">Back to dashboard</a></header>@include('opensimdeadhead::errors')@yield('jumpseat')</div>@endsection
