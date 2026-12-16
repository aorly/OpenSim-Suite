<!doctype html>
<html lang="{{ str_replace('_','-',app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="base-url" content="{{ url('') }}">
    <meta name="api-key" content="{{ auth()->user()?->api_key }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', request()->routeIs('standplan.*') ? 'Gate assignments' : (request()->routeIs('loadsheet.*') ? 'Cargo planner' : 'Pilot centre')) · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ public_asset('/assets/img/favicon.png') }}">
    <script>
        try {
            const mode = localStorage.getItem('horizon-mode');
            document.documentElement.dataset.bsTheme = mode || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        } catch {}
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/css/flag-icons.min.css">
    <link rel="stylesheet" href="{{ public_asset('/assets/vendor/tomselect/tom-select.bootstrap5.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cookieconsent/3.1.1/cookieconsent.min.css">
    @yield('css')
    @yield('scripts_head')
    @php
        $hzNav = app()->bound('horizon.navigation') ? app('horizon.navigation')->display() :
            ['layout'=>'sidebar','logo'=>null,'brand'=>'','logoOnly'=>false,'items'=>[]];
        $hzBrand = $hzNav['brand'] ?: config('app.name');
        $hz = app()->bound('horizon.styles') ? app('horizon.styles')->active() :
            ['primary'=>'#142B4D','accent'=>'#FFAE67','action'=>'#1756C5','radius'=>18,'density'=>'regular'];
    @endphp
    @include('horizon-style')
    @include('horizon-operations-style')
    @include('horizon-cabin-style')
    @include('horizon-navbar-style')
</head>
<body class="hz hz-{{ $hzNav['layout'] }}">
    <a class="visually-hidden-focusable" href="#hz-main">Skip to content</a>
    @php
        $hzPilot=auth()->user();
        $hzInitials=collect(preg_split('/\s+/u',trim($hzPilot?->name_private??'')))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join('');
    @endphp
    @include('nav')
    <div class="hz-shell">
        <header class="hz-bar">
            <button type="button" class="hz-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#hz-nav" aria-controls="hz-nav" aria-label="Open menu"><i class="bi bi-list"></i></button>
            @if($hzNav['logo'])<a class="d-lg-none" href="{{ url('/') }}"><img class="hz-small-logo" src="{{ $hzNav['logo'] }}" alt="{{ $hzBrand }}"></a>@endif
            <strong>@yield('title', request()->routeIs('standplan.*') ? 'Gate assignments' : (request()->routeIs('loadsheet.*') ? 'Cargo planner' : 'Pilot centre'))</strong>
            <div class="hz-actions" id="hz-actions">
            <time class="ms-auto" id="hz-clock">{{ gmdate('H:i') }} UTC</time>
            @auth
                @if(app()->bound('horizon.desk'))
                    @include('horizon-tools',['hzGroups'=>app('horizon.desk')->groups()])
                @endif
            @endauth
            <button type="button" class="hz-icon" id="hz-mode"  aria-label="Switch light and dark mode"><i class="bi bi-moon-stars"></i><i class="bi bi-sun"></i></button>
            </div>
            @auth
                <a class="hz-user" href="{{ route('frontend.profile.index') }}" aria-label="@lang('common.profile')">
                    <b class="hz-avatar">{{ mb_strtoupper($hzInitials) }}</b><span class="d-none d-md-inline">{{ auth()->user()->name_private }}</span>
                </a>
            @elseif(!request()->is('login'))
                <a class="btn btn-primary" href="{{ url('/login') }}">@lang('common.login')</a>
            @endauth
        </header>
        <main class="hz-main" id="hz-main" data-hz-page="{{ request()->route()?->getName() }}">
            @include('flash.message')
            @auth
                @if(!request()->routeIs('frontend.simbrief.generate','frontend.simbrief.briefing','loadsheet.index') && app()->bound('horizon.desk') && class_exists(\Modules\OpenSimThemes\Services\PilotContext::class))
                    @if(request()->routeIs('frontend.flights.*','frontend.simbrief.*','frontend.livemap.index','frontend.pireps.show','opensimdispatch.index','loadsheet.index','standplan.index'))
                        @include('horizon-journey')
                    @endif
                    @if(!request()->routeIs('frontend.flights.show','opensimacars.debrief.show'))
                        @include('horizon-context')
                    @endif
                @endif
            @endauth
            @guest
                @if(request()->is('register'))
                    @include('horizon-join')
                @endif
            @endguest
            @yield('content')
            @if(request()->routeIs('opensimacars.debrief.show') && auth()->check() && app()->bound('horizon.desk') && class_exists(\Modules\OpenSimThemes\Services\PilotContext::class))
                <details class="hz-panel mt-3"><summary>Related pilot tools</summary>@include('horizon-context')</details>
            @endif
            @guest
                @if(request()->is('register'))
                    @include('horizon-registration')
                @endif
            @endguest
        </main>
        <footer class="hz-footer"><span>© {{ date('Y') }} {{ config('app.name') }}</span><span>Powered by <a href="https://phpvms.net">phpVMS</a></span></footer>
    </div>
    @include('external_redirect_modal')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.1/dist/js/tom-select.complete.min.js"></script>
    <script src="{{ public_mix('/assets/global/js/vendor.js') }}"></script>
    <script src="{{ public_mix('/assets/frontend/js/vendor.js') }}"></script>
    <script src="{{ public_mix('/assets/frontend/js/app.js') }}"></script>
    <script>
        document.getElementById('hz-mode').onclick = () => {
            const root = document.documentElement;
            root.dataset.bsTheme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            try {localStorage.setItem('horizon-mode',root.dataset.bsTheme)} catch {}
        };
        setInterval(()=>document.getElementById('hz-clock').textContent=new Date().toISOString().slice(11,16)+' UTC',10000);
        document.querySelectorAll('[data-bs-toggle="popover"]').forEach(el=>new bootstrap.Popover(el));
        window.addEventListener('load',()=>window.cookieconsent?.initialise({
            palette:{popup:{background:'{{ $hz['primary'] }}',text:'#fff'},button:{background:'#fff',text:'{{ $hz['primary'] }}'}}
        }));
    </script>
    @include('horizon-navigation')
    @yield('scripts')
    @if(request()->routeIs('frontend.pireps.create','frontend.pireps.edit'))
        @include('horizon-workflow')
    @endif
    @if($tag = setting('general.google_analytics_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $tag }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json($tag));</script>
    @endif
</body>
</html>
