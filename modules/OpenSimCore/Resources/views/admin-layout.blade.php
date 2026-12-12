@extends('admin.app')
@section('content')
@php
    $osLinks = [
        'opensim.admin.index'=>'Suite overview',
        'opensim.admin.setup'=>'Setup guide',
        'opensim.admin.crons'=>'Cron health',
        'opensim.admin.updates'=>'Updates',
        'opensimthemes.admin.index'=>'Pilot themes',
        'opensimacars.admin.index'=>'ACARS',
        'opensimhangar.admin.index'=>'Fleet registry',
        'opensimoperations.admin.index'=>'Fleet operations',
        'opensimroster.admin.index'=>'Flight assignments',
        'opensimdispatch.admin.index'=>'Free route dispatch',
        'opensimcharter.manage.index'=>'Charters',
        'standplan.manage'=>'Gate assignments',
        'opensimreposition.admin.index'=>'Aircraft transfers',
        'opensimdeadhead.admin.index'=>'Jumpseat',
        'opensimchallenges.admin.index'=>'Challenges',
        'sharedcockpit.admin.index'=>'Shared cockpit',
        'typerating-exams.admin.index'=>'Type rating exams',
    ];
@endphp
<div class="os-admin">
    <header class="os-head">
        <div class="os-intro">
            <div class="os-trail">
                @if(app('router')->has('opensim.admin.index'))
                    <a href="{{ route('opensim.admin.index') }}">OpenSim Suite</a>
                @else
                    <span>OpenSim Suite</span>
                @endif
                <span aria-hidden="true">/</span>
                <details class="os-switch">
                    <summary>Modules</summary>
                    <nav aria-label="OpenSim administration">
                        @foreach($osLinks as $osRoute=>$osLabel)
                            @if(app('router')->has($osRoute))
                                <a href="{{ route($osRoute) }}" @if(request()->routeIs($osRoute)) aria-current="page" @endif>{{ $osLabel }}</a>
                            @endif
                        @endforeach
                    </nav>
                </details>
            </div>
            <h1>@yield('title')</h1>
            <p>@yield('os_intro')</p>
        </div>
        @hasSection('os_actions')
            <div class="os-actions">@yield('os_actions')</div>
        @endif
    </header>
    <div class="os-page">@yield('os_body')</div>
</div>
@include('opensimcore::admin-style')
@endsection
