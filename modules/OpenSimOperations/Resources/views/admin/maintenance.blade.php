@extends('opensimcore::admin-layout')
@section('title', 'Maintenance Management')
@section('os_intro','Maintenance and pilot points')
@section('os_body')
@include('opensimoperations::management-nav')
@include('opensimoperations::assets.maintenance')
<div class="content jmaintenance jm-admin"><nav aria-label="Maintenance administration"><a href="{{ route('opensimoperations.admin.maintenance.bases') }}">Bases & aircraft photos</a><a href="{{ route('opensimoperations.admin.maintenance') }}">Management</a><a href="{{ route('opensimoperations.admin.maintenance.planning') }}">Planning board</a><a href="{{ route('opensimoperations.admin.defects') }}">Defect reports</a></nav>
<header class="jm-heading"><div><h1>Maintenance management</h1><p>Control service intervals, manage work orders and charge maintenance to airline funds.</p></div><a href="{{ route('opensimoperations.maintenance') }}" class="jm-mode">Open hangar</a></header><nav aria-label="Maintenance sections"><a href="#maintenance-overview">Fleet overview</a><a href="#maintenance-economics">Costs & billing</a><a href="#maintenance-automation">Scheduling & cron</a><a href="#maintenance-work-orders">Work orders</a></nav>
@if(session('success'))
<p class="jm-feedback" role="status">{{ session('success') }}</p>
@endif
@if($errors->any())
<div class="jm-feedback" role="alert"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
<p class="jm-explanation">New orders debit the aircraft’s airline journal and place it in Maintenance status. Cancellation gives a full refund; sign-off and aircraft release happen automatically after the service duration. Legacy simulation records are preserved and never charged retrospectively.</p>
<details class="jm-panel" open><summary><strong>Airline funds</strong></summary><div class="jm-admin-table"><table><thead><tr><th>Airline</th><th>Journal balance</th><th>Available now</th><th>Currency</th></tr></thead><tbody>
@foreach($airlines as $airline)
<tr><td>{{ $airline->icao }} · {{ $airline->name }}</td><td>{{ $airline->journal ? $airline->journal->getBalance() : 'No journal' }}</td><td>{{ $funds[$airline->id] ?: 'No journal' }}</td><td>{{ optional($airline->journal)->currency }}</td></tr>
@endforeach
</tbody></table></div><p class="jm-note">Journal balances include all postings. Available now excludes future-dated entries and is the amount used by the payment check.</p></details>
<section class="jm-panel" id="maintenance-overview"><h2>Fleet availability & return to service</h2><p>{{ $operations['returns']->count() }} funded jobs in progress · {{ $operations['queueCount'] }} aircraft queued or blocked · {{ number_format($operations['quotedQueueCost'],2) }} {{ setting('units.currency','USD') }} quoted for the next queued services.</p>
<div class="jm-admin-table"><table><thead><tr><th>Airline</th><th>Aircraft available / fleet</th><th>Maintenance / limit</th><th>Funds above reserve</th></tr></thead><tbody>
@foreach($operations['finance'] as $row)
<tr><td>{{ $row['airline']->icao }}</td><td>{{ $row['available'] }} / {{ $row['total'] }}</td><td>{{ $row['offline'] }} / {{ $policy['max_concurrent'] }}
@if($row['offline']>$policy['max_concurrent'])
<small>Existing orders exceed the new limit. Further automatic starts wait.</small>
@endif
</td><td>{{ number_format($row['spendable'],2) }} {{ setting('units.currency','USD') }}<small>Protected reserve {{ number_format($policy['cash_reserve'],2) }}</small></td></tr>
@endforeach
</tbody></table></div><details><summary>Expected returns — ordered by scheduled finish</summary><div class="jm-admin-table"><table><thead><tr><th>Aircraft / station</th><th>Service</th><th>Expected return UTC</th><th>Progress</th></tr></thead><tbody>
@forelse($operations['returns'] as $return)
<tr><td><a href="{{ ($return->registration ? route('opensimoperations.maintenance.show',[$return->registration]) : route('opensimoperations.maintenance')) }}">{{ $return->registration }}</a><small>{{ $return->airport_id }}</small></td><td>#{{ $return->id }} · {{ $return->title }}</td><td>{{ \Carbon\Carbon::parse($return->ends_at)->utc()->format('d M H:i') }}</td><td>
@if(\Carbon\Carbon::parse($return->ends_at)->isPast())
Awaiting automatic release / state check
@else
{{ \Carbon\Carbon::parse($return->ends_at)->diffForHumans() }}
@endif
</td></tr>
@empty
<tr><td colspan="4">No funded work orders are in progress.</td></tr>
@endforelse
</tbody></table></div></details><p class="jm-note">Return times come from work orders, not forecasts. Actual release requires the aircraft to remain parked in maintenance. Queue quotes cover one currently required service per aircraft and are not additional debits.</p></section>
<section class="jm-panel" id="maintenance-economics">
@if($operations['legacyPresent'] && !$operations['legacyBridge'])
<p class="jm-feedback" role="alert">Legacy maintenance billing integration is not active. Review the module provider before relying on single-authority billing.</p>
@endif
<h2>Operating costs · {{ $operations['month'] }}</h2><p>Month-to-date journal totals. Virtual capital injections recorded by this tool are excluded from the operating result.</p>
@foreach($operations['finance'] as $row)
<h3>{{ $row['airline']->icao }} · {{ $row['airline']->name }}</h3><div class="jm-admin-table"><table><thead><tr><th>Operating credits</th><th>Operating debits</th><th>Operating result</th><th>Current funds</th></tr></thead><tbody><tr><td>{{ $row['income'] }}</td><td>{{ $row['expense'] }}</td><td>{{ $row['result'] }}</td><td>{{ $row['funds'] ?: 'No journal' }}</td></tr></tbody></table></div>
@if($row['break_even']!==null)
<p class="jm-note">At this month’s recorded cost level, operating credits would need to rise {{ $row['break_even'] }}% to match debits. This includes the current maintenance backlog; it is not a fare recommendation or a forecast.</p>
@endif
<details><summary>See where the money goes</summary><div class="jm-admin-table"><table><thead><tr><th>Ledger category</th><th>Credits</th><th>Debits</th><th>Postings</th></tr></thead><tbody>
@forelse($row['groups'] as $group)
<tr><td>{{ $group->transaction_group ?: 'Ungrouped' }}</td><td>{{ new \App\Support\Money($group->credits ?: 0) }}</td><td>{{ new \App\Support\Money($group->debits ?: 0) }}</td><td>{{ $group->postings }}</td></tr>
@empty
<tr><td colspan="4">No journal transactions in this month.</td></tr>
@endforelse
</tbody></table></div></details>
@endforeach
<p class="jm-feedback">{{ $policy['work_order_billing'] ? 'Work-order billing is the maintenance authority. Disposable Special maintenance check fees and pilot maintenance penalties are suppressed; existing charges remain in the journal.' : 'Parallel legacy maintenance billing is enabled. The same aircraft can incur legacy maintenance fees and work-order costs.' }}</p><p class="jm-note">Fuel, airport fees, catering, crew pay and other operating expenses retain their existing rules. Legacy maintenance cannot release aircraft with an active OpenSim work order.</p></section>
<details class="jm-panel" id="airline-capital"><summary><strong>Add virtual airline capital</strong></summary><p>Record an administrator-funded capital injection into the airline journal. This increases the funds available to automatic maintenance and is listed separately from flight revenue. Existing transactions are retained.</p>
<form method="POST" action="{{ route('opensimoperations.admin.maintenance.capital') }}">@csrf
<input type="hidden" name="request_key" value="{{ old('request_key',(string)\Illuminate\Support\Str::uuid()) }}">
<label class="jm-label" for="capital-airline">Airline to fund</label><select name="airline_id" id="capital-airline" required><option value="">Choose airline</option>
@foreach($airlines as $airline)
<option value="{{ $airline->id }}" @if(old('airline_id') == $airline->id) selected @endif>{{ $airline->icao }} · {{ $airline->name }}</option>
@endforeach
</select><label class="jm-label" for="capital-amount">Virtual capital amount ({{ setting('units.currency','USD') }})</label><input type="number" name="amount" id="capital-amount" min="1" max="100000000" step="0.01" value="{{ old('amount') }}" required>
<label class="jm-label" for="capital-reason">Funding reason</label><textarea name="reason" id="capital-reason" rows="2" minlength="10" maxlength="1000" required>{{ old('reason') }}</textarea>
<p class="jm-note">Automatic orders are currently {{ $automation->auto_start ? 'enabled' : 'disabled' }}. When enabled, a later check may spend available funds on required services. Each credit is recorded once with your administrator ID and a transaction reference.</p>
<button type="submit" class="jm-primary">Record virtual capital injection</button></form>
<div class="jm-admin-table"><table><thead><tr><th>Funding / airline</th><th>Amount / admin</th><th>Reason / transaction</th></tr></thead><tbody>
@forelse($capitalEntries as $capital)
<tr><td>#{{ $capital->id }} · {{ $capital->airline_code }}<small>{{ $capital->created_at }} UTC</small></td><td>{{ number_format($capital->amount,2) }} {{ $capital->currency }}<small>Administrator #{{ $capital->user_id }}</small></td><td>{{ $capital->reason }}<small>Credit {{ $capital->credit_id }}</small></td></tr>
@empty
<tr><td colspan="3">No administrator capital injections recorded.</td></tr>
@endforelse
</tbody></table></div></details>
<div class="jm-columns"><section class="jm-panel" id="new-work-order"><h2>Create a work order</h2><form action="{{ route('opensimoperations.admin.maintenance.start') }}" method="POST">@csrf
<label class="jm-label" for="maintenance-aircraft">Aircraft</label><select id="maintenance-aircraft" name="aircraft_id" required><option value="">Select an active parked aircraft</option>
@foreach($aircrafts as $ac)
<option value="{{ $ac->id }}" data-subfleet="{{ $ac->subfleet_id }}" @if(old('aircraft_id', request('aircraft_id')) == $ac->id) selected @endif>{{ $ac->registration }} · {{ $ac->icao }} · {{ optional(optional($ac->subfleet)->airline)->icao }} · {{ $ac->airport_id }}</option>
@endforeach
</select><label class="jm-label" for="maintenance-job">Service</label><select id="maintenance-job" data-currency="{{ setting('units.currency','USD') }}" name="kind" required>
@foreach($settings['jobs'] as $key => $job)
<option value="{{ $key }}" @if(old('kind', request('kind')) === $key) selected @endif>{{ $job['name'] }} · {{ $job['minutes'] }} min · {{ number_format($job['cost'],2) }} {{ setting('units.currency','USD') }}</option>
@endforeach
</select><label class="jm-label" for="maintenance-notes">Work-order notes</label><textarea id="maintenance-notes" name="notes" maxlength="1000" rows="3">{{ old('notes') }}</textarea><p class="jm-note">Bookings, unfiled SimBrief plans, aircraft state and available airline funds are checked before payment. This action charges the airline immediately.</p><p class="jm-feedback" id="maintenance-readiness" role="status" aria-live="polite">Select an aircraft to see service availability.</p><button class="jm-primary" type="submit" data-maintenance-pay disabled>Pay from airline funds & start service</button></form></section>
<section class="jm-panel"><h2>Maintenance program</h2>
<form method="GET" action="{{ route('opensimoperations.admin.maintenance') }}"><label class="jm-label" for="program-subfleet">Program to edit</label><select id="program-subfleet" name="subfleet_id"><option value="">Airline-wide defaults</option>
@foreach($subfleets as $sf)
<option value="{{ $sf->id }}" @if($selectedSubfleet == $sf->id) selected @endif>{{ $sf->type }} · {{ optional($sf->airline)->icao }} · {{ in_array($sf->id,$overrides) ? 'Custom program' : 'Inherits defaults' }}</option>
@endforeach
</select><button type="submit">Load program</button></form>
<p class="jm-note">{{ $selectedSubfleet ? 'Saving creates or updates this subfleet’s complete override. Other subfleets are unchanged.' : 'Saving updates defaults for subfleets without an override.' }}</p>
@if($selectedSubfleet && in_array($selectedSubfleet,$overrides))
<form method="POST" action="{{ route('opensimoperations.admin.maintenance.program.reset', [$selectedSubfleet]) }}">@csrf @method('DELETE')<button type="submit">Remove override & inherit defaults</button></form>
@endif
<p>Virtual-airline intervals. Defaults are configurable estimates, not manufacturer limits. First limit reached makes servicing due.</p><form method="POST" action="{{ route('opensimoperations.admin.maintenance.program') }}">@csrf<input type="hidden" name="subfleet_id" value="{{ $selectedSubfleet }}">
@foreach($settings['intervals'] as $key => $interval)
<fieldset class="jm-config"><legend>{{ ucfirst($key) }}</legend><div>
@foreach(['hours' => 'Flight hours', 'cycles' => 'Flight cycles', 'days' => 'Calendar days'] as $unit => $label)
<label for="interval-{{ $key }}-{{ $unit }}">{{ $label }}<input type="number" id="interval-{{ $key }}-{{ $unit }}" name="intervals[{{ $key }}][{{ $unit }}]" min="{{ $unit === 'days' ? 1 : 10 }}" max="{{ $unit === 'days' ? 3650 : 100000 }}" value="{{ old('intervals.'.$key.'.'.$unit, $interval[$unit]) }}" required></label>
@endforeach
</div></fieldset>
@endforeach
<label class="jm-label" for="firm-rate">Landing-rate review threshold (absolute ft/min)</label><input id="firm-rate" type="number" name="wear[firm_landing_rate]" min="300" max="2000" value="{{ old('wear.firm_landing_rate',$settings['wear']['firm_landing_rate']) }}" required>
@foreach($settings['jobs'] as $key => $job)
<fieldset class="jm-config"><legend>{{ $job['name'] }}</legend><div><label for="job-duration-{{ $key }}">Minutes<input id="job-duration-{{ $key }}" type="number" name="jobs[{{ $key }}][minutes]" min="1" max="43200" value="{{ old('jobs.'.$key.'.minutes',$job['minutes']) }}" required></label><label for="job-cost-{{ $key }}">Cost ({{ setting('units.currency','USD') }})<input id="job-cost-{{ $key }}" type="number" name="jobs[{{ $key }}][cost]" min="1" max="1000000" step="0.01" value="{{ old('jobs.'.$key.'.cost',$job['cost']) }}" required></label></div></fieldset>
@endforeach
<button class="jm-primary" type="submit">Save program to database</button></form></section></div>
<section class="jm-panel" id="maintenance-automation"><h2>Automatic maintenance checks</h2><p>Aircraft usage is checked after each accepted PIREP and through the existing hourly cron. Required services can open automatically when the aircraft is parked, unbooked, has no unfiled plan, and its airline has sufficient funds. Finished work orders are signed off automatically by cron after verifying the aircraft is still parked in maintenance; pilot defect reports require separate review.</p>
<form method="POST" action="{{ route('opensimoperations.admin.maintenance.automation') }}">@csrf
<label class="jm-label" for="maintenance-auto-start">Paid work orders</label><select id="maintenance-auto-start" name="auto_start"><option value="0" @if(!$automation->auto_start) selected @endif>Monitor only</option><option value="1" @if($automation->auto_start) selected @endif>Automatically open required services using airline funds</option></select><label class="jm-label" for="policy-billing">Maintenance billing authority</label><select id="policy-billing" name="work_order_billing"><option value="1" @if($policy['work_order_billing']) selected @endif>OpenSim work orders only</option><option value="0" @if(!$policy['work_order_billing']) selected @endif>Allow legacy maintenance fees as well</option></select><label class="jm-label" for="policy-reserve">Protected airline cash reserve ({{ setting('units.currency','USD') }})</label><input id="policy-reserve" name="cash_reserve" type="number" min="0" max="100000000" step="0.01" value="{{ old('cash_reserve',$policy['cash_reserve']) }}" required><label class="jm-label" for="policy-capacity">Maximum aircraft in maintenance per airline</label><input id="policy-capacity" name="max_concurrent" type="number" min="1" max="100" value="{{ old('max_concurrent',$policy['max_concurrent']) }}" required><label class="jm-label" for="policy-subfleet">Maximum subfleet percentage in maintenance</label><input id="policy-subfleet" name="subfleet_percent" type="number" min="1" max="100" value="{{ old('subfleet_percent',$policy['subfleet_percent']) }}" required><p class="jm-note">Automatic starts respect both capacity limits and the protected cash reserve. At least one maintenance slot is allowed per subfleet. Existing work orders continue. The hourly queue considers approved defect repairs, inspection flags and the most overdue service first; manual starts are explicit overrides.</p><button class="jm-primary" type="submit">Save automation settings</button></form>
<div class="jm-feedback" role="status"><strong>{{ $cronHealthy ? 'Maintenance cron heartbeat is current' : ($automation->last_sweep_at ? 'Hourly sweep confirmed; minute heartbeat missing or stale' : 'Maintenance cron heartbeat is missing or stale') }}</strong><p>Last maintenance tick: {{ $automation->last_tick_at ?: 'Awaiting next minute tick' }} UTC. Last completed maintenance sweep: {{ $automation->last_sweep_at ?: 'Not recorded yet' }}{{ $automation->last_sweep_at ? ' UTC' : '' }}.</p>
@if(!$cronHealthy)
<p>Accepted PIREPs still trigger checks. Use the dedicated maintenance cron below every minute in your hosting control panel. It processes elapsed-service releases every minute and runs a usage sweep at most once per UTC hour. If your regular phpVMS scheduler is restored, the shared sweep lock and heartbeat prevent duplicate sweeps.</p>
@if($cronCommand)
<code>{{ $cronCommand }}</code>
@endif
@endif
@if($automation->last_error)
<p role="alert">{{ $automation->last_error }}</p>
@endif
</div><p class="jm-note">Blocked services stay in the queue and retry on the next hourly sweep or the aircraft’s next accepted PIREP. Each attempt rechecks current requirements, bookings, plans, aircraft state and airline funds. Repeated identical blockers do not create duplicate notifications.</p>
<form method="POST" action="{{ route('opensimoperations.admin.maintenance.check') }}">@csrf<label class="jm-label" for="maintenance-check-aircraft">Check an aircraft now</label><select id="maintenance-check-aircraft" name="aircraft_id" required>
@foreach($aircrafts as $ac)
<option value="{{ $ac->id }}" @if(request('aircraft_id') == $ac->id) selected @endif>{{ $ac->registration }}</option>
@endforeach
</select><button type="submit">Run maintenance check</button></form>
<nav aria-label="Maintenance queue filters">
@foreach(['all'=>'All checks','blocked'=>'Blocked','attention'=>'Needs service','error'=>'Check errors','ready_for_release'=>'Release pending','in_service'=>'In service'] as $key=>$label)
<a href="{{ request()->fullUrlWithQuery(['queue'=>$key,'check_page'=>1]) }}#maintenance-automation" @if($queueFilter===$key) aria-current="page" @endif>{{ $label }}{{ $key!=='all' ? ' · '.($queueCounts[$key] ?? 0) : '' }}</a>
@endforeach
</nav><p><a href="{{ route('opensimoperations.admin.index') }}">Open maintenance notifications →</a></p>
<div class="jm-admin-table"><table><thead><tr><th>Aircraft / checked UTC</th><th>Trigger / result</th><th>Action or reason</th><th>Retry</th></tr></thead><tbody>
@forelse($checks as $check)
<tr><td><a href="{{ route('opensimoperations.admin.maintenance',['aircraft_id'=>$check->aircraft_id]) }}#new-work-order">{{ $check->registration }}</a><small>{{ $check->checked_at }}</small></td><td>{{ $check->source }} · {{ str_replace('_',' ',$check->result) }}
@if($check->required_kind)
<small>{{ ucfirst($check->required_kind) }}</small>
@endif
</td><td>{{ $check->message }}</td><td>
@if($check->next_retry_at)
{{ $check->next_retry_at }} UTC<small>{{ $check->attempts }} queued check(s)</small>
@else
No retry pending
@endif
</td></tr>
@empty
<tr><td colspan="4">No checks match this filter. Use the aircraft check above or wait for an accepted PIREP or hourly sweep.</td></tr>
@endforelse
</tbody></table></div>{{ $checks->links() }}</section>
<section class="jm-panel" id="maintenance-work-orders"><h2>Work orders & finance audit</h2><div class="jm-admin-table"><table><thead><tr><th>Order / aircraft</th><th>Service / state</th><th>Airline payment</th><th>Planned completion</th><th>Automatic release / cancellation</th></tr></thead><tbody>
@forelse($jobs as $job)
<tr><td>#{{ $job->id }}<br>{{ $job->registration ?: 'Aircraft unavailable' }}</td><td>{{ $job->title }}<br><strong>{{ $job->status }}</strong></td><td>
@if($job->debit_id)
{{ number_format($job->amount,2) }} {{ $job->currency }} · {{ $job->airline_code }}<small>Debit {{ $job->debit_id }}</small>
@if($job->refund_id)
<small>Refund {{ $job->refund_id }}</small>
@endif
@else
Legacy simulation · no debit
@endif
</td><td>{{ \Carbon\Carbon::parse($job->ends_at)->utc()->format('d M Y H:i') }} UTC
@if($job->completed_at)
<small>Released {{ \Carbon\Carbon::parse($job->completed_at)->utc()->format('d M H:i') }} UTC</small>
@endif
</td><td>
@if($job->status === 'in_progress')
<p class="jm-note">Automatic sign-off after the scheduled finish, on the next cron run. Release is blocked if aircraft state changes outside maintenance.</p><form action="{{ route('opensimoperations.admin.maintenance.resolve', [$job->id]) }}" method="POST">@csrf<label for="resolve-notes-{{ $job->id }}">Cancellation reason</label><textarea id="resolve-notes-{{ $job->id }}" name="notes" rows="2" minlength="5" maxlength="1000" required></textarea><button name="action" value="cancel" type="submit">Cancel & refund</button></form>
@else
{{ $job->completion_notes ?: $job->notes }}
@endif
</td></tr>
@empty
<tr><td colspan="5">No maintenance work orders recorded.</td></tr>
@endforelse
</tbody></table></div>{{ $jobs->links() }}</section></div>
<script type="application/json" id="maintenance-readiness-data">@json($readiness)</script>
<script type="application/json" id="maintenance-program-quotes">@json($programs)</script>
@include('opensimoperations::assets.maintenance-admin')
@endsection
