@extends('opensimcore::admin-layout')
@section('title','Pilot themes')
@section('os_intro')Manage the pilot website. Administration keeps its own layout.@endsection
@section('os_actions')
<a href="{{ route('opensimthemes.admin.dashboard') }}">Dashboard editor</a>
<a class="btn-primary" href="{{ route('opensimthemes.admin.navigation') }}">Logo &amp; navigation</a>
<a href="{{ route('frontend.dashboard.index') }}" target="_blank" rel="noopener">Open dashboard ↗</a>
@endsection
@section('os_body')
@if(session('theme_result'))<p role="status">{{ session('theme_result') }}</p>@endif
@foreach($errors->all() as $message)<p role="alert" class="alert alert-danger">{{ $message }}</p>@endforeach
@php($planning=app('horizon.desk')->planning())
<section class="os-panel">
    <div class="os-actions">
        <h2>SimBrief</h2>
        <span class="os-tag {{ $planning['configured']?'os-good':'os-bad' }}">{{ $planning['configured']?'Configured':'Setup required' }}</span>
        <a href="{{ url('/admin/settings') }}">phpVMS settings ↗</a>
    </div>
    <p>{{ $planning['routes']?'Planning routes installed.':'Planning routes missing.' }}
        {{ $planning['key']?'API key present. Credentials have not been tested.':'Add a SimBrief API key in phpVMS settings to enable planning.' }}
        {{ $planning['bids']?'Only booked flights can be planned.':'' }}</p>
</section>
<section class="os-panel">
    <h2>Website layout</h2>
    <p>Seven parent · {{ $horizon['parent']?'Available':'Missing' }} · Layout folder · {{ $horizon['writable']?'Writable':'Read only' }}</p>
    @if($horizon['installed'])
        <p>Horizon · {{ count($horizon['missing']) }} missing files · {{ count($horizon['different']) }} different from this package</p>
        @if($horizon['missing'] || $horizon['different'])
            <details>
                <summary>Review template differences</summary>
                <p>Compare changed files with the bundled version before merging your customizations.</p>
                @foreach($horizon['missing'] as $path)<p>Missing · <code>{{ $path }}</code></p>@endforeach
                @foreach($horizon['different'] as $path)<p>Different · <code>{{ $path }}</code></p>@endforeach
            </details>
        @endif
        @if($horizon['missing'] && $horizon['writable'] && $horizon['parent'])
            <form method="post" action="{{ route('opensimthemes.admin.save') }}">
                @csrf
                <button class="btn" name="operation" value="repair">Restore missing Horizon files only</button>
            </form>
        @endif
    @endif
    <div class="os-actions">
        @foreach($installed as $layout)
            @if($layout===$current)
                <strong class="os-tag os-good">{{ ucfirst($layout) }} · Active</strong>
            @else
                <form method="post" action="{{ route('opensimthemes.admin.save') }}">
                    @csrf
                    <input type="hidden" name="theme" value="{{ $layout }}">
                    <button class="btn" name="operation" value="activate">Activate {{ ucfirst($layout) }}</button>
                </form>
            @endif
        @endforeach
        @foreach($packages as $package)
            <form method="post" action="{{ route('opensimthemes.admin.save') }}">
                @csrf
                <input type="hidden" name="theme" value="{{ $package }}">
                <button class="btn btn-primary" name="operation" value="install">Install {{ ucfirst($package) }}</button>
            </form>
        @endforeach
    </div>
    <details><summary>Install another layout</summary>
        <p>Place a reviewed Blade theme in <code>storage/app/opensim/theme-packages/theme-name/</code> on the server. Include theme.json and app.blade.php, then refresh. Blade runs server code. Only stage trusted files.</p>
    </details>
</section>
<section class="os-panel">
    <h2>Horizon styles</h2>
    <div class="hz-library">
        @foreach($styles as $id=>$item)
            <form method="post" action="{{ route('opensimthemes.admin.save') }}">
                @csrf
                <input type="hidden" name="style" value="{{ $id }}">
                <div class="hz-swatch" style="background:linear-gradient(110deg,{{ $item['primary'] }} 57%,{{ $item['action'] }} 57% 80%,{{ $item['accent'] }} 80%)"></div>
                <h3>{{ $item['name'] }}</h3>
                @if($selected===$id)
                    <span class="os-tag os-good">Selected</span>
                @else
                    <button class="btn" name="operation" value="select">Apply</button>
                    @if(str_starts_with($id,'style-'))<button class="btn os-remove" name="operation" value="remove">Remove</button>@endif
                @endif
            </form>
        @endforeach
    </div>
