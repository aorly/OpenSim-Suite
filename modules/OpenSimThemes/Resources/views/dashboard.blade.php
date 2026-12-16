@extends('opensimcore::admin-layout')
@section('title','Dashboard editor')
@section('os_intro')Arrange Horizon for all pilots. Drag a card or open its settings to change placement.@endsection
@section('os_actions')
<a href="{{ route('opensimthemes.admin.index') }}">Pilot themes</a>
<a href="{{ route('frontend.dashboard.index') }}" target="_blank" rel="noopener">Live dashboard ↗</a>
@if($draft)<a class="btn-primary" href="{{ route('frontend.dashboard.index',['dashboard_preview'=>1]) }}" target="_blank" rel="noopener">Preview saved draft ↗</a>@endif
@endsection
@section('os_body')
@if(session('theme_result'))<p role="status" class="alert alert-info">{{ session('theme_result') }}</p>@endif
@if($errors->any())<p role="alert" class="alert alert-danger">{{ $errors->first() }}</p>@endif
@if(setting('general.theme','seven')!=='horizon')<p role="alert">Activate Horizon in Pilot themes to display this layout.</p>@endif
<style>
#board-editor{--board-tint:#edf5fb}
#board-editor .board-line{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#board-editor .board-actions{justify-content:space-between;position:sticky;top:0;z-index:4;padding:12px;background:white;box-shadow:0 6px 22px #14375310;border-radius:12px}
#board-editor .board-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-block:16px}
#board-editor section{background:#e2edf5;border-radius:16px;padding:14px;min-width:0}
#board-editor section:not([data-area=main],[data-area=side]){grid-column:1/-1}
#board-editor section[data-area=off]{background:#e5e9ef}
#board-editor .board-list{display:grid;gap:7px;min-height:44px}
#board-editor .board-list:empty:after{content:"Drop widgets here";color:#52657b;text-align:center;padding:10px}
#board-editor section.drag-over{outline:2px dashed var(--accent)}
#board-editor article{background:white;border-radius:10px;padding:9px 10px;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:6px;min-width:0}
#board-editor article.dragging{opacity:.5}
#board-editor .board-title{cursor:grab;min-width:0;overflow-wrap:anywhere;display:flex;align-items:center;gap:10px;font-weight:650}
#board-editor .board-title span{display:grid;place-items:center;flex:none;width:31px;height:31px;border-radius:8px;background:var(--board-tint);color:#075988;font-size:17px}
#board-editor .board-controls{gap:4px}
#board-editor .board-controls button{min-width:32px;padding:5px 8px;min-height:32px}
#board-editor .board-options{grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr));gap:10px;padding:10px 4px}
#board-editor .board-options label{min-width:0}
#board-editor .board-options label:has(textarea){grid-column:1/-1}
#board-editor [data-area=off] [data-act]:is([data-act=up],[data-act=down]){display:none}
#board-editor .board-heading{justify-content:space-between;margin-bottom:10px}
#board-editor .board-heading h2{margin:0;font-size:16px}
#board-editor .board-heading small{color:#465f78}
@media(max-width:1150px){#board-editor .board-grid{grid-template-columns:minmax(0,1fr)}}
@media(max-width:620px){#board-editor article{grid-template-columns:1fr}#board-editor .board-actions{position:static}#board-editor .board-controls{justify-content:end}}
</style>
@php
$items=$layout['items'];
$customEntry=\Modules\OpenSimThemes\Services\Dashboard::CUSTOM;
foreach(array_merge(array_keys($items),array_column((array)old('widgets',[]),'key')) as $candidate)
    if(is_string($candidate) && \Modules\OpenSimThemes\Services\Dashboard::custom($candidate)) $catalog[$candidate]=$customEntry;
if(is_array(old('widgets'))){
    $items=[];
    foreach(old('widgets') as $row){
        if(is_string($row['key']??null) && is_string($row['area']??null) && isset($catalog[$row['key']],$areas[$row['area']]))
            $items[$row['key']]=$row;
    }
}
foreach($catalog as $id=>$entry) if(!str_starts_with($id,'custom-')) $items[$id]??=['area'=>'off'];
@endphp
<form id="board-editor" action="{{ route('opensimthemes.admin.dashboard.save') }}" method="post">
@csrf
<div class="board-actions board-line">
<div><strong>{{ $draft?'Shared draft':'Published layout' }}</strong> · <span id="board-count" aria-live="polite"></span></div>
<div class="board-line">
<a class="btn" href="#board-off">Widget library</a>
<button class="btn" type="button" id="board-create">+ Custom widget</button>
<button class="btn" name="operation" value="draft">Save draft</button>
<button class="btn btn-primary" name="operation" value="publish">Publish layout</button>
</div></div>
<div class="board-studio">
@include('opensimthemes::board-preview')
<div class="board-grid">
@foreach($areas as $area=>$heading)
<section id="board-{{ $area }}" data-area="{{ $area }}">
<div class="board-heading board-line"><h2>{{ $heading }}</h2><small>{{ ['top'=>'Above both columns','main'=>'Left on desktop','side'=>'Right on desktop','bottom'=>'Below both columns','off'=>'Hidden from pilots'][$area] }}</small></div>
<div class="board-list">
@foreach($items as $id=>$row)
@continue($row['area']!==$area)
@php([$name,$default,$icon]=$catalog[$id])
@include('opensimthemes::board-item',['custom'=>str_starts_with($id,'custom-')])
@endforeach
</div>
</section>
@endforeach
</div>
</div>
<template id="board-new">
@include('opensimthemes::board-item',['id'=>'custom-NEW','row'=>[],'name'=>'Custom card','icon'=>'✦','default'=>'off','custom'=>true])
</template>
<div class="board-line">
<button class="btn" type="button" id="board-reset">Restore defaults</button>
@if($draft)<button class="btn btn-danger" name="operation" value="discard" formnovalidate>Discard saved draft</button>@endif
</div>
<p class="mt-3">Save a draft to preview it with your pilot data. Cards with no relevant activity stay hidden. The leave warning always appears when applicable.</p>
</form>
@verbatim
<script>
(()=>{
 const form=document.querySelector('#board-editor');
 const all=()=>Array.from(form.querySelectorAll('article'));
 const list=zone=>form.querySelector('#board-'+zone+' .board-list');
 const zoneOf=card=>card.closest('section').dataset.area;
 const control=(card,key)=>card.querySelector('[data-act="'+key+'"]');
 const allowed=(card,zone)=>Array.from(card.querySelector('select').options).some(o=>o.value===zone);
 let dirty=false,drag=null;
 function refresh(modified=true){
    if(modified)dirty=true;
    form.dispatchEvent(new Event('board-update'));
    for(const card of all()){
       const zone=zoneOf(card);
       card.querySelector('select').value=zone;
       control(card,'up').disabled=!card.previousElementSibling;
       control(card,'down').disabled=!card.nextElementSibling;
       const toggle=control(card,'toggle');
       toggle.textContent=zone==='off'?'Add':'Remove';
       toggle.classList.toggle('btn-primary',zone==='off');
    }
    document.getElementById('board-count').textContent=(all().length-list('off').children.length)+' widgets'+(dirty?' · Unsaved':'');
 }
 function open(card,show){
    card.querySelector('.board-options').hidden=!show;
    control(card,'settings').setAttribute('aria-expanded',String(show));
 }
 function move(card,zone,before=null){
    if(!allowed(card,zone))return;
    list(zone).insertBefore(card,before);
    refresh();
    card.scrollIntoView({block:'nearest'});
 }
 form.addEventListener('input',e=>{if(e.target.tagName!=='SELECT')refresh()});
 form.addEventListener('change',e=>{
    if(e.target.matches('[data-placement]'))move(e.target.closest('article'),e.target.value);
    else refresh();
 });
 form.addEventListener('click',e=>{
    const card=e.target.closest('article');
    if(!card)return;
    const zone=zoneOf(card);
    switch(e.target.dataset.act){
       case 'delete':
          if(confirm('Permanently remove this custom widget from the editor?')){card.remove();refresh()}
          break;
       case 'up':move(card,zone,card.previousElementSibling);control(card,'settings').focus();break;
       case 'down':move(card,zone,card.nextElementSibling.nextElementSibling);control(card,'settings').focus();break;
       case 'settings':open(card,card.querySelector('.board-options').hidden);break;
       case 'toggle':
          const add=zone==='off';
          open(card,add);
          move(card,add?(card.dataset.previous||(card.dataset.default==='off'?'top':card.dataset.default)):'off');
          if(!add)card.dataset.previous=zone;
          if(add)(card.querySelector('textarea')||card.querySelector('select')).focus();
          break;
    }
 });
 document.getElementById('board-create').onclick=()=>{
    if(all().filter(card=>card.dataset.id.startsWith('custom-')).length>=12)return alert('You can create up to 12 custom widgets.');
    const id='custom-'+Array.from(crypto.getRandomValues(new Uint8Array(6)),n=>n.toString(16).padStart(2,'0')).join('');
    const card=document.getElementById('board-new').content.firstElementChild.cloneNode(true);
    card.dataset.id=id;
    card.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace('custom-NEW',id));
    card.querySelector('[type=hidden]').value=id;
    card.querySelector('.board-options').id='options-'+id;
    control(card,'settings').setAttribute('aria-controls','options-'+id);
    list('top').prepend(card);
    open(card,true);
    refresh();
    card.querySelector('[data-title]').focus();
 };
 form.addEventListener('dragstart',e=>{
    drag=e.target.closest('article');
    if(!drag)return;
    if(e.target.closest('.board-options')){drag=null;e.preventDefault();return;}
    e.dataTransfer.setData('text/plain',drag.dataset.id);
    drag.classList.add('dragging');
 });
 form.addEventListener('dragover',e=>{
    const zone=e.target.closest('section');
    if(!drag||!zone||!allowed(drag,zone.dataset.area))return;
    e.preventDefault();
    zone.classList.add('drag-over');
 });
 form.addEventListener('dragleave',e=>{
    const zone=e.target.closest('section');
    if(zone&&!zone.contains(e.relatedTarget))zone.classList.remove('drag-over');
 });
 form.addEventListener('drop',e=>{
    const zone=e.target.closest('section');
    if(!zone||!drag)return;
    e.preventDefault();
    const before=Array.from(zone.querySelectorAll('article')).find(card=>card!==drag&&card.getBoundingClientRect().top+card.offsetHeight/2>e.clientY);
    move(drag,zone.dataset.area,before||null);
 });
 form.addEventListener('dragend',()=>{
    form.querySelectorAll('.dragging,.drag-over').forEach(el=>el.classList.remove('dragging','drag-over'));
    drag=null;
 });
 document.getElementById('board-reset').onclick=()=>{
    if(!confirm('Reset layout, styling and text, including removing custom widgets from this editor?'))return;
    for(const card of all().sort((a,b)=>a.dataset.order-b.dataset.order)){
       if(card.dataset.id.startsWith('custom-')){card.remove();continue}
       list(card.dataset.default).append(card);
       delete card.dataset.previous;
       open(card,false);
       card.querySelectorAll('input:not([type=hidden]),textarea').forEach(el=>el.value=el.type==='color'?'#1756C5':el.dataset.limit||'');
       card.querySelectorAll('select:not([data-placement])').forEach(el=>el.selectedIndex=0);
    }
    refresh();
 };
 form.addEventListener('invalid',e=>open(e.target.closest('article'),true),true);
 form.onsubmit=e=>{
   if(e.submitter?.value==='discard'&&!confirm('Discard this shared draft?'))return false;
   if(e.submitter?.value==='publish'&&!confirm('Publish this dashboard for all Horizon pilots?'))return false;
   dirty=false;
 };
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
 refresh(false);
})();
</script>
@endverbatim
@endsection
