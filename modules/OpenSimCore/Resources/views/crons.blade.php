@extends('opensimcore::admin-layout')
@section('title','Cron health')
@section('os_intro')Scheduler and registered jobs · All timestamps in UTC.@endsection
@section('os_actions')
<a href="{{ route('opensim.admin.updates') }}">Updates</a>
<a class="btn-primary" href="{{ route('opensim.admin.crons') }}">Refresh</a>
@endsection
@section('os_body')
@php
    $checked = collect($rows);
    $counts = $checked->countBy('status');
    $stamp = static fn($value) => is_int($value) ? gmdate('d M Y H:i:s', $value) : '—';
@endphp
<div class="os-metrics">
    <div><span>Scheduler</span><strong>{{ $rows[0]['status'] }}</strong></div>
    <div><span>Succeeded</span><strong>{{ $counts->get('Succeeded',0) }}</strong></div>
    <div><span>Needs attention</span><strong>{{ $checked->whereNotIn('status',['Succeeded','Running','Not observed'])->count() }}</strong></div>
    <div><span>Not observed</span><strong>{{ $counts->get('Not observed',0) }}</strong></div>
</div>
@foreach(['phpVMS commands'=>true,'OpenSim hourly jobs'=>false] as $title=>$commands)
<section class="os-panel">
    <h2>{{ $title }}</h2>
    <div class="os-scroll">
        <table>
            <thead><tr><th>Job</th><th>Status</th><th>Last start</th><th>Last success</th><th>Last failure</th><th>Overdue after</th></tr></thead>
            <tbody>
            @forelse($checked->filter(fn($item)=>str_contains($item['key'],':')===$commands) as $row)
                <tr>
                    <th scope="row">{{ $row['label'] }} @if($commands)<br><code>{{ $row['key'] }}</code>@endif</th>
                    <td><span class="os-tag {{ $row['status']==='Succeeded'?'os-good':(in_array($row['status'],['Running','Not observed'])?'':'os-bad') }}">{{ $row['status'] }}</span>
                        @if(!empty($row['state']['message']))<p>{{ $row['state']['message'] }}</p>@endif
                    </td>
                    @foreach(['started','success','failure'] as $field)
                        <td>{{ $stamp($row['state'][$field] ?? null) }}</td>
                    @endforeach
                    <td>{{ $row['minutes']<120 ? $row['minutes'].' min' : ($row['minutes']/60).' h' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No hourly feature providers enabled.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endforeach
<section class="os-panel">
    <h2>Scheduler setup</h2>
    <p>Run <code>php artisan schedule:run</code> every minute from the phpVMS root. Check the hosting cron log if the heartbeat is missing. This page observes Artisan commands and enabled suite jobs. Hosting crons outside phpVMS are not visible.</p>
    <p>New jobs stay unobserved until they run. A successful command records its exit code, which cannot verify every listener or external service. Review failed runs in the application log.</p>
</section>
@endsection
