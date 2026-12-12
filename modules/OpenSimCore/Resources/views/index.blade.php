@extends('opensimcore::admin-layout')
@section('title', 'Suite overview')
@section('os_intro')Check module availability, shared services and optional connections.@endsection
@section('os_actions')
<a class="btn-primary" href="{{ route('opensim.admin.setup') }}">Setup guide</a>
@if(app('router')->has('opensimthemes.admin.index'))
<a href="{{ route('opensimthemes.admin.index') }}">Pilot themes</a>
@endif
<a href="{{ route('opensim.admin.crons') }}">Cron health</a>
<a href="{{ route('opensim.admin.updates') }}">Updates</a>
@endsection
@section('os_body')
<section class="os-panel">

    <h2>Optional integrations</h2>
    <p>{{ count(array_filter($integrations, fn($item) => !$item['missing'])) }} of {{ count($integrations) }} connections active. Each feature can run with Core alone.</p>
    <div class="table-responsive os-integrations">
        <table class="table align-middle">
            <thead><tr><th>Feature</th><th>Partner</th><th>Benefit</th><th>Connection</th></tr></thead>
            <tbody>
            @foreach($integrations as $row)
                <tr>
                    <th scope="row">{{ $row['feature'] }}</th>
                    <td>{{ $row['partner'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td>
                        @if($row['missing'])
                            <span class="text-muted">Optional · Enable or update {{ implode(' and ', $row['missing']) }}</span>
                        @else
                            <span class="badge bg-success">Connected</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    </section><div class="os-grid"><details class="os-panel"><summary>Registered services ({{ count($capabilities) }})</summary>
    <ul>@forelse($capabilities as $capability => $module)<li>{{ $capability }} · {{ $module }}</li>@empty<li>No migrated feature providers registered yet.</li>@endforelse</ul>
    </details><details class="os-panel"><summary>Airport reference</summary>
    <p>Uses your phpVMS airport catalogue. No AIRAC module or navigation database is included.</p>
    <ul>@foreach($airportCapabilities as $capability => $available)<li>{{ str_replace('_', ' ', $capability) }}: {{ $available ? 'Available' : 'Not supplied' }}</li>@endforeach</ul>
    </details></div><section class="os-panel"><h2>Module catalogue</h2>

    <div class="table-responsive"><table class="table"><thead><tr><th>Feature</th><th>Module ID</th><th>Installed state</th><th>Missing dependencies</th><th>Migration status</th></tr></thead><tbody>
    @foreach($modules as $module)<tr><td>{{ $module['name'] }}</td><td>{{ $module['module'] ?? $module['legacy_id'] }}</td><td>{{ !$module['installed'] ? 'Not installed' : ($module['enabled'] ? 'Enabled' : 'Disabled') }}</td><td>{{ implode(', ', $module['missing_dependencies']) ?: 'None declared missing' }}</td><td>{{ $module['stage'] }}</td></tr>@endforeach
    </tbody></table></div>
</section>
@endsection
