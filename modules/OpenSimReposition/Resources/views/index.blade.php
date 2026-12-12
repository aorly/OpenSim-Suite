@extends('app')
@section('title', 'Aircraft transfers')
@section('css')
@parent
@include('opensimreposition::transfers-css')
@endsection
@section('content')
<main class="jtr">
  <header class="jtr-heading"><div><a href="{{ url('/dashboard') }}#pilot-services">Back to your dashboard</a><h1>Bring the aircraft to you.</h1><p>Find an available tail, review its positioning cost, then confirm the transfer.</p></div><div class="jtr-station"><span>Your destination station</span><strong>{{ $destination ?: 'Not assigned' }}</strong></div></header>
  @include('opensimreposition::errors')
  @if(!$ready)
    <section class="jtr-panel"><h2>Aircraft transfers are being prepared.</h2><p>An administrator needs to install the transfer ledger before this service can accept requests.</p><a href="{{ url('/admin/opensim-transfers') }}">Administration setup</a></section>
  @else
    @if(!$policy['enabled'])<p class="jtr-notice" role="status">Aircraft transfers are currently disabled by the airline.</p>@endif
    <section class="jtr-panel" aria-labelledby="jtr-available-title">
      <div class="jtr-section-heading"><div><h2 id="jtr-available-title">Choose an aircraft.</h2><p>Available aircraft appear first. Eligibility is checked again when you confirm.</p></div><form method="GET" action="{{ route('opensimreposition.index') }}" class="jtr-search"><label for="jtr-aircraft-search">Find a tail, type or airport</label><div><input id="jtr-aircraft-search" name="q" value="{{ $search }}" maxlength="60" type="search" placeholder="CS-TBL, A320, LPPT"><button type="submit" class="jtr-secondary">Search</button></div></form></div>
      <div class="jtr-table-scroll"><table><thead><tr><th scope="col">Aircraft</th><th scope="col">Current station</th><th scope="col">Owner</th><th scope="col">Availability</th><th scope="col"><span class="visually-hidden">Transfer action</span></th></tr></thead><tbody>
        @forelse($aircraft as $item)
          <tr><th scope="row">{{ $item->registration }}<span>{{ $item->icao }} · {{ optional($item->subfleet)->name }}</span></th><td><strong>{{ $item->airport_id }}</strong><span>{{ optional($item->airport)->name }}</span></td><td>{{ optional(optional($item->subfleet)->airline)->name }}</td><td class="jtr-availability">{{ $item->transfer_blocker ?: 'Active, parked and available' }}</td><td>
            @if(!$item->transfer_blocker && $policy['enabled'])
              <form method="POST" action="{{ route('opensimreposition.quote') }}">@csrf<input type="hidden" name="aircraft_id" value="{{ $item->id }}"><button type="submit" class="jtr-primary" aria-label="Request a transfer quote for {{ $item->registration }}">Get quote <i class="fas fa-arrow-right" aria-hidden="true"></i></button></form>
            @else<span class="jtr-muted">Unavailable</span>@endif
          </td></tr>
        @empty<tr><td colspan="5" class="jtr-empty">No eligible aircraft match this selection. Try another tail or airport, or check your rank and type-rating access.</td></tr>@endforelse
      </tbody></table></div>
      {{ $aircraft->links('pagination.default') }}
      <p class="jtr-footnote">Transfers move an aircraft to {{ $destination ?: 'your station' }} without recording a flight. Your pilot account pays the owning airline. Booked aircraft, unfiled flight plans, active flights and maintenance prevent transfer.</p>
    </section>
    <section class="jtr-panel" aria-labelledby="jtr-history-title"><div class="jtr-section-heading"><div><h2 id="jtr-history-title">Your transfer history.</h2><p>Completed movements and the amount charged to your pilot account.</p></div></div><div class="jtr-table-scroll"><table><thead><tr><th scope="col">Receipt</th><th scope="col">Aircraft</th><th scope="col">Movement</th><th scope="col">Paid</th><th scope="col">Completed UTC</th></tr></thead><tbody>
      @forelse($history as $transfer)
      <tr><th scope="row">#{{ $transfer->id }}</th><td>{{ $transfer->registration }}</td><td>{{ $transfer->origin }} <span class="jtr-inline" aria-hidden="true">→</span> {{ $transfer->destination }}</td><td class="jtr-amount">{{ number_format($transfer->amount_minor / (10 ** ($transfer->pricing['precision'] ?? 2)), $transfer->pricing['precision'] ?? 2) }} {{ $transfer->currency }}</td><td>{{ $transfer->completed_at->utc()->format('d M Y H:i') }}</td></tr>
      @empty<tr><td colspan="5" class="jtr-empty">Your completed aircraft transfers will appear here.</td></tr>@endforelse
    </tbody></table></div>{{ $history->links('pagination.default') }}</section>
  @endif
</main>
@endsection
