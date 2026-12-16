@extends('app')
@section('title',trans_choice('common.pilot',2))
@section('content')
<style>
@verbatim
.hz-directory {margin-top:24px}
.hz-directory .hz-filter {min-height:44px;margin:0}
.hz-directory .hz-filter input {width:clamp(170px,25vw,320px)}
.hz-directory h1 {margin:0}
.hz-directory .hz-line {align-items:end}
.hz-directory nav.hz-order {display:flex;align-items:center;gap:12px 20px;flex-wrap:wrap;font-size:14px;padding-block:12px;border-block:1px solid var(--wire);margin-bottom:20px}
.hz-roster {display:grid;grid-template-columns:repeat(auto-fill,minmax(min(290px,100%),1fr));gap:16px;margin-bottom:16px}
.hz-roster header {display:flex;align-items:center;gap:14px}
.hz-roster header>div {min-width:0}
.hz-roster .hz-portrait {flex:none;position:relative;display:grid;place-items:center;background:var(--mist);color:var(--link);width:52px;height:52px;border-radius:50%;font-weight:700;font-size:18px;overflow:hidden}
.hz-portrait img {position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.hz-roster h2 {font-size:20px;margin:3px 0}
.hz .hz-roster h2 a {color:var(--ink)}
.hz-roster .hz-kicker {margin:0}
.hz-roster dl {display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;border-top:1px dashed var(--wire);margin:18px 0 0;padding-top:14px}
.hz-roster dt {font-size:13px;font-weight:500;color:var(--quiet)}
.hz-roster dd {margin:3px 0 0;font-weight:650}
@endverbatim
</style>
<section class="hz-directory">
    <div class="hz-line">
        <div><span class="hz-kicker">Crew directory · {{ number_format($users->total()) }}</span>
            <h1>{{ trans_choice('common.pilot',2) }}</h1>
        </div>
        @include('horizon-filter',['hint'=>'Filter pilots on this page'])
    </div>
    <nav class="hz-order" aria-label="Sort pilots">
        <span class="hz-sub">Sort by</span>
        @sortablelink('id','ID')
        @sortablelink('name',__('common.name'))
        @sortablelink('airline_id',__('common.airline'))
        @sortablelink('curr_airport_id',__('user.location'))
        @sortablelink('flights',trans_choice('common.flight',2))
        @sortablelink('flight_time',trans_choice('common.hour',2))
    </nav>
    <div id="hz-results" class="hz-roster">
        @forelse($users as $member)
            @php($initials=collect(explode(' ',trim($member->name_private)))->filter()->take(2)->map(fn($part)=>mb_strtoupper(mb_substr($part,0,1)))->join(''))
            <article class="hz-panel" data-pilot>
                <header>
                    <span class="hz-portrait" aria-hidden="true">
                        {{ $initials ?: '—' }}
                        @if($member->avatar?->url)<img loading="lazy" src="{{ $member->avatar->url }}" alt="" onerror="this.remove()">@endif
                    </span>
                    <div>
                        <span class="hz-kicker">{{ $member->ident }} · {{ $member->airline?->icao }}</span>
                        <h2><a href="{{ route('frontend.users.show.public',$member->id) }}">{{ $member->name_private }}</a>
                            @if(filled($member->country))
                                <span class="fi fi-{{ strtolower($member->country) }} fs-6" title="{{ $country->alpha2($member->country)['name'] }}"></span>
                            @endif
                        </h2>
                        <span class="hz-sub">{{ $member->rank?->name }}</span>
                    </div>
                </header>
                <dl>
                    <div><dt>@lang('user.location')</dt><dd>{{ $member->curr_airport_id ?: '—' }}</dd></div>
                    <div><dt>{{ trans_choice('common.flight',2) }}</dt><dd>{{ number_format($member->flights) }}</dd></div>
                    <div><dt>{{ trans_choice('common.hour',2) }}</dt><dd>@minutestotime($member->flight_time)</dd></div>
                </dl>
            </article>
        @empty
            <p>No pilots to display.</p>
        @endforelse
    </div>
    {{ $users->withQueryString()->links('pagination.bootstrap-5') }}
</section>
@endsection
