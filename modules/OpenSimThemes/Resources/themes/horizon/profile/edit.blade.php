@extends('app')
@section('title',__('profile.editprofile'))
@section('content')
    @include('flash::message')
    <div class="hz-line">
        <h1>@lang('profile.edityourprofile')</h1>
        <a href="{{ route('frontend.profile.index') }}">View profile →</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-8">
            <form method="post" action="{{ route('frontend.profile.update',$user->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                @include('profile.fields')
            </form>
        </div>
        @if(auth()->id()===$user->id)
            <aside class="col-lg-4 hz-account">
                <section class="hz-panel mb-3">
                    <h2>@lang('profile.your-profile')</h2>
                    <p>{{ $user->email }} · {{ $user->timezone }}</p>
                    <p>@lang('profile.opt-in') · {{ $user->opt_in ? __('common.yes') : __('common.no') }}</p>
                    @foreach($userFields as $field)
                        @unless($field->private)
                            <p>{{ $field->name }} · {{ $field->value ?? '—' }}</p>
                        @endunless
                    @endforeach
                    @foreach(['discord'=>'Discord','ivao'=>'IVAO','vatsim'=>'VATSIM'] as $provider=>$label)
                        @if(config("services.$provider.enabled"))
                            @php($networkId=$user->{$provider.'_id'})
                            <p>{{ $label }} · {{ $networkId ?: 'Unlinked' }}
                                <a href="{{ route($networkId?'oauth.logout':'oauth.redirect',['provider'=>$provider]) }}">{{ $networkId?'Unlink':'Connect' }} {{ $label }}</a>
                            </p>
                        @endif
                    @endforeach
                </section>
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
