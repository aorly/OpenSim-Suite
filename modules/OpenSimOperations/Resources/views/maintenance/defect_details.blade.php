<section class="jm-panel"><div class="jd-title"><div><h2>{{ $report->title }}</h2><p>#{{ $report->id }} · {{ $report->registration }} · {{ $report->flight_ident }}</p></div><span class="jd-status">{{ ucfirst($report->status) }}</span></div><dl><div><dt>Aircraft area / phase</dt><dd>{{ ucfirst($report->component) }} / {{ ucfirst($report->phase) }}</dd></div><div><dt>Pilot requested priority</dt><dd>{{ ucfirst($report->priority) }}</dd></div><div><dt>Reported</dt><dd>{{ \Carbon\Carbon::parse($report->created_at)->utc()->format('d M Y H:i') }} UTC</dd></div></dl><h3>Pilot observations</h3><p class="jd-notes">{{ $report->description }}</p><a class="jm-open" href="{{ route('frontend.pireps.show', [$report->pirep_id]) }}">Linked flight report <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
@if($report->findings)
<h3>Latest maintenance findings</h3><p class="jd-notes">{{ $report->findings }}</p>
@endif
@if($report->deferred_until)
<p>Review by {{ \Carbon\Carbon::parse($report->deferred_until)->utc()->format('d M Y') }} UTC. {{ \Carbon\Carbon::parse($report->deferred_until)->isPast() ? 'Review date has passed.' : '' }}</p>
@endif
@if($report->work_order_id)
<p>Linked work order #{{ $report->work_order_id }}</p>
@endif
</section><section class="jm-panel"><h2>Report history</h2><ol class="jd-history">
@foreach($history as $entry)
<li><header><strong>{{ $entry->from_status ? ucfirst($entry->from_status).' → '.ucfirst($entry->to_status) : 'Reported' }}</strong><time>{{ \Carbon\Carbon::parse($entry->created_at)->utc()->format('d M Y H:i') }} UTC</time></header><small>{{ $entry->from_status ? 'Maintenance review' : 'Pilot submission' }}</small><p class="jd-notes">{{ $entry->notes }}</p>
@php $metadata = json_decode($entry->metadata ?: '{}',true) ?: []; @endphp
@if(!empty($metadata['work_order_id']))
<small>Work order #{{ $metadata['work_order_id'] }}</small>
@endif
@if(!empty($metadata['deferred_until']))
<small>Review date {{ \Carbon\Carbon::parse($metadata['deferred_until'])->utc()->format('d M Y') }}</small>
@endif
</li>
@endforeach
</ol></section>
