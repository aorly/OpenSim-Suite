@once
@include('opensimreposition::transfers-css')
@include('opensimreposition::transfer-widget-js')
@endonce
@php
  extract(app(\Modules\OpenSimReposition\Services\TransferWidgetData::class)->forPilot(auth()->user()), EXTR_OVERWRITE);
  $transferWidgetId = 'jtr-choice-'.\Illuminate\Support\Str::random(8);
@endphp
<section class="jtr-widget" aria-label="Aircraft transfers">
  <div class="jtr-widget-heading"><h3>Aircraft transfers</h3><span>To {{ $transferStation ?: 'your station' }}</span></div>
  @if($transferWidgetMessage)
    <p>{{ $transferWidgetMessage }}</p>
  @else
    <p>{{ number_format($transferChoiceCount) }} available aircraft. Review the cost before confirming a move.</p>
    <form method="POST" action="{{ route('opensimreposition.quote') }}">
      @csrf
      <label id="{{ $transferWidgetId }}-label" for="{{ $transferWidgetId }}">Choose an aircraft</label>
      <select id="{{ $transferWidgetId }}" name="aircraft_id" data-jtr-select aria-labelledby="{{ $transferWidgetId }}-label" required>
        <option value="">Select a tail and current station</option>
        @foreach($transferChoices as $transferChoice)
          <option value="{{ $transferChoice->id }}">{{ $transferChoice->registration }} · {{ $transferChoice->icao }} · {{ $transferChoice->airport_id }} → {{ $transferStation }}</option>
        @endforeach
      </select>
      <button type="submit">Get transfer quote <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
    </form>
  @endif
  <a href="{{ route('opensimreposition.index') }}">All aircraft &amp; transfer history <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
</section>
