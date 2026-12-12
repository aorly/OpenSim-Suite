@extends('admin.app')
@section('title', 'OpenSim Suite')
@section('content')
<section class="card"><div class="card-body">
    <h1>OpenSim Suite</h1>
    <h2>Optional integrations</h2>
    <p>Connections activate when both modules register their services. Each feature can run with Core alone.</p>
    <div class="table-responsive">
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
    <h2>Capabilities registered with the suite</h2>
    <ul>@forelse($capabilities as $capability => $module)<li>{{ $capability }} · {{ $module }}</li>@empty<li>No migrated feature providers registered yet.</li>@endforelse</ul>
    <h2>Airport reference</h2>
    <p>Uses your phpVMS airport catalogue. No AIRAC module or navigation database is included.</p>
    <ul>@foreach($airportCapabilities as $capability => $available)<li>{{ str_replace('_', ' ', $capability) }}: {{ $available ? 'Available' : 'Not supplied' }}</li>@endforeach</ul>
    <h2>Migration catalogue</h2>
    <p>Installation does not prove stock compatibility. Ported modules show suite dependencies; remaining entries show legacy dependencies that still need extraction.</p>
    <div class="table-responsive"><table class="table"><thead><tr><th>Feature</th><th>Module ID</th><th>Installed state</th><th>Missing dependencies</th><th>Migration status</th></tr></thead><tbody>
    @foreach($modules as $module)<tr><td>{{ $module['name'] }}</td><td>{{ $module['module'] ?? $module['legacy_id'] }}</td><td>{{ !$module['installed'] ? 'Not installed' : ($module['enabled'] ? 'Enabled' : 'Disabled') }}</td><td>{{ implode(', ', $module['missing_dependencies']) ?: 'None declared missing' }}</td><td>{{ $module['stage'] }}</td></tr>@endforeach
    </tbody></table></div>
</div></section>
@endsection
