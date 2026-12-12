@extends('opensimcore::admin-layout')
@section('title','Installation guide')
@section('os_intro')Check this installation, finish setup and verify your pilot site.@endsection
@section('os_actions')
<a href="{{ route('opensim.admin.setup') }}">Recheck</a>
@endsection
@section('os_body')
<div class="os-metrics">
    <div><span>Enabled modules</span><strong>{{ count(array_filter(array_column($rows,'enabled'))) }}</strong></div>
    <div><span>Pending migrations</span><strong>{{ count($pending) }}</strong></div>
    <div><span>Package checks</span><strong>{{ $patches?'Passed':'Review' }}</strong></div>
</div>
<nav id="os-steps" class="os-actions mb-3" aria-label="Installation steps" hidden>
    @foreach(['Host','Modules','Database','Pilot layout','Scheduler'] as $label)
        <button type="button" class="btn">{{ $loop->iteration }} · {{ $label }}</button>
    @endforeach
</nav>
<div id="os-guide">
<section class="os-panel">
    <h2>1 · Check the host</h2>
    @foreach($checks as $label=>$ok)
        <p><span class="os-tag {{ $ok?'os-good':'os-bad' }}">{{ $ok?'OK':'Review' }}</span> {{ $label }}</p>
    @endforeach
</section>
<section class="os-panel">
    <h2>2 · Choose modules</h2>
    <p>After extracting the suite, run <code>php artisan cache:clear</code> to refresh the module inventory. Enable OpenSimCore first. Choose optional features in phpVMS module administration. Disabled and absent features need no migrations.</p>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Module</th><th>State</th><th>Package</th><th>Pending</th><th>Needs attention</th></tr></thead>
        <tbody>@foreach($rows as $row)
            <tr><td>{{ $row['name'] }}</td><td>{{ $row['enabled']?'Enabled':'Inactive' }}</td>
                <td>{{ $row['package'] }}</td><td>{{ $row['count'] }}</td><td>{{ implode(', ',$row['issues']) ?: '—' }}</td></tr>
        @endforeach</tbody>
    </table></div>
    <a href="{{ route('opensim.admin.index') }}">Check optional integrations →</a>
</section>
<section class="os-panel">
    <h2>3 · Prepare the database</h2>
    @if(!$ready)
        <p>Resolve host and module compatibility warnings before applying migrations.</p>
    @elseif($pending)
        <p>Back up your database. In the phpVMS directory run <code>php artisan opensim:setup --apply</code> and recheck this page.</p>
        <details><summary>Pending migrations</summary>@foreach($pending as $file)<p>{{ $file }}</p>@endforeach</details>
    @else
        <p>Enabled module migrations are current.</p>
    @endif
</section>

    <section class="os-panel">
        <h2>4 · Pilot layout</h2>
        @if(app('router')->has('opensimthemes.admin.index'))
            <p>Active layout · {{ setting('general.theme','seven') }}</p>
            <a href="{{ route('opensimthemes.admin.index') }}">Install or configure Horizon →</a>
        @else
            <p>Keep the current layout or enable OpenSimThemes for Horizon.</p>
        @endif
        <p><a href="{{ route('opensim.pilot') }}">Review pilot tools →</a></p>
    </section>
    <section class="os-panel">
        <h2>5 · Scheduler and updates</h2>
        <p>Run <code>php artisan schedule:run</code> every minute from one scheduler.</p>
        @unless($patches)<p>Verify module write access, matching managed files, PHP ZIP and OpenSSL before enabling automatic installation.</p>@endunless
        <div class="os-actions"><a href="{{ route('opensim.admin.crons') }}">Cron health</a><a href="{{ route('opensim.admin.updates') }}">Updates</a></div>
    </section>
</div>
<div class="os-actions mt-3" id="os-pager" hidden>
    <button class="btn" type="button">Back</button>
    <button class="btn btn-primary" type="button">Next</button>
</div>
<script>
(()=>{
    const nav=document.getElementById('os-steps'), pager=document.getElementById('os-pager');
    const sections=document.querySelectorAll('#os-guide > section'), buttons=nav.querySelectorAll('button');
    if(sections.length!==buttons.length)return;
    const [back,next]=pager.querySelectorAll('button');
    let index=0;
    function open(i,focus){
        index=i;
        sections.forEach((section,k)=>{
            section.hidden=k!==i;
            buttons[k].classList.toggle('btn-primary',i===k);
            if(i===k)buttons[k].setAttribute('aria-current','step');
            else buttons[k].removeAttribute('aria-current');
        });
        back.disabled=i===0;
        next.disabled=i===sections.length-1;
        if(focus){
            const heading=sections[i].querySelector('h2');
            heading.tabIndex=-1;
            heading.focus();
        }
    }
    buttons.forEach((button,k)=>button.onclick=()=>open(k,true));
    back.onclick=()=>open(index-1,true);
    next.onclick=()=>open(index+1,true);
    nav.hidden=pager.hidden=false;
    open(0,false);
})();
</script>
@endsection
