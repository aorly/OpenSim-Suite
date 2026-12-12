@extends('app')
@section('title', 'Review aircraft transfer')
@section('css')
@parent
@include('opensimreposition::transfers-css')
@endsection
@section('content')
<main class="jtr jtr--review">
  <header class="jtr-heading"><div><a href="{{ route('opensimreposition.index') }}">Back to aircraft transfers</a><h1>Review your transfer.</h1><p>{{ $pricing['registration'] }} · {{ $quote->origin }} to {{ $quote->destination }}</p></div></header>
  @include('opensimreposition::errors')
  <section class="jtr-panel">
    <div class="jtr-route"><div><span>From</span><strong>{{ $quote->origin }}</strong></div><i class="fas fa-plane" aria-hidden="true"></i><div><span>To your station</span><strong>{{ $quote->destination }}</strong></div></div>
    <dl class="jtr-quote-facts"><div><dt>Aircraft</dt><dd>{{ $pricing['registration'] }}</dd></div><div><dt>Owning airline</dt><dd>{{ optional(optional($aircraft)->subfleet)->airline?->name ?: 'Aircraft no longer available' }}</dd></div><div><dt>Distance</dt><dd>{{ number_format($pricing['distance_nm']) }} nmi</dd></div><div><dt>Price basis</dt><dd>{{ $pricing['basis'] }}</dd></div></dl>
    @if(isset($pricing['samples']))<p class="jtr-footnote">Fuel estimate based on {{ $pricing['samples'] }} accepted subfleet reports. Airport fuel prices use the configured {{ $pricing['fuel_unit'] }} unit.</p>@endif
    <dl class="jtr-quote-facts">
      @foreach($pricing['components'] as $component)<div><dt>{{ $component['label'] }}</dt><dd>{{ number_format($component['amount_minor'] / (10 ** $pricing['precision']), $pricing['precision']) }} {{ $quote->currency }}</dd></div>@endforeach
      <div class="jtr-total"><dt>Total paid from your pilot account</dt><dd>{{ number_format($quote->amount_minor / (10 ** $pricing['precision']), $pricing['precision']) }} {{ $quote->currency }}</dd></div>
    </dl>
    @if($quote->transfer_id)
      <p class="jtr-notice" role="status">This transfer is already complete. Receipt #{{ $quote->transfer_id }}. No further payment is required.</p><a class="jtr-primary" href="{{ route('opensimreposition.index') }}">View transfer history</a>
    @elseif($expired)
      <p class="jtr-notice" role="status">This quote has expired. Request a new one to check the current aircraft and station.</p><a class="jtr-primary" href="{{ route('opensimreposition.index') }}">Request a new quote</a>
    @else
      <p class="jtr-footnote">Valid until {{ \Carbon\Carbon::parse($quote->expires_at, 'UTC')->format('H:i') }} UTC. Availability and your pilot funds will be checked again. Confirming moves the aircraft immediately; it does not file a flight.</p>
      <form method="POST" action="{{ route('opensimreposition.confirm', ['quote' => $quote->id]) }}" class="jtr-confirm">@csrf<label for="jtr-confirmed"><input id="jtr-confirmed" type="checkbox" name="confirmed" value="1" required> I approve this aircraft movement and the payment shown above.</label><div class="jtr-actions"><a class="jtr-secondary" href="{{ route('opensimreposition.index') }}">Keep aircraft where it is</a><button type="submit" class="jtr-primary">Confirm transfer <i class="fas fa-arrow-right" aria-hidden="true"></i></button></div></form>
    @endif
  </section>
</main>
@endsection
