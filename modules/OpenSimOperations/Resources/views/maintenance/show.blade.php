@extends('opensimoperations::maintenance.layout')
@section('title', $aircraft->registration.' · Maintenance')
@section('hangar')
<header class="jm-heading"><div><a href="{{ route('opensimoperations.maintenance') }}">Back to hangar</a><h1>{{ $aircraft->registration }}</h1><p>{{ $aircraft->icao }} · {{ $aircraft->name }} · {{ $aircraft->airport_id ?: 'Station unrecorded' }}</p></div><span class="jm-mode">Airline-funded maintenance</span></header>
<p class="jm-explanation">Service margins use recorded hours, cycles and calendar age. They are virtual-airline planning indicators, not real airworthiness ratings. New work orders debit airline funds and place the aircraft in Maintenance status until automatic sign-off after the scheduled finish.</p>
@if($admin)
<a class="jm-open" href="{{ route('opensimoperations.admin.maintenance') }}">Maintenance management <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
@endif
@if($profile['inspection_required'])
<p class="jm-feedback">Landing-rate review required. Recorded firm landings warrant an inspection review; they do not establish a mechanical fault.</p>
@endif
@if($profile['active'])
@php $work = $profile['active']; @endphp
<section class="jm-service-live"><div><h2>{{ $work->title }}</h2><p>Planned finish {{ \Carbon\Carbon::parse($work->ends_at)->utc()->format('d M H:i') }} UTC</p></div><strong data-maintenance-countdown="{{ \Carbon\Carbon::parse($work->ends_at)->utc()->toIso8601String() }}" role="timer">Automatic sign-off pending</strong></section>
@if($admin && $work->status === 'in_progress')
<form class="jm-panel" action="{{ route('opensimoperations.maintenance.cancel', [$aircraft->registration]) }}" method="POST">@csrf @method('DELETE')<p>Sign-off and release happen automatically on the first cron run after the scheduled finish, provided the aircraft remains parked in maintenance.</p><label class="jm-label" for="release-notes">Cancellation reason</label><textarea id="release-notes" name="notes" minlength="5" maxlength="1000" required rows="3"></textarea><button type="submit">Cancel work order & refund payment</button></form>
@endif
@endif
<section><div class="jm-section-title"><h2>Service interval margin</h2><a href="{{ ($aircraft->registration ? route('opensimoperations.maintenance.show',[$aircraft->registration]) : route('opensimoperations.maintenance')) }}">Hangar record</a></div><div class="jm-components">
@foreach($profile['components'] as $key => $component)
<article><h3>{{ $component['label'] }}</h3><strong>{{ $component['score'] === null ? 'No data' : ($component['due'] ? 'Service due' : $component['score'].'% remaining') }}</strong>
@if($component['score'] !== null)
<meter min="0" max="100" value="{{ $component['score'] }}" aria-label="{{ $component['label'] }} service interval remaining">{{ $component['score'] }}%</meter>
@endif
<p>{{ number_format($component['hours'],1) }} / {{ $component['interval']['hours'] }} hours · {{ $component['cycles'] }} / {{ $component['interval']['cycles'] }} cycles · {{ floor($component['days']) }} / {{ $component['interval']['days'] }} days</p>
@if($component['missing_hour_reports'])
<p>{{ $component['missing_hour_reports'] }} reports have no recorded flight time. Hour-based wear is incomplete; cycles and calendar limits still apply.</p>
@endif
@if($key === 'gear')
<p>{{ $component['firm'] }} recorded landings flagged for review</p>
@endif
<small>{{ $component['last'] ? 'Since recorded servicing' : 'Baseline: earliest available accepted flight' }}</small></article>
@endforeach
</div></section>
@if($needsService && $positioning)
<section class="jm-panel jm-positioning"><h2>Where can this aircraft be serviced?</h2><p>{{ $aircraft->registration }} needs {{ strtolower($needsService['label']) }}. Compatible bases and current hangar occupancy:</p>
<div class="jm-admin-table"><table><thead><tr><th>Base</th><th>Hangar</th><th>Positioning</th></tr></thead><tbody>
@foreach($positioning as $option)
<tr><td>{{ $option['airport']->id }} · {{ $option['airport']->name }}</td><td>{{ $option['occupied'] }} / {{ $option['base']->slots }} occupied · {{ $option['full'] ? 'Full' : 'Slot available' }}</td><td>@if($option['airport']->id===$aircraft->airport_id) Already at this base @else Away from current station @endif</td></tr>
@endforeach
</tbody></table></div>
@if(!$positioning[0]['enabled'])<p>Base enforcement is not enabled yet; service can still be scheduled under the current rules.</p>@endif
<a class="jm-open" href="{{ route('frontend.flights.index') }}">Find a positioning flight</a>
</section>
@endif

