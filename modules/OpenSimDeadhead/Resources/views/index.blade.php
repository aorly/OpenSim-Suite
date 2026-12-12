@extends('opensimdeadhead::layout')
@section('title','JumpSeat travel')
@section('jumpseat')
@if(!$ready)<section class="jjs-panel"><h2>JumpSeat is being prepared.</h2><p>The airline needs to install the travel ledger before fares can be issued.</p>@if(auth()->user()->hasRole('admin'))<a href="{{ route('opensimdeadhead.admin.index') }}">Open JumpSeat administration</a>@endif</section>@else
<section class="jjs-panel"><h2>Where would you like to go?</h2><p>Current station: <strong>{{ $origin ?: 'not assigned' }}</strong>. @if($pointsCost) {{ $pointsCost }} points per completed journey. @endif Checking a fare costs nothing.</p>
@if(!$policy['enabled'])<p>JumpSeat is currently disabled by the airline.</p>@elseif($blocker)<p class="jjs-blocker">{{ $blocker }}</p>@else
<form method="get" action="{{ route('opensimdeadhead.index') }}" class="jjs-search"><label for="jjs-airport-search">Search city, airport name, IATA or ICAO</label><input type="search" name="q" id="jjs-airport-search" value="{{ $search }}" maxlength="100" required><button type="submit">Find airports</button></form>
<form method="post" action="{{ route('opensimdeadhead.quote') }}" class="jjs-direct">@csrf<label for="jjs-destination">Or enter a destination ICAO</label><input id="jjs-destination" name="destination" value="{{ old('destination',request('destination')) }}" maxlength="12" required placeholder="e.g. LPPT"><button type="submit">Review fare</button></form>
@endif
@if($destinations)<div class="jjs-airports">@forelse($destinations as $airport)<article><div><strong>{{ $airport->id }} {{ $airport->iata ? '/ '.$airport->iata : '' }}</strong><p>{{ $airport->name }} · {{ $airport->display_location }}</p></div>@if(!$blocker&&$policy['enabled'])<form method="post" action="{{ route('opensimdeadhead.quote') }}">@csrf<input type="hidden" name="destination" value="{{ $airport->id }}"><button type="submit">Review fare</button></form>@endif</article>@empty<p>No airports match this search. Try a city, name or airport code.</p>@endforelse</div>{{ $destinations->links('pagination.default') }}@endif</section>
<section class="jjs-panel"><h2>Your travel receipts</h2><p>Only your completed journeys appear here. Quotes do not move your station or charge your account.</p>@include('opensimdeadhead::history'){{ $history->links('pagination.default') }}</section>@endif
@endsection
