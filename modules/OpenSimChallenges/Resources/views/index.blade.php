@extends('app')
@section('title','Events and challenges')
@section('content')
<style>
.tours{--base:var(--paper,#fff);--soft:var(--sky,#eef4fb);--stroke:var(--wire,#dbe4ed);--copy:var(--ink,#142b4d);--muted:var(--quiet,#52647b);--blue:var(--link,#1756c5);color:var(--copy);padding:12px 0 32px}
.tours .tc-line{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.tours h1{font-size:clamp(29px,3vw,44px);font-weight:730;letter-spacing:-.05em;margin:8px 0}
.tours nav.tc-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0 24px}
.tours .tc-tabs a{display:inline-flex;align-items:center;gap:9px;min-height:44px;background:var(--base);padding:9px 16px;border-radius:32px;color:var(--copy)!important;font-size:14px;font-weight:600}
.tours .tc-tabs a[aria-current]{background:var(--night,#142b4d);color:white!important}
.tours .tc-tabs small{font-size:12px;opacity:.82}
.tours .tc-pass{background:var(--base);border-radius:var(--curve,20px);overflow:hidden;margin:0 0 24px;box-shadow:0 8px 26px #152c4b0a;scroll-margin-top:94px;overflow-wrap:anywhere}
.tours .tc-pair{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr)}
.tours .tc-cover,.tours .tc-info{padding:clamp(22px,3vw,38px);min-width:0;display:flex;flex-direction:column;justify-content:space-between;gap:22px}
.tours .tc-cover{position:relative;isolation:isolate;min-height:300px;background:#1f4570;color:white}
.tour-art,.tour-art>*{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.tour-art{background:linear-gradient(165deg,#234973,#77a0bc 31%,#f7b17e 58%,#304565);z-index:-2}
.tc-cover:after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(0deg,#071931f5,transparent 71%),linear-gradient(100deg,#081e3dc9,transparent 72%)}
.tours .tc-cover h2{color:white;font-weight:730;font-size:clamp(28px,3.2vw,50px);letter-spacing:-.045em;line-height:1.04;margin:0 0 14px}
.tours .tc-code,.tours .tc-caption{font-size:12px;letter-spacing:.1em;text-transform:uppercase;font-weight:700}
.tours .tc-code{background:#0b213de6;color:white;border-radius:8px;padding:8px 12px}
.tours .tc-caption{color:var(--muted)}
.tours .tc-dates{font-size:14px;line-height:1.65;color:#f1f6ff}
.tours .tc-state{font-size:13px;font-weight:650;color:var(--blue)}
.tours .tc-sector{display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:clamp(25px,2.7vw,41px);font-weight:720;letter-spacing:-.04em;line-height:1.2}
.tours .tc-sector svg{width:26%;flex:1;min-width:30px;color:var(--blue)}
.tours .tc-body{color:var(--muted);font-size:14px}
.tours .tc-info progress{width:100%;height:9px;accent-color:var(--action,#1756c5)}
.tours .tc-info form{margin:0}
.tours .tc-info .btn{min-height:44px;display:inline-flex;align-items:center}
.tours summary{padding:16px 0;cursor:pointer;font-weight:650;color:var(--blue)}
.tours .tc-itinerary{border-top:1px solid var(--stroke);padding-inline:clamp(20px,3vw,38px)}
.tours .tc-itinerary ol{list-style:none;padding:0;margin:0 0 20px}
.tours .tc-itinerary li{display:flex;align-items:flex-start;gap:16px;padding:16px 0;border-top:1px solid var(--stroke)}
.tours .tc-num{border-radius:12px;min-width:40px;height:40px;display:grid;place-items:center;background:var(--soft);color:var(--blue);font-weight:700}
.tours .tc-num.next{background:var(--night,#142b4d);color:white}
.tours .tc-itinerary li>div{flex:1;min-width:0}
.tours .tc-info h3{margin:0;font-size:26px}
.tours .tc-empty{background:var(--base);padding:30px;margin-bottom:20px;border-radius:var(--curve,18px)}
@media(max-width:850px){.tours .tc-pair{grid-template-columns:minmax(0,1fr)}.tours .tc-cover{min-height:225px}.tours .tc-tabs a{font-size:13px;padding:8px 12px}}
</style>
<div class="tours">
<header class="tc-line"><h1>Events &amp; challenges</h1>
@if(auth()->user()->hasRole('admin'))<a href="{{ route('opensimchallenges.admin.index') }}">Manage challenges ↗</a>@endif
</header>
<nav class="tc-tabs" aria-label="Challenge views">
@foreach(['all'=>'All events','mine'=>'Joined','upcoming'=>'Upcoming'] as $filter=>$text)
<a href="{{ route('opensimchallenges.index',['view'=>$filter]) }}" @if($tab===$filter) aria-current="page" @endif>{{ $text }} <small>{{ $counts[$filter] }}</small></a>
@endforeach
</nav>
@if(session('status'))<div role="status" class="alert alert-info">{{ session('status') }}</div>@endif
@if(isset($errors) && $errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
@forelse($events as $event)
@php
    $entry=$entries->get($event->id);
    $itinerary=$legs->get($event->id,collect());
    $completed=(int)($entry->legs_completed_count??0);
    $next=$itinerary->get($completed);
    $start=\Carbon\Carbon::parse($event->start_date,'UTC');
    $end=\Carbon\Carbon::parse($event->end_date,'UTC');
    $future=$start->gt($now);
    $finished=$entry?->status==='completed';
    $format=['tour'=>'Tour','group_flight'=>'Group flight','target_hours'=>'Hour challenge','target_flights'=>'Flight challenge'][$event->type]??'Event';
@endphp
<article class="tc-pass" id="challenge-{{ $event->id }}">
<div class="tc-pair">
    <div class="tc-cover">
        @include('opensimchallenges::cover')
        <div class="tc-line"><span class="tc-code">{{ $event->route_code }} · {{ $format }}</span>
            @if($event->badge_image_url)<img src="{{ $event->badge_image_url }}" alt="" width="50" height="50" style="object-fit:contain" referrerpolicy="no-referrer">@endif
        </div>
        <div><h2>{{ $event->title }}</h2>
            <div class="tc-dates">{{ $start->format('d M Y · H:i') }} — {{ $end->format('d M Y · H:i') }} UTC</div>
        </div>
    </div>
    <div class="tc-info">
        <div class="tc-line"><span class="tc-caption">{{ $itinerary->count() ? ($itinerary->count().' '.\Illuminate\Support\Str::plural('leg',$itinerary->count())) : 'Flight target' }}</span>
            <span class="tc-state">{{ $finished?'Completed':($future?'Starts '.$start->format('d M · H:i').' UTC':'Open now') }}</span>
        </div>
        @if($itinerary->isNotEmpty())
            @php($sector=$next??$itinerary->last())
            <div><div class="tc-body">{{ $finished?'Final leg':($entry?'Next leg · '.$sector->leg_number:($itinerary->count()>1?'First leg':'Route')) }} @if($sector->title) · {{ $sector->title }}@endif</div>
                <div class="tc-sector">{{ $sector->dpt_airport_id }}
                    <svg viewBox="0 0 180 32" aria-hidden="true"><path d="M3 16H72M108 16H177" stroke="currentColor" stroke-dasharray="4 4"/><path fill="currentColor" d="M104 16Q104 14 99 14H94L85 3H82L86 14H80L77 10H75L77 16L75 22H77L80 18H86L82 29H85L94 18H99Q104 18 104 16"/></svg>
                    {{ $sector->arr_airport_id }}</div>
            </div>
        @else
            <h3>{{ $event->target_value }} {{ $event->type==='target_hours'?'flight hours':'flights' }}</h3>
        @endif
        @if($event->description)<div class="tc-body" style="white-space:pre-line">{{ $event->description }}</div>@endif
        @if($entry)
            <div><div class="tc-line tc-body"><span>{{ $itinerary->count()?$completed.' of '.$itinerary->count().' legs complete':'Your progress' }}</span><strong>{{ $entry->progress_percent }}%</strong></div>
            <progress value="{{ $entry->progress_percent }}" max="100" aria-label="Challenge progress"></progress></div>
        @endif
        <div class="tc-line">
            @if($entry && !$future && !$finished && $next && app('router')->has('opensimdispatch.index'))
                <a class="btn btn-primary" href="{{ route('opensimdispatch.index',['dpt_airport_id'=>$next->dpt_airport_id,'arr_airport_id'=>$next->arr_airport_id]) }}">Plan next leg →</a>
            @elseif($entry && !$future && !$finished && !$next)
                <a class="btn btn-primary" href="{{ route('frontend.flights.index') }}">Find flights →</a>
            @endif
            <form method="post" action="{{ route('opensimchallenges.submit') }}">@csrf
                <button class="btn {{ $entry?'btn-outline-primary':'btn-primary' }}" name="event" value="{{ $event->id }}">{{ $entry?'Refresh progress':($event->type==='tour'?'Join tour →':'Join challenge →') }}</button>
            </form>
            @if(!$entry)<span class="tc-body">Ends {{ $end->format('d M · H:i') }} UTC</span>@endif
        </div>
    </div>
</div>
@if($itinerary->isNotEmpty())
<details class="tc-itinerary"><summary>Flight itinerary · {{ $itinerary->count() }} {{ \Illuminate\Support\Str::plural('leg',$itinerary->count()) }}</summary>
<ol>
@foreach($itinerary as $leg)
<li><span class="tc-num {{ $next===$leg?'next':'' }}">{{ str_pad($leg->leg_number,2,'0',STR_PAD_LEFT) }}</span>
<div><div class="tc-line"><strong>{{ $leg->dpt_airport_id }} → {{ $leg->arr_airport_id }} @if($leg->title) · {{ $leg->title }}@endif</strong>
<span class="tc-state">{{ $leg->leg_number<=$completed?'Completed':($entry && $next===$leg?'Next leg':'') }}</span></div>
<div class="tc-body">@if($leg->distance){{ $leg->distance }} NM @endif @if($leg->flight_time){{ intdiv($leg->flight_time,60) }}h {{ $leg->flight_time%60 }}m @endif</div>
@if($leg->route)<div>{{ $leg->route }}</div>@endif
@if($leg->notes)<div class="tc-body" style="white-space:pre-wrap">{{ $leg->notes }}</div>@endif</div></li>
@endforeach
</ol></details>
@endif
</article>
@empty
<section class="tc-empty"><h2>{{ $tab==='mine'?'No current registrations':($tab==='upcoming'?'No upcoming events':'No open challenges') }}</h2>
@if($tab!=='all')<a href="{{ route('opensimchallenges.index') }}">Browse all events →</a>
@else<a href="{{ route('frontend.flights.index') }}">Find a flight →</a>@endif</section>
@endforelse
{{ $events->links() }}
<p class="tc-body">Fly legs in order. Only accepted reports submitted after joining and within the event window count.</p>
</div>
@endsection
