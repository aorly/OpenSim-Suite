@extends('app')
@section('title', 'Pilot Points')
@section('css')
@parent
@include('opensimoperations::assets.my-flying')
@include('opensimoperations::assets.points')
@endsection
@section('content')
@include('opensimoperations::pilot-nav')
<main class="jpt-shell">
  @if(session('success'))<p class="jpt-notice" role="status">{{ session('success') }}</p>@endif
  @if($errors->any())<div class="jpt-notice is-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
  <header class="jpt-hero">
    <div><span class="jpt-kicker">Pilot points</span><h1>Earn a record.<br>Use your balance.</h1><p>Your ranking reflects flights and performance. JumpSeat and aircraft transfers use your points balance without reducing your ranking score.</p></div>
    <div class="jpt-hero-scores"><div class="jpt-hero-score"><span>Ranking score · {{ ['month'=>'This month','season'=>'Current season','year'=>'This year','all'=>'All time'][$period] }}</span><strong>{{ number_format($myTotal) }}</strong><small>{{ number_format($allTime) }} career score</small></div><div class="jpt-hero-score jpt-hero-wallet"><span>Points balance</span><strong>{{ number_format($balance) }}</strong><small>{{ number_format($spent) }} used for travel and transfers</small></div></div>
  </header>
  <section class="jpt-panel" aria-labelledby="jpt-leaderboard-title">
    <div class="jpt-section-head"><div><span class="jpt-kicker">The standings</span><h2 id="jpt-leaderboard-title">Pilot leaderboard</h2><p>Ranking score from flights, programmes and recorded performance. Spending points does not change your position.</p></div><div class="jpt-periods" aria-label="Leaderboard period"><a href="{{ route('opensimoperations.points', ['period'=>'month','category'=>$category]) }}" @if($period==='month') aria-current="page" @endif>This month</a><a href="{{ route('opensimoperations.points', ['period'=>'season','category'=>$category]) }}" @if($period==='season') aria-current="page" @endif>Current season</a><a href="{{ route('opensimoperations.points', ['period'=>'year','category'=>$category]) }}" @if($period==='year') aria-current="page" @endif>This year</a><a href="{{ route('opensimoperations.points', ['period'=>'all','category'=>$category]) }}" @if($period==='all') aria-current="page" @endif>All time</a></div></div>
    <div class="jpt-categories" aria-label="Point category">
      @foreach(['all'=>'All activity','flight_time'=>'Flight time','landing'=>'Landing','hard_landing'=>'Hard landing','fuel_efficiency'=>'Fuel','assignment'=>'Assignments','mission'=>'Missions','tour'=>'Tours','event'=>'Events','discovery'=>'Discovery','consistency'=>'Consistency','commitment'=>'Commitments','no_show'=>'No-shows'] as $key=>$label)
      <a href="{{ route('opensimoperations.points', ['period'=>$period,'category'=>$key]) }}" @if($category===$key) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </div>
    <div class="jpt-leaders">
      @forelse($leaders as $leader)
      <div class="jpt-leader {{ $pilot && $leader->id===$pilot->id ? 'is-you' : '' }}"><span class="jpt-rank">{{ $loop->iteration < 10 ? '0' : '' }}{{ $loop->iteration }}</span><div><strong>{{ $leader->name }}</strong><small>{{ number_format($leader->activities) }} point entries{{ $pilot && $leader->id===$pilot->id ? ' · You' : '' }}</small></div><b>{{ number_format($leader->total) }} <span>pts</span></b></div>
      @empty <div class="jpt-empty"><strong>No points in this view yet</strong><p>Try a longer period or explore available flights. New points appear when a flight report is accepted.</p><a href="{{ route('opensimoperations.points', ['period'=>'all','category'=>$category]) }}">View all-time standings <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div>
      @endforelse
    </div>
  </section>
  <section class="jpt-rules" aria-labelledby="jpt-rules-title"><div><h2 id="jpt-rules-title">Ranking score</h2><p>Accepted PIREPs earn flight time, performance and programme points. Charter rewards vary by priority: {{ number_format($rates['charter_low']) }}, {{ number_format($rates['charter_normal']) }} or {{ number_format($rates['charter_urgent']) }} points. Optional flight commitments earn {{ number_format($rates['commitment_bonus']) }} points when filed on time.</p></div><div><strong>Points balance</strong><p>JumpSeat uses {{ number_format($rates['jumpseat_cost']) }} points and aircraft transfers use {{ number_format($rates['aircraft_transfer_cost']) }} from your balance only. A verified hard landing or genuine pledged no-show may reduce both score and balance, with these penalties capped at {{ number_format($rates['penalty_monthly_cap']) }} points per month.</p></div><small>A pledge can be withdrawn before its departure target. A filed report awaits review, and unavailable bookings or aircraft are exempt. The balance can be negative; travel is not blocked by point availability.</small></section>
  <section class="jpt-panel" aria-labelledby="jpt-history-title"><div class="jpt-section-head"><div><span class="jpt-kicker">Your ledger</span><h2 id="jpt-history-title">Recent point activity</h2><p>Flight results and programme awards affect both numbers. Travel and transfers affect your balance only.</p></div></div>
    @if($pilot)<div class="jpt-history">@forelse($history as $entry)<div class="jpt-history-row {{ $entry->points < 0 ? 'is-debit' : '' }}"><span class="jpt-category">{{ str_replace('_',' ', $entry->category) }}</span><div><strong>{{ $entry->label }}</strong><small>{{ \Carbon\Carbon::parse($entry->earned_at)->format('d M Y') }} · {{ in_array($entry->category, ['jumpseat', 'aircraft_transfer'], true) ? 'Balance only' : 'Ranking and balance' }}</small>@if($entry->pirep_id)<a href="{{ route('frontend.pireps.show', [$entry->pirep_id]) }}#headingDebrief">Flight receipt <i class="fas fa-arrow-right" aria-hidden="true"></i></a>@endif
      @if($entry->points < 0)
        @if($appeals->has($entry->award_key))<span class="jpt-appeal-status">Review {{ $appeals->get($entry->award_key)->status }}@if($appeals->get($entry->award_key)->decision_reason) · {{ $appeals->get($entry->award_key)->decision_reason }}@endif</span>
        @else<details class="jpt-appeal"><summary>Request a review</summary><form method="post" action="{{ route('opensimoperations.points.appeal', $entry->id) }}">@csrf<label for="jpt-appeal-{{ $entry->id }}">Explain the operational context or data issue</label><textarea id="jpt-appeal-{{ $entry->id }}" name="reason" minlength="20" maxlength="1000" rows="3" required></textarea><button type="submit">Send to operations</button></form></details>@endif
      @endif</div><b>{{ $entry->points > 0 ? '+' : '−' }}{{ number_format(abs($entry->points)) }}</b></div>@empty<p class="jpt-empty">Your first point activity will appear here.</p>@endforelse</div>@else<p class="jpt-empty">Sign in to see your point history.</p>@endif
  </section>
</main>
@endsection
