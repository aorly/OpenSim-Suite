@extends('app')
@section('title',trans_choice('common.flight',2))
@section('content')
    @include('flights.desk',['showBids'=>false])
@endsection
