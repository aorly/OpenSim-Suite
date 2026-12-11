@extends('admin.app')
@section('title', 'OpenSim Suite')
@section('content')
<section class="card"><div class="card-body">
    <h1>OpenSim Suite</h1>
    <p>Migration workspace for standard phpVMS. This foundation does not activate or replace existing modules.</p>
    <h2>Capabilities registered with the suite</h2>
    <ul>@forelse($capabilities as $capability => $module)<li>{{ $capability }} · {{ $module }}</li>@empty<li>No migrated feature providers registered yet.</li>@endforelse</ul>
    <h2>Airport reference</h2>
    <p>Uses your phpVMS airport catalogue. No AIRAC module or navigation database is included.</p>
    <ul>@foreach($airportCapabilities as $capability => $available)<li>{{ str_replace('_', ' ', $capability) }}: {{ $available ? 'Available' : 'Not supplied' }}</li>@endforeach</ul>
    <h2>Migration catalogue</h2>
    <p>Installed legacy modules are not proof of stock compatibility. Dependencies below describe the current implementation; excluded dependencies must be replaced before release.</p>
    <div class="table-responsive"><table class="table"><thead><tr><th>Feature</th><th>Compatibility ID</th><th>Installed state</th><th>Missing legacy dependencies</th><th>Migration status</th></tr></thead><tbody>
    @foreach($modules as $module)<tr><td>{{ $module['name'] }}</td><td>{{ $module['legacy_id'] }}</td><td>{{ !$module['installed'] ? 'Not installed' : ($module['enabled'] ? 'Enabled' : 'Disabled') }}</td><td>{{ implode(', ', $module['missing_dependencies']) ?: 'None declared missing' }}</td><td>{{ $module['stage'] }}</td></tr>@endforeach
    </tbody></table></div>
</div></section>
@endsection
