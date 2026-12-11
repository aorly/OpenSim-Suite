<p>New assignments expire in 24 hours. Cancelling the booking also frees its stands.</p>
@forelse($bids as $bid)
@php($pair = $assignments->get($bid->flight_id))
<form method="post" class="mb-3" action="{{ route('standplan.store') }}">
@csrf
<input type="hidden" name="bid" value="{{ $bid->id }}">
<strong>{{ $bid->flight->flight_number }} · {{ $bid->flight->dpt_airport_id }} {{ $pair?->dpt_gate_text }} → {{ $bid->flight->arr_airport_id }} {{ $pair?->arr_gate_text }}</strong>
{{ $bid->aircraft?->registration ?? 'Unrestricted gates only' }}
@if(!$pair)
<button name="action" value="assign" class="btn btn-primary">Assign gates</button>
@elseif($pair->status === 'assigned')
<button name="action" value="release" class="btn btn-secondary">Release gates</button>
@endif
@if(\Illuminate\Support\Facades\Route::has('loadsheet.index'))<a href="{{ route('loadsheet.index',['bid'=>$bid->id]) }}">Plan load</a>@endif
</form>
@empty
<p>Book a flight to request gates.</p>
@endforelse
