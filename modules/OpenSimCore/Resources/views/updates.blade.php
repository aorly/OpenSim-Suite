@extends('opensimcore::admin-layout')
@section('title','Suite updates')
@section('os_intro')Manage stable OpenSim Suite releases from GitHub.@endsection
@section('os_actions')
<a href="{{ route('opensim.admin.crons') }}">Cron health</a>
@endsection
@section('os_body')
@if(session('os_saved') && !$state['error'])<p role="status">Update settings and release status refreshed.</p>@endif
@error('updates')<p role="alert" class="alert alert-danger">{{ $message }}</p>@enderror
@if($state['error'])<p role="alert" class="alert alert-danger">{{ $state['error'] }}</p>@endif
<div class="os-metrics">
    <div><span>Installed</span><strong>{{ $version }}</strong></div>
    <div><span>Latest verified metadata</span><strong>{{ $state['latest']['version'] ?? '—' }}</strong></div>
    <div><span>Automatic installs</span><strong>{{ $state['auto']?'On':'Off' }}</strong></div>
</div>
@if($state['rollback'])
<section class="os-panel">
    <h2>Rollback pending</h2>
    <p>The worker waits until no flights are active. Automatic installs are now off.</p>
    <form method="post" action="{{ route('opensim.admin.save') }}">@csrf
        <button name="action" value="cancel">Cancel rollback</button>
    </form>
</section>
@else
<div class="os-grid">
    <section class="os-panel">
        <h2>Release status</h2>
        <p>{{ $state['result'] }}</p>
        <p>Last successful check · {{ $state['checked'] ? gmdate('d M Y H:i',$state['checked']).' UTC' : 'Never' }}</p>
        <form action="{{ route('opensim.admin.save') }}" method="post">
            @csrf
            <button class="btn btn-primary" name="action" value="check">Check now</button>
            <a class="btn" href="https://github.com/aorly/OpenSim-Suite/releases">View releases</a>
        </form>
        @if($state['pending'])
            <p>Waiting for the update worker · {{ $state['pending']['version'] }}</p>
            <form method="post" action="{{ route('opensim.admin.save') }}">@csrf<button name="action" value="cancel">Cancel request</button></form>
        @elseif($managed && !$state['auto'] && !$state['error'] && $state['result']==='Patch available.')
            <form method="post" action="{{ route('opensim.admin.save') }}">@csrf
                <input type="hidden" name="expected" value="{{ $state['latest']['version'] }}@{{ $state['latest']['sha'] }}">
                <button class="btn btn-primary" name="action" value="queue">Install {{ $state['latest']['version'] }} on next worker run</button></form>
        @endif
    </section>
    <section class="os-panel">
        <h2>Automatic patch updates</h2>
        <p>The worker runs hourly at minute 17 and checks daily. Updates are deferred during active flights. Only installed modules are updated.</p>
        <p>Local edits, missing checksums, changed file lists, providers, routes and database migrations require manual review.</p>
        @if(!$managed || !class_exists(\ZipArchive::class))
            <p role="alert">Check the <a href="{{ route('opensim.admin.setup') }}">setup guide</a> for package differences, permissions and PHP extensions before updating.</p>
        @endif
        <form method="post" action="{{ route('opensim.admin.save') }}">
            @csrf
            @if($state['auto'])
                <button class="btn os-remove" name="action" value="disable">Turn off automatic installs</button>
            @elseif($managed && class_exists(\ZipArchive::class))
                <button class="btn btn-primary" name="action" value="enable">Enable automatic installs</button>
            @endif
        </form>
        @if($state['backup'])<p>Last file backup · <code>storage/app/opensim/updates/{{ $state['backup'] }}</code></p>@endif
    </section>
</div>
@if($state['receipt'] && $state['backup'] && !$state['pending'])
<section class="os-panel">
    <h2>Restore previous patch</h2>
    <p>Restore the module files changed by the last update on the next worker run. Automatic installs will turn off. Database records and installed layouts stay unchanged.</p>
    <form method="post" action="{{ route('opensim.admin.save') }}" onsubmit="return confirm('Queue restoration of the previous module files?')">
        @csrf
        <input type="hidden" name="expected" value="{{ $state['backup'] }}">
        <button class="btn os-remove" name="action" value="rollback">Queue rollback</button>
    </form>
</section>
@endif
@endif
@endsection