</section>
<div class="os-grid">
    <section class="os-panel">
        <h2>Create a style</h2>
        <form method="post" id="hz-editor" action="{{ route('opensimthemes.admin.save') }}">
            @csrf
            <label>Style name<input required maxlength="36" name="name" value="{{ old('name') }}" placeholder="Your airline"></label>
            <div class="os-actions">
                @foreach(['primary'=>'Navigation','action'=>'Buttons','accent'=>'Highlights'] as $field=>$label)
                    <label>{{ $label }}<input type="color" name="{{ $field }}" value="{{ old($field,$active[$field]) }}"><output></output></label>
                @endforeach
            </div>
            <label>Corner radius<input type="range" min="0" max="26" name="radius" value="{{ old('radius',$active['radius']) }}"></label>
            <label>Spacing<select name="density">
                @foreach(['regular','compact'] as $value)
                    <option value="{{ $value }}" @selected(old('density',$active['density'])===$value)>{{ ucfirst($value) }}</option>
                @endforeach
            </select></label>
            <button class="btn btn-primary" name="operation" value="save">Save as new style</button>
        </form>
    </section>
    <section class="os-panel">
        <h2>Live preview</h2>
        <div id="hz-example">
            <div><b>{{ config('app.name') }}</b><p>Dashboard</p><p>Flights</p><p>Logbook</p></div>
            <div><div><strong>Welcome back.</strong><span>Find a flight ↗</span></div><div>Last flight<br><strong>LPPT → LPPR</strong></div></div>
        </div>
        <p>Sample data. Save a copy, then apply it to Horizon when ready.</p>
    </section>
</div>
<section class="os-panel">
    <h2>Share styles</h2>
    <form method="post" action="{{ route('opensimthemes.admin.save') }}" enctype="multipart/form-data">
        @csrf
        <label>Horizon style file · JSON up to 8 KB<input required type="file" name="file" accept=".json,application/json"></label>
        <button class="btn" name="operation" value="import">Import style</button>
        <a class="btn" href="{{ route('opensimthemes.admin.export') }}">Export selected style</a>
    </form>
</section>
<style>
.hz-library{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(175px,100%),1fr));gap:18px}
.hz-swatch{height:60px;border-radius:10px;margin-bottom:12px}
#hz-editor input[type=color]{height:38px;width:86px;padding:2px;cursor:pointer}
#hz-editor output{font:13px monospace}
#hz-example{display:grid;grid-template-columns:30% 1fr;background:#eef2f8;overflow:hidden;border-radius:var(--round);font-size:clamp(11px,1vw,15px)}
#hz-example>div,#hz-example>div>div{padding:var(--pad);overflow-wrap:anywhere}
#hz-example>div:first-child,#hz-example>div:nth-child(2)>div:first-child{background:var(--nav);color:white}
#hz-example p{color:white;margin:20px 0}
#hz-example>div>div{background:white;border-radius:var(--round);margin-bottom:var(--pad);border-top:4px solid var(--glow)}
#hz-example strong{font-size:1.35em;color:inherit}
#hz-example span{display:block;width:fit-content;background:var(--button);color:white;padding:7px 12px;border-radius:var(--round);margin-top:20px}
</style>
<script>
(()=>{
    const form=document.querySelector('#hz-editor'), sample=document.querySelector('#hz-example');
    function preview(){
        const fields=form.elements;
        for(const [key,token] of [['primary','nav'],['accent','glow'],['action','button']]){
            sample.style.setProperty('--'+token,fields[key].value);
            fields[key].nextElementSibling.value=fields[key].value;
        }
        sample.style.setProperty('--round',fields.radius.value+'px');
        sample.style.setProperty('--pad',fields.density.value==='compact'?'10px':'16px');
    }
    form.addEventListener('input',preview);
    preview();
})();
</script>
@endsection
