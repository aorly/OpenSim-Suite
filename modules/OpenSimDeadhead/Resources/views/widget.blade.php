@once
@include('opensimdeadhead::jumpseat-css')
@include('opensimdeadhead::jumpseat-js')
@endonce
@php
  $jsPilot=auth()->user();$jsReady=app(\Modules\OpenSimDeadhead\Services\JumpseatSchema::class)->ready();
  $jsBlocker=$jsPilot?app(\Modules\OpenSimDeadhead\Services\JumpseatEligibility::class)->reason($jsPilot):'Sign in to travel.';
  $jsPolicy=$jsReady?app(\Modules\OpenSimDeadhead\Services\JumpseatSchema::class)->policy():null;
  $jsDestination=$jumpseatDestination??null;$jsId='jjs-'.\Illuminate\Support\Str::random(8);
@endphp
<section class="jjs-widget" aria-label="JumpSeat travel"><header><h3>JumpSeat travel</h3><span>From {{ $jsPilot->curr_airport_id ?: $jsPilot->home_airport_id ?: 'unassigned' }}</span></header>
@if(!$jsReady)<p>JumpSeat is being prepared by the airline.</p>@elseif(!$jsPolicy['enabled'])<p>JumpSeat travel is currently disabled by the airline.</p>@elseif($jsBlocker)<p class="jjs-blocker">{{ $jsBlocker }}</p>@else
<p>Travel as a passenger. Review your fare and points cost before confirming.</p>
<form method="post" action="{{ route('opensimdeadhead.quote') }}">@csrf
@if($jsDestination)<p>Destination: <strong>{{ $jsDestination }}</strong></p><input type="hidden" name="destination" value="{{ $jsDestination }}">@else<label for="{{ $jsId }}">Destination airport</label><select id="{{ $jsId }}" name="destination" data-jjs-select data-airports-url="{{ route('opensimdeadhead.airports') }}" required><option value="">Search city, airport, IATA or ICAO</option></select>@endif
<button type="submit">Review JumpSeat fare <i class="fas fa-arrow-right" aria-hidden="true"></i></button></form>@endif
<a class="jjs-history" href="{{ route('opensimdeadhead.index') }}">Airport search &amp; travel history <i class="fas fa-arrow-right" aria-hidden="true"></i></a></section>
