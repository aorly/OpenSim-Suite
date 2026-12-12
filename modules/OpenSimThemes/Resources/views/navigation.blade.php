@extends('opensimcore::admin-layout')
@section('title','Logo & navigation')
@section('os_intro')Horizon pilot website · Smaller screens use a collapsible menu.@endsection
@section('os_actions')
<a href="{{ route('opensimthemes.admin.index') }}">Pilot themes</a>
<a href="{{ route('frontend.dashboard.index') }}" target="_blank" rel="noopener">View dashboard ↗</a>
@endsection
@section('os_body')
@if(session('theme_result'))<p role="status">{{ session('theme_result') }}</p>@endif
@foreach($errors->all() as $message)<p role="alert" class="alert alert-danger">{{ $message }}</p>@endforeach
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
<section class="os-panel">
    <h2>Menu links</h2>
    <p>Move links with the arrows. Leave a name blank to use its original label. Hiding a link only changes the menu.</p>
    <form method="post" action="{{ route('opensimthemes.admin.navigation.save') }}" id="hn-menu">
        @csrf
        <div id="hn-rows">@include('horizontemplates::horizon-links',['editing'=>true])</div>
        <input type="hidden" name="complete" value="yes">
        <div class="os-actions">
            <button type="button" class="btn" id="hn-add">+ Add shortcut</button>
            <button class="btn btn-primary" name="operation" value="menu">Save menu</button>
            <span role="status" id="hn-status"></span>
        </div>
    </form>
    <form action="{{ route('opensimthemes.admin.navigation.save') }}" method="post" onsubmit="return confirm('Remove custom links and restore the original menu?')">
        @csrf
        <button class="btn os-remove" name="operation" value="reset">Restore original menu</button>
    </form>
</section>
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
.hn-row{display:grid;align-items:center;grid-template-columns:90px minmax(140px,1fr) minmax(140px,1.3fr) 120px 78px 95px;gap:10px;padding-block:12px;border-top:1px solid var(--line)}
.hn-target{overflow-wrap:anywhere;color:var(--muted)}
.hn-row label,.os-admin .hn-row input,.os-admin .hn-row select{margin-bottom:0!important}
.hn-move{display:flex;gap:4px}
.os-admin .hn-move .btn{min-width:38px;padding:6px;font-size:18px}
#hn-menu .os-actions{margin-block:16px}
@media(max-width:1250px){.hn-row{grid-template-columns:1fr 1fr}.hn-target{grid-column:1/-1}}
@media(max-width:600px){.hn-row{grid-template-columns:1fr}}
</style>
<script>
(()=>{
    const brand=document.getElementById('hn-brand'), fields=brand.elements;
    const preview=brand.querySelector('.hn-preview'), img=preview.querySelector('img');
    const original=img.getAttribute('src');
    let objectURL;
    function refresh(){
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
        refresh();
    });
    brand.addEventListener('input',refresh);
    // Stock phpVMS uses iCheck, which emits its own event for radio buttons.
    window.addEventListener('load',()=>{
        if(window.jQuery) window.jQuery(brand).on('ifChanged','input',refresh);
    });
    refresh();
    const rows=document.getElementById('hn-rows'), status=document.getElementById('hn-status');
    rows.addEventListener('click',event=>{
        const button=event.target.closest('button');
        if(!button) return;
        const row=button.closest('.hn-row');
        if(button.hasAttribute('data-remove')){row.remove();status.textContent='Shortcut removed. Save to apply.';return}
        if(button.dataset.move==='up' && row.previousElementSibling) row.previousElementSibling.before(row);
        if(button.dataset.move==='down' && row.nextElementSibling) row.nextElementSibling.after(row);
        button.focus();
        status.textContent='Position '+(Array.from(rows.children).indexOf(row)+1)+' of '+rows.children.length;
    });
    let count=rows.children.length;
    document.getElementById('hn-add').onclick=()=>{
        const row=document.getElementById('hn-new').content.firstElementChild.cloneNode(true);
        const index=count++;
        for(const input of row.querySelectorAll('[name]')) input.name=input.name.replace('links[0]','links['+index+']');
        row.querySelector('input[type=hidden]').value='custom-'+Date.now()+'-'+index;
        rows.append(row);
        row.querySelector('input[maxlength]').focus();
    };
})();
</script>
@endsection
