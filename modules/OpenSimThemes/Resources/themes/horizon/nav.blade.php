<aside class="offcanvas-lg offcanvas-start" id="hz-nav" tabindex="-1" aria-label="Pilot menu" data-bs-theme="dark">
    <div class="hz-menu">
        <div class="d-flex align-items-center gap-2">
            <a aria-label="{{ $hzBrand }}" class="hz-logo" href="{{ url('/') }}">@if($hzNav['logo'])
                <img src="{{ $hzNav['logo'] }}" alt="{{ $hzNav['logoOnly'] ? $hzBrand : '' }}">
            @else
                <svg width="35" height="35" viewBox="0 0 36 36" aria-hidden="true"><path fill="var(--sun)" d="M2 23 32 6 19 31 16 21 29 9 12 21Z"/><path fill="white" d="M2 26h12l1 3H2z"/></svg>
            @endif
            @unless($hzNav['logoOnly'])<span>{{ $hzBrand }}</span>@endunless
            </a>
            <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#hz-nav" aria-label="Close menu"></button>
        </div>
        <nav aria-label="Pilot navigation">
            @include('horizon-links',['editing'=>false])
        </nav>
        <details id="hz-more" hidden>
            <summary>More <i class="bi bi-chevron-down"></i></summary>
            <div class="hz-drop"></div>
        </details>
        @guest
            @unless(request()->is('login'))<a class="hz-signin d-none d-lg-flex" href="{{ url('/login') }}">@lang('common.login')</a>@endunless
        @endguest
        <details id="hz-tools" class="mt-auto" open>
            <summary aria-label="Account">@auth<b class="hz-avatar">{{ mb_strtoupper($hzInitials) }}</b>@else<i class="bi bi-person-circle"></i>@endauth<span>Account</span><i class="bi bi-chevron-down"></i></summary>
            <div class="hz-drop">
            @auth
                <a class="hz-profile-link" href="{{ route('frontend.profile.index') }}">
                    <b class="hz-avatar">{{ mb_strtoupper($hzInitials) }}</b>
                    <span><strong>{{ $hzPilot->name_private }}</strong><small>{{ $hzPilot->pilot_id }} · @lang('common.profile')</small></span>
                </a>
            @else
                <a class="hz-login-link" href="{{ url('/login') }}"><i class="bi bi-box-arrow-in-right"></i>@lang('common.login')</a>
            @endauth
            @can('access_admin')
                <a href="{{ url('/admin') }}"><i class="bi bi-gear"></i>@lang('common.administration')</a>
            @endcan
            <details><summary><i class="bi bi-translate"></i> {{ $languages[$locale]['display'] ?? $locale }} <i class="bi bi-chevron-down ms-auto"></i></summary>
                @foreach($languages as $lang=>$language)
                    <a href="{{ route('frontend.lang.switch',$lang) }}">{{ $language['display'] }}</a>
                @endforeach
            </details>
            @auth<a href="{{ url('/logout') }}"><i class="bi bi-box-arrow-right"></i>@lang('common.logout')</a>@endauth
            </div>
        </details>
    </div>
</aside>
