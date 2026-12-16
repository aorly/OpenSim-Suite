@extends('opensimcore::admin-layout')
@section('title','Menu editor')
@section('os_intro')Organize Horizon links and preview the menu for pilots and guests.@endsection
@section('os_actions')
<a href="{{ route('opensimthemes.admin.index') }}">Pilot themes</a>
<a href="{{ route('frontend.dashboard.index') }}" target="_blank" rel="noopener">View dashboard ↗</a>
@endsection
@section('os_body')
@if(session('theme_result'))<p role="status">{{ session('theme_result') }}</p>@endif
@foreach($errors->all() as $message)<p role="alert" class="alert alert-danger">{{ $message }}</p>@endforeach
<details class="os-panel"><summary>Layout, logo &amp; branding</summary>
<form class="os-panel" action="{{ route('opensimthemes.admin.navigation.save') }}" method="post" enctype="multipart/form-data" id="hn-brand">
    @csrf
    <h2>Layout and branding</h2>
    <div class="os-grid">
        <div>
            <div class="os-actions">
                @foreach(['sidebar'=>'Sidebar','top'=>'Top bar'] as $key=>$label)
                    <label><input type="radio" name="layout" value="{{ $key }}" @checked($hzNav['layout']===$key)> {{ $label }}</label>
                @endforeach
            </div>
            <label>Airline name<input name="brand" maxlength="48" value="{{ $hzNav['brand'] }}" placeholder="{{ config('app.name') }}"></label>
            <label>Logo · PNG, JPEG or WebP up to 256 KB<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
            <label><input type="checkbox" name="logoOnly" value="1" @checked($hzNav['logoOnly'])> Show logo without airline name</label>
            @if($hzNav['logo'])<label><input type="checkbox" name="clear" value="1"> Remove logo</label>@endif
        </div>
        <div class="hn-preview" style="--hn-night:{{ app('horizon.styles')->active()['primary'] }}">
            <div><b><img alt="" @if($hzNav['logo']) src="{{ $hzNav['logo'] }}" @endif><span></span></b><span>Dashboard</span><span>Flights</span></div>
            <div>Welcome back</div>
        </div>
    </div>
    <button class="btn btn-primary" name="operation" value="brand">Save branding</button>
</form>
</details>
<section class="os-panel">
    <div class="hn-heading"><h2>Navigation</h2>
        <label>Preview as <select id="hn-as"><option value="pilot">Pilot</option><option value="guest">Guest</option></select></label>
    </div>
    <div id="hn-example" style="--hn-night:{{ app('horizon.styles')->active()['primary'] }}" aria-label="Menu preview"></div>
    <p>Choose a location to group a link. Use the arrows to reorder. Empty dropdowns stay hidden. Page permissions still apply.</p>
    <form method="post" action="{{ route('opensimthemes.admin.navigation.save') }}" id="hn-menu">
        @csrf
        <div class="os-actions hn-controls">
            <button type="button" class="btn" id="hn-group">+ Dropdown</button>
            <button type="button" class="btn" id="hn-add">+ Shortcut</button>
            <span role="status" id="hn-status"></span>
            <button class="btn btn-primary" name="operation" value="menu">Save menu</button>
        </div>
        <div id="hn-rows">@include('horizontemplates::horizon-links',['editing'=>true])</div>
        <input type="hidden" name="complete" value="yes">
    </form>
    <form action="{{ route('opensimthemes.admin.navigation.save') }}" method="post" onsubmit="return confirm('Remove dropdowns and custom links and restore the original menu?')">
        @csrf
        <button class="btn os-remove" name="operation" value="reset">Restore original menu</button>
    </form>
</section>
<template id="hn-folder">
    @include('opensimthemes::rows',['rows'=>['group-new'=>['title'=>'Dropdown name','group'=>true]]])
</template>
<template id="hn-new">
    @include('opensimthemes::rows',['rows'=>['custom-new'=>['title'=>'Shortcut name','label'=>'','url'=>'','custom'=>true,'audience'=>'pilot']]])
