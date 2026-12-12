@extends('app')
@section('title',__('common.login'))
@section('content')
<div class="hz-login">
    <section class="hz-hero">
        @include('horizon-sky')
        <div><span class="hz-eyebrow">{{ config('app.name') }}</span><h1>Pilot sign in</h1></div>
    </section>
    <section class="hz-panel">
        <h2>Welcome back</h2>
        <form method="post" action="{{ url('/login') }}">
            @csrf
            <label for="email" class="form-label">@lang('common.email') @lang('common.or') @lang('common.pilot_id')</label>
            <input id="email" class="form-control mb-3" name="email" autocomplete="username" required value="{{ old('email') }}">
            <label for="password" class="form-label">@lang('auth.password')</label>
            <input id="password" class="form-control mb-3" name="password" type="password" autocomplete="current-password" required>
            @foreach($errors->all() as $error)<p role="alert" class="text-danger">{{ $error }}</p>@endforeach
            <button type="submit" class="btn btn-primary w-100">@lang('common.login')</button>
            @foreach(['discord'=>'Discord','ivao'=>'IVAO','vatsim'=>'VATSIM'] as $provider=>$name)
                @if(config("services.$provider.enabled"))
                    <a class="btn btn-outline-primary w-100 mt-2" href="{{ route('oauth.redirect',['provider'=>$provider]) }}">@lang('auth.loginwith',['provider'=>$name])</a>
                @endif
            @endforeach
        </form>
        <div class="hz-line mt-4"><a href="{{ url('/register') }}">@lang('auth.createaccount')</a><a href="{{ url('/password/reset') }}">@lang('auth.forgotpassword')?</a></div>
    </section>
</div>
@endsection
