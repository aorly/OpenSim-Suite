@extends('admin.app')
@section('title', 'Aircraft Transfers')
@section('content')
@include('opensimreposition::transfers-css')
<div class="content jtr jtr--admin">
  <header class="jtr-heading"><div><h1>Aircraft transfers.</h1><p>Set the positioning policy and review completed movements, payment references and points processing.</p></div><a class="jtr-secondary" href="{{ route('opensimreposition.index') }}">Open pilot page</a></header>
  @include('opensimreposition::errors')
  @if(!$ready)
    <section class="jtr-panel"><h2>Install the transfer ledger.</h2><p>Create the module’s settings, short-lived quotes and completed-transfer tables. Existing aircraft and finance records are preserved.</p><form method="POST" action="{{ route('opensimreposition.admin.install') }}">@csrf<button type="submit" class="jtr-primary">Install Aircraft Transfers</button></form></section>
  @else
    <section class="jtr-panel"><h2>Positioning policy.</h2><form method="POST" action="{{ route('opensimreposition.admin.settings') }}">@csrf
      <label class="jtr-check" for="jtr-enabled"><input id="jtr-enabled" name="enabled" type="checkbox" value="1" @checked($policy['enabled'])> Allow pilots to request aircraft transfers</label>
      <div class="jtr-fields"><div><label for="jtr-mode">Pricing method</label><select id="jtr-mode" name="pricing_mode"><option value="auto" @selected($policy['pricing_mode'] === 'auto')>Recorded fuel use + airport costs</option><option value="fixed" @selected($policy['pricing_mode'] === 'fixed')>Fixed transfer tariff</option><option value="free" @selected($policy['pricing_mode'] === 'free')>Free positioning</option></select></div>
      <div><label for="jtr-fixed">Fixed tariff · {{ setting('units.currency') }}</label><input id="jtr-fixed" name="fixed_amount" type="number" min="0" max="100000000" step="0.01" value="{{ old('fixed_amount', $policy['fixed_amount_minor'] / (10 ** (new \App\Support\Money(0))->getPrecision())) }}"></div>
      <div><label for="jtr-fee">Automatic-pricing service fee · {{ setting('units.currency') }}</label><input id="jtr-fee" name="service_fee" type="number" min="0" max="100000000" step="0.01" value="{{ old('service_fee', $policy['service_fee_minor'] / (10 ** (new \App\Support\Money(0))->getPrecision())) }}"></div></div>
      <p class="jtr-footnote">Automatic pricing needs accepted subfleet reports with fuel and distance, plus a configured fuel price. It never invents a random fuel-burn figure. Fixed pricing uses only the fixed tariff. Quotes last five minutes; changing this policy invalidates unconfirmed quotes.</p><button type="submit" class="jtr-primary">Save policy</button>
    </form></section>
    <section class="jtr-panel"><div class="jtr-section-heading"><div><h2>Transfer ledger.</h2>@if(app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->resolve('pilot.points'))<p>{{ $pendingPoints }} completed transfers awaiting points reconciliation. Pending items retry through the hourly scheduler.</p></div><form method="POST" action="{{ route('opensimreposition.admin.retry-points') }}">@csrf<button type="submit" class="jtr-secondary">Retry pending points</button></form>@else<p>Points integration is off.</p></div>@endif</div>
    <div class="jtr-table-scroll"><table><thead><tr><th scope="col">Receipt / pilot</th><th scope="col">Aircraft / movement</th><th scope="col">Amount</th><th scope="col">Completed UTC</th><th scope="col">Audit references</th></tr></thead><tbody>
      @forelse($transfers as $transfer)<tr><th scope="row">#{{ $transfer->id }}<span>{{ optional($transfer->pilot)->name_private ?: 'Pilot unavailable' }}</span></th><td>{{ $transfer->registration }}<span>{{ $transfer->origin }} → {{ $transfer->destination }}</span></td><td class="jtr-amount">{{ number_format($transfer->amount_minor / (10 ** ($transfer->pricing['precision'] ?? 2)), $transfer->pricing['precision'] ?? 2) }} {{ $transfer->currency }}</td><td>{{ $transfer->completed_at->utc()->format('d M Y H:i') }}</td><td><details><summary>{{ $transfer->points_synced_at ? 'Recorded · points synced' : (app(\Modules\OpenSimCore\Services\CapabilityRegistry::class)->resolve('pilot.points') ? 'Recorded · points pending' : 'Recorded') }}</summary><dl class="jtr-audit"><dt>Quote</dt><dd>{{ $transfer->quote_id }}</dd><dt>Pilot debit</dt><dd>{{ $transfer->debit_id ?: 'No charge' }}</dd><dt>Airline credit</dt><dd>{{ $transfer->credit_id ?: 'No charge' }}</dd><dt>Points event</dt><dd>{{ $transfer->points_event_id }}</dd></dl></details></td></tr>
      @empty<tr><td class="jtr-empty" colspan="5">Completed transfers will appear here with their linked finance and points records.</td></tr>@endforelse
    </tbody></table></div>{{ $transfers->links('pagination.default') }}</section>
  @endif
</div>
@endsection
