@extends('app')
@section('title',__('pireps.fileflightreport'))
@section('content')
    @include('pireps.horizon-form',['editing'=>false])
@endsection
@include('pireps.scripts')
