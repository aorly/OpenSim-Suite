@extends('app')
@section('title',__('profile.editprofile'))
@section('content')
    @include('flash::message')
    <style>
    @verbatim
    .hz-profile-form,.hz-inputs {display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}
    .hz-profile-form .hz-inputs {grid-template-columns:repeat(auto-fit,minmax(min(285px,100%),1fr))}
    .hz-profile-form label,.hz-profile-form summary {font-weight:600;margin-bottom:6px}
    .hz-profile-form .hz-share {display:flex;align-items:center;gap:8px;font-size:13px;font-weight:500;margin:10px 0 0}
    .hz-profile-form input[type=checkbox] {accent-color:var(--action)}
    .hz-profile-form :is(.ts-control,.form-control,.form-select:not(.ts-wrapper)) {min-height:44px;align-items:center;border-radius:min(11px,var(--curve))}
    .hz-profile-form .ts-control {display:flex;padding-inline:12px}
    .hz-profile-form .ts-wrapper {min-width:0}
    .hz-profile-form .ts-control .item {white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
    .hz-account .hz-profile-identity {background:var(--night);color:white}
    .hz-account .hz-profile-identity strong {display:block;font-size:24px;margin-block:6px}
    .hz-account .hz-profile-identity small {color:var(--sun);font-weight:700}
    @endverbatim
    </style>
    <div class="hz-line">
        <h1>@lang('profile.edityourprofile')</h1>
        <a href="{{ route('frontend.profile.index') }}">View profile →</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-8">
            <form class="hz-profile-form" method="post" action="{{ route('frontend.profile.update',$user->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                @include('profile.fields')
            </form>
        </div>
        @if(auth()->id()===$user->id)
            <aside class="col-lg-4 hz-account">
                <section class="hz-panel mb-3 hz-profile-identity">
                    <small>{{ $user->ident }}</small>
                    <strong>{{ $user->name_private }}</strong>
                    {{ $user->rank?->name }} · {{ $user->curr_airport_id ?: $user->home_airport_id }}
                </section>
                <div>
                    @foreach(['discord'=>'Discord','ivao'=>'IVAO','vatsim'=>'VATSIM'] as $provider=>$label)
                        @if(config("services.$provider.enabled"))
                            @php($networkId=$user->{$provider.'_id'})
                            <p>{{ $label }} · {{ $networkId ?: 'Unlinked' }}
                                <a href="{{ route($networkId?'oauth.logout':'oauth.redirect',['provider'=>$provider]) }}">{{ $networkId?'Unlink':'Connect' }} {{ $label }}</a>
                            </p>
                        @endif
                    @endforeach
                </div>
                <section class="hz-panel">
                    <h2>ACARS</h2>
                    @if(($acars??false)===true)
                        <a href="{{ route('frontend.profile.acars') }}">Download configuration</a>
                        <p class="hz-sub">Save in My Documents/vmsacars/profiles</p>
                    @endif
                    <details>
                        <summary>@lang('profile.apikey')</summary>
                        <p class="hz-sub">@lang('profile.dontshare')</p>
                        <details><summary>@lang('profile.apikey-show')</summary><code>{{ $user->api_key }}</code></details>
                        <form class="mt-3" method="post" action="{{ route('frontend.profile.regen_apikey') }}" onsubmit="return confirm('Replace your API key? Connected apps will need the new key.')">
                            @csrf
                            <button class="btn btn-outline-danger">@lang('profile.newapikey')</button>
                        </form>
                    </details>
                </section>
            </aside>
        @endif
    </div>
@endsection
@section('scripts')
    @include('scripts.airport_search')
    <script>
    document.addEventListener('DOMContentLoaded',()=>{
        for(const element of document.querySelectorAll('#airline_id,#home_airport_id,#country,#timezone')){
            if(element.tagName==='SELECT' && !element.tomselect)new TomSelect(element,{create:false});
        }
    });
    </script>
@endsection
