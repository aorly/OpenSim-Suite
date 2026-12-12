<aside class="offcanvas-lg offcanvas-start" id="hz-nav" tabindex="-1" aria-label="Pilot menu" data-bs-theme="dark">
    <div class="hz-menu">
        <div class="d-flex align-items-center gap-2">
            <a class="hz-logo" href="{{ url('/') }}"><svg width="35" height="35" viewBox="0 0 36 36" aria-hidden="true"><path fill="var(--sun)" d="M2 23 32 6 19 31 16 21 29 9 12 21Z"/><path fill="white" d="M2 26h12l1 3H2z"/></svg>{{ config('app.name') }}</a>
            <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#hz-nav" aria-label="Close menu"></button>
        </div>
        <nav aria-label="Pilot navigation">
            @php
                $items = auth()->check() ? [
                    'frontend.dashboard.index'=>['grid',__('common.dashboard')],
                    'frontend.flights.index'=>['airplane','Find flights'],
                    'frontend.flights.bids'=>['ticket-perforated',trans_choice('flights.mybid',2)],
                    'frontend.pireps.index'=>['journal-text','Logbook'],
                    'frontend.downloads.index'=>['download',trans_choice('common.download',2)],
                ] : [];
                $items += ['frontend.livemap.index'=>['globe-americas',__('common.livemap')],'frontend.pilots.index'=>['people','Pilots']];
            @endphp
            @foreach($items as $name=>[$icon,$label])
                <a href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif><i class="bi bi-{{ $icon }}"></i>{{ $label }}</a>
            @endforeach
            @guest
                <a href="{{ url('/register') }}"><i class="bi bi-person-plus"></i>@lang('common.register')</a>
            @endguest
            @foreach(auth()->check() ? [false,true] : [false] as $private)
                @foreach($moduleSvc->getFrontendLinks($private) as $link)
                    <a href="{{ url($link['url']) }}" @if(url()->current()===url($link['url'])) aria-current="page" @endif><i class="{{ $link['icon'] ?: 'bi bi-box' }}"></i>{{ $link['title'] }}</a>
                @endforeach
            @endforeach
            @foreach($page_links as $page)
                <a href="{{ $page->url }}" @if($page->new_window) target="_blank" rel="noopener" @endif><i class="bi bi-file-text"></i>{{ $page->name }}</a>
            @endforeach
        </nav>
        <div class="mt-auto">
            @can('access_admin')
                <a href="{{ url('/admin') }}"><i class="bi bi-gear"></i>@lang('common.administration')</a>
            @endcan
            <details><summary><i class="bi bi-translate"></i> {{ $languages[$locale]['display'] ?? $locale }}</summary>
                @foreach($languages as $lang=>$language)
                    <a href="{{ route('frontend.lang.switch',$lang) }}">{{ $language['display'] }}</a>
                @endforeach
            </details>
            @auth<a href="{{ url('/logout') }}"><i class="bi bi-box-arrow-right"></i>@lang('common.logout')</a>@endauth
        </div>
    </div>
</aside>