<div class="jm-columns"><section class="jm-panel"><h2>Service catalogue</h2><p>One work order per aircraft. Parked status, bookings, unfiled plans and airline funds are checked before charging.</p><form action="{{ route('opensimoperations.maintenance.schedule', [$aircraft->registration]) }}" method="POST">@csrf
@foreach($settings['jobs'] as $key => $job)
<label class="jm-job"><input type="radio" name="kind" value="{{ $key }}" required @if(!$canSchedule) disabled @endif><span><strong>{{ $job['name'] }}</strong><small>{{ $job['minutes'] }} minutes · {{ number_format($job['cost'],2) }} {{ setting('units.currency','USD') }}</small></span></label>
@endforeach
@if($canSchedule)
<label class="jm-label" for="service-notes">Work-order notes</label><textarea id="service-notes" name="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea><button type="submit" class="jm-primary">Charge airline & start service</button>
@else
<p class="jm-explanation">An administrator must schedule service while the aircraft is active, parked and unreserved.</p>
@endif
</form></section><section class="jm-panel"><h2>Service history</h2><p>Latest 20 work orders. Legacy entries were not charged retrospectively.</p>
@forelse($profile['jobs']->take(20) as $job)
<article class="jm-history"><header><strong>#{{ $job->id }} · {{ $job->title }}</strong><span>{{ $job->status === 'legacy' ? ($job->cancelled_at ? 'Legacy cancelled' : (\Carbon\Carbon::parse($job->ends_at)->isPast() ? 'Legacy completed' : 'Legacy simulation')) : ucfirst(str_replace('_',' ',$job->status)) }}</span></header><p>{{ \Carbon\Carbon::parse($job->started_at)->utc()->format('d M Y H:i') }} UTC
@if($job->debit_id)
· {{ number_format($job->amount,2) }} {{ $job->currency }} charged to airline
@else
· Legacy simulation, no debit
@endif
</p>
@if($job->refund_id)
<p>Payment refunded.</p>
@endif
@if($job->notes)
<p>{{ $job->notes }}</p>
@endif
@if($job->completion_notes)
<p>Completion / cancellation: {{ $job->completion_notes }}</p>
@endif
</article>
@empty
<p>No service history recorded.</p>
@endforelse
</section></div><section class="jm-panel"><div class="jd-title"><h2>Aircraft issue history</h2><a href="{{ route('opensimoperations.defects.create') }}">Report from a flight →</a></div><p>{{ $admin ? 'Latest 20 reports for this aircraft.' : 'Your latest 20 reports for this aircraft.' }}</p>
@forelse($defects as $defect)
<article class="jm-history"><header><strong>{{ $defect->title }}</strong><span>{{ ucfirst($defect->status) }}</span></header><p>{{ $defect->flight_ident }} · {{ \Carbon\Carbon::parse($defect->created_at)->utc()->format('d M Y H:i') }} UTC</p><a href="{{ $admin ? route('opensimoperations.admin.defects.show',[$defect->id]) : route('opensimoperations.defects.show',[$defect->id]) }}">Open findings & history →</a></article>
@empty
<p>No issue reports are visible in your account for this aircraft.</p>
@endforelse
</section>
<details class="jm-rules"><summary>How maintenance is calculated</summary><p>The first configured hour, cycle or calendar limit reached makes a component service due. Percentages show remaining interval margin, not physical condition. Accepted reports use flight completion timestamps where available, so late report submission does not create wear on the wrong side of a service.</p><p>Scheduled servicing resets only its component interval. An inspection records findings and clears prior landing-rate review flags without resetting component intervals. Jobs receive automatic simulator sign-off after their scheduled duration; cron verifies the aircraft is still parked in maintenance before releasing it. Cancellation refunds the original debit once and does not reset service intervals.</p></details>
@endsection
