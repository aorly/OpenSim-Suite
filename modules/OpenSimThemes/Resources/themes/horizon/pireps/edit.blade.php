@extends('app')
@section('title',__('pireps.editflightreport'))
@section('content')
    @include('pireps.horizon-form',['editing'=>true])
@endsection
@include('pireps.scripts')