</template>
<style>
.hn-preview{border-radius:16px;background:#eef2f8;overflow:hidden;display:flex;flex-direction:column;min-height:180px;align-self:start}
.hn-preview.side{flex-direction:row}
.hn-preview>div{padding:18px;overflow-wrap:anywhere;min-width:0}
.hn-preview>div:first-child{display:flex;flex-wrap:wrap;gap:14px;align-items:center;color:white;background:var(--hn-night)}
.hn-preview.side>div:first-child{flex-direction:column;align-items:start;max-width:49%}
.hn-preview b{display:flex;align-items:center;gap:6px;max-width:100%;color:white}
.hn-preview img{max-width:100px;max-height:44px;min-width:0;object-fit:contain}
.hn-preview img:not([src]){display:none}
#hn-example details summary{list-style:none}
.hn-heading,.hn-controls,#hn-example,.hn-move{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.hn-heading{justify-content:space-between}
#hn-example{background:var(--hn-night);padding:14px;border-radius:14px;margin:12px 0;color:white;gap:6px}
#hn-example>span,#hn-example details summary,#hn-example details div{padding:9px 12px;color:white;font-size:14px;overflow-wrap:anywhere}
#hn-example details{max-width:100%;margin:0;position:relative;background:#ffffff16;border-radius:10px}
#hn-example details summary{color:white;cursor:pointer}
#hn-example details div{border-top:1px solid #ffffff24}
#hn-example details div span{display:block;padding:5px}
#hn-menu .hn-controls{position:sticky;top:62px;background:white;z-index:3;padding:10px 0 14px}
#hn-menu .hn-controls .btn-primary{margin-left:auto}
.hn-row{padding:14px;border:1px solid var(--line);border-radius:13px;margin:10px 0;background:white;scroll-margin-block:110px}
.hn-row[data-kind=group]{background:#edf5fc;border-color:#c5dced}
.hn-row[data-hidden=true]{border-style:dashed;background:#f2f4f7}
.hn-children{margin-left:26px}
.hn-children:empty:after{display:block;content:"Choose this dropdown in a link’s Location menu or add a shortcut below.";padding:16px 0;color:var(--muted)}
.hn-line,.hn-dest{display:grid;align-items:end;grid-template-columns:86px minmax(0,1.3fr) minmax(0,1fr) minmax(102px,.6fr) auto;gap:10px}
.hn-dest{grid-template-columns:minmax(0,2fr) minmax(0,1fr);margin:10px 0 0 96px}
.hn-target{display:block;overflow-wrap:anywhere;color:var(--muted);margin:6px 0 0 96px}
.hn-count{align-self:center;font-weight:600;color:#205881}
.hn-row label,.os-admin .hn-row input,.os-admin .hn-row select{margin-bottom:0!important;min-width:0}
.os-admin .hn-move .btn{min-width:38px;padding:6px;font-size:18px}
@media(max-width:1150px){.hn-line{grid-template-columns:repeat(2,minmax(0,1fr))}.hn-target,.hn-dest{margin-left:0}.hn-children{margin-left:0}}
@media(max-width:600px){.hn-line,.hn-dest{grid-template-columns:1fr}.hn-row{padding:10px}#hn-menu .hn-controls{position:static}}
</style>
<script>
(()=>{
    const brand=document.getElementById('hn-brand'), fields=brand.elements;
    const preview=brand.querySelector('.hn-preview'), img=preview.querySelector('img');
    const original=img.getAttribute('src');
    let objectURL;
    function refreshBrand(){
        preview.classList.toggle('side',fields.layout.value==='sidebar');
        const src=fields.clear?.checked?null:(objectURL||original);
        if(src) img.src=src; else img.removeAttribute('src');
        preview.querySelector('b span').textContent=src&&fields.logoOnly.checked?'':fields.brand.value||fields.brand.placeholder;
    }
    fields.logo.addEventListener('change',()=>{
        if(objectURL) URL.revokeObjectURL(objectURL);
        const file=fields.logo.files[0];
        objectURL=file&&['image/png','image/jpeg','image/webp'].includes(file.type)?URL.createObjectURL(file):null;
        if(fields.clear && file) fields.clear.checked=false;
        refreshBrand();
    });
    brand.addEventListener('input',refreshBrand);
    // Stock phpVMS uses iCheck, which emits its own event for radio buttons.
    window.addEventListener('load',()=>{
        if(window.jQuery) window.jQuery(brand).on('ifChanged','input',refreshBrand);
    });
    refreshBrand();
    const rows=document.getElementById('hn-rows'), status=document.getElementById('hn-status');
    const example=document.getElementById('hn-example'), audience=document.getElementById('hn-as');
    const groups=()=>Array.from(rows.querySelectorAll('[data-kind=group]'));
    const key=row=>row.querySelector('[data-key]').value;
    const label=row=>row.querySelector('[data-label]').value.trim()||row.querySelector('[data-label]').placeholder;
    const visible=row=>row.querySelector('[data-hide]').value==='0';
    const children=row=>row.querySelector('.hn-children');
    const all=()=>Array.from(rows.querySelectorAll('.hn-row'));
    function options(){
        const folders=groups();
        for(const select of rows.querySelectorAll('[data-parent]')){
            const current=select.dataset.initial??select.value;
            delete select.dataset.initial;
            select.replaceChildren(new Option('Main menu',''));
            folders.forEach(g=>select.add(new Option(label(g),key(g))));
            select.value=folders.some(g=>key(g)===current)?current:'';
        }
    }
    function sample(row){
        if(!visible(row))return null;
        if(row.dataset.kind==='group'){
            const links=Array.from(children(row).children).map(sample).filter(Boolean);
            if(!links.length)return null;
            const menu=document.createElement('details'), title=document.createElement('summary'), box=document.createElement('div');
            title.textContent=label(row)+' ▾';
            box.append(...links);
            menu.dataset.id=key(row);
            menu.append(title,box);
            return menu;
        }
        const access=row.querySelector('[data-access]')?.value||row.dataset.audience;
        if(access!=='all' && access!=='page' && access!==audience.value)return null;
        const el=document.createElement('span');
        el.textContent=label(row);
        return el;
    }
    function refresh(){
        const nodes=Array.from(rows.children).map(sample).filter(Boolean);
        const expanded=new Set(Array.from(example.querySelectorAll('details[open]'),el=>el.dataset.id));
        for(const node of nodes)if(expanded.has(node.dataset.id))node.open=true;
        example.replaceChildren(...nodes);
        if(!nodes.length)example.textContent='No visible links for this audience.';
        for(const row of all()){
            row.dataset.hidden=String(!visible(row));
            for(const dir of ['up','down']){
                const button=row.querySelector('[data-move='+dir+']');
                button.disabled=!(dir==='up'?row.previousElementSibling:row.nextElementSibling);
                button.setAttribute('aria-label','Move '+label(row)+' '+dir);
            }
            if(row.dataset.kind==='group')row.querySelector('.hn-count').textContent=children(row).childElementCount+' links';
        }
    }
    function relocate(select){
        const folder=groups().find(g=>key(g)===select.value);
        (folder?children(folder):rows).append(select.closest('.hn-row'));
    }
    options();
    for(const select of rows.querySelectorAll('[data-parent]'))if(select.value)relocate(select);
    refresh();
    let count=all().length,dirty=false;
    function changed(){
        dirty=true;
        status.textContent='Unsaved changes';
        refresh();
    }
    audience.onchange=refresh;
    rows.addEventListener('input',e=>{
        if(e.target.matches('[data-label]') && e.target.closest('.hn-row').dataset.kind==='group')options();
        changed();
    });
    rows.addEventListener('change',e=>{
        if(e.target.tagName!=='SELECT')return;
        if(e.target.matches('[data-parent]')){
            relocate(e.target);
            e.target.focus();
        }
        changed();
    });
    function add(group=false,folder=null){
        if(all().length>=120){status.textContent='Maximum of 120 items reached.';return}
        const row=document.getElementById(group?'hn-folder':'hn-new').content.firstElementChild.cloneNode(true);
        const index=count++;
        for(const input of row.querySelectorAll('[name]'))input.name=input.name.replace('links[0]','links['+index+']');
        row.querySelector('[data-key]').value=(group?'group-':'custom-')+Date.now()+'-'+index;
        if(folder){
            children(folder).append(row);
            row.querySelector('[data-parent]').dataset.initial=key(folder);
        }else rows.prepend(row);
        options();
        changed();
        row.querySelector('[data-label]').focus();
    }
    document.getElementById('hn-add').onclick=()=>add();
    document.getElementById('hn-group').onclick=()=>add(true);
    rows.addEventListener('click',event=>{
        const button=event.target.closest('button');
        if(!button)return;
        const row=button.closest('.hn-row');
        if(button.hasAttribute('data-child'))return add(false,row);
        if(button.hasAttribute('data-remove')){
            if(row.dataset.kind==='group'){
                if(children(row).childElementCount&&!confirm('Remove this dropdown and return its links to the main menu?'))return;
                row.before(...Array.from(children(row).children));
            }
            row.remove();
            options();
        }
        if(button.dataset.move==='up' && row.previousElementSibling)row.previousElementSibling.before(row);
        if(button.dataset.move==='down' && row.nextElementSibling)row.nextElementSibling.after(row);
        changed();
        if(button.dataset.move)row.querySelector('[data-label]').focus();
    });
    rows.closest('form').addEventListener('submit',()=>dirty=false);
    window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue=''}});
})();
</script>
@endsection
