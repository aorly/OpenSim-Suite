@extends('app')
@section('content')
<div class="container">
<h2>Gate assignments</h2>
@if(session('message'))<p role="status">{{ session('message') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@include('opensimstandplan::planner')
</div>
@endsection
