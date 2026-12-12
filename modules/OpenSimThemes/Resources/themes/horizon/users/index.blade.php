@extends('app')
@section('title',trans_choice('common.pilot',2))
@section('content')
    <section class="hz-panel">
        <div class="hz-line">
            <h1>{{ trans_choice('common.pilot',2) }}</h1>
            @include('horizon-filter',['hint'=>'Filter pilots on this page'])
        </div>
        <div id="hz-results" class="table-responsive">@include('users.table')</div>
        {{ $users->withQueryString()->links('pagination.bootstrap-5') }}
    </section>
@endsection
