@extends('app')
@section('title',trans_choice('flights.mybid',2))
@section('content')
    @include('flash::message')
    @include('flights.desk',['showBids'=>true])
@endsection
