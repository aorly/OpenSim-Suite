<style>
#board-editor .board-studio{display:grid;grid-template-columns:minmax(380px,42%) minmax(0,1fr);gap:18px;align-items:start;margin-block:16px}
#board-editor .board-grid{margin:0;grid-template-columns:minmax(0,1fr)}
#board-editor .board-controls{justify-content:end}
#board-editor article{grid-template-columns:1fr}
#board-editor .board-title b{font-weight:600}
#board-editor article:has(.board-options:not([hidden])){box-shadow:0 0 0 2px var(--accent)}
#board-editor .board-options{grid-template-columns:repeat(2,minmax(0,1fr))}
#board-editor .board-options input[type=color]{display:block;width:100%;height:39px;background:white;border:1px solid var(--line);border-radius:8px;cursor:pointer}
#board-editor .board-help{color:var(--muted);align-self:center}
#board-preview{grid-column:2;grid-row:1;position:sticky;top:118px;background:white;border-radius:16px;padding:12px;box-shadow:0 6px 24px #1437530a}
#board-preview .board-line{justify-content:space-between}
#board-preview button[aria-pressed=true]{background:var(--accent);color:white}
#board-preview small{display:block;color:var(--muted);margin:8px 0}
#board-viewport{background:#dbe5ed;overflow:hidden;border-radius:10px;height:clamp(300px,calc(100vh - 270px),960px);position:relative}
#board-viewport iframe{border:0;position:absolute;top:0;left:50%;transform-origin:top left;max-width:none;background:white}
@media(max-width:980px){
 #board-editor .board-studio{grid-template-columns:minmax(0,1fr)}
 #board-preview{grid-column:1;top:0;z-index:5;padding:8px}
 #board-viewport{height:27vh}
 #board-editor .board-actions{position:static}
}
@media(max-width:480px){
 #board-editor .board-options{grid-template-columns:minmax(0,1fr)}
 #board-preview strong{display:none}
}
</style>
<aside id="board-preview">
<div class="board-line"><strong>Live preview</strong><div class="board-line">
<button type="button" class="btn btn-sm" data-screen="1280" aria-pressed="true">Desktop</button>
<button type="button" class="btn btn-sm" data-screen="390" aria-pressed="false">Phone</button>
<button type="button" class="btn btn-sm" id="board-dark" aria-pressed="false">Dark</button>
</div></div>
<small id="board-state" role="status">Loading your pilot data…</small>
<div id="board-viewport"><iframe title="Live Horizon preview" src="{{ route('frontend.dashboard.index',['dashboard_canvas'=>1]) }}"></iframe></div>
</aside>
@verbatim
<script>
(()=>{
 const frame=document.querySelector('#board-viewport iframe'), viewport=frame.parentElement;
 const status=document.getElementById('board-state'), form=document.getElementById('board-editor');
 const dark=document.getElementById('board-dark');
 let doc,board,cache,width=1280,pending;
 function size(){
    const scale=Math.min(1,viewport.clientWidth/width);
    frame.style.width=width+'px';
    frame.style.height=Math.ceil(viewport.clientHeight/scale)+'px';
    frame.style.transform='scale('+scale+') translateX(-50%)';
 }
 new ResizeObserver(size).observe(viewport);
 document.querySelectorAll('[data-screen]').forEach(btn=>btn.onclick=()=>{
    width=Number(btn.dataset.screen);
    document.querySelectorAll('[data-screen]').forEach(el=>el.setAttribute('aria-pressed',String(btn===el)));
    size();update();
 });
 dark.onclick=()=>{
    const active=dark.getAttribute('aria-pressed')!=='true';
    dark.setAttribute('aria-pressed',String(active));
    if(doc)doc.documentElement.dataset.bsTheme=active?'dark':'light';
 };
 function draw(){
    const cards=Array.from(form.querySelectorAll('article[data-id]'));
    const used=new Set();
    for(const card of cards){
       const id=card.dataset.id, zone=card.closest('section').dataset.area;
       const get=name=>form.elements.namedItem('widgets['+id+']['+name+']')?.value.trim()||'';
       const custom=id.startsWith('custom-');
       if(custom)card.querySelector('.board-title b').textContent=get('title')||'Custom card';
       if(!board||zone==='off')continue;
       if(custom&&!cache.has(id)){
          cache.set(id,doc.getElementById('hz-custom-template').content.firstElementChild.cloneNode(true));
       }
       const node=cache.get(id);
       if(!node)continue;
       used.add(id);
       node.dataset.widget=id;
       node.dataset.size=get('width');
       node.dataset.height=get('height');
       node.dataset.spacing=get('spacing');
       node.dataset.skin=get('style');
       node.dataset.corners=get('corners');
       node.style.setProperty('--card-accent',get('accent'));
       if(custom){
          node.querySelector('h2 span').textContent=get('title')||'Custom card';
          node.querySelector('i').className='bi bi-'+get('icon');
          node.querySelector('i').hidden=get('icon')==='none';
          node.querySelector('.hz-custom>div').textContent=get('body');
          node.querySelector('a').textContent=get('button');
          node.querySelector('a').hidden=!get('button')||!get('url');
       }else{
          const h=node.querySelector(id==='hero'?'h1':'h2');
          if(h&&(id!=='hero'||h.querySelector('br'))){
             const label=Array.from(h.childNodes).find(n=>n.nodeType===3&&n.textContent.trim());
             if(label){
                if(!h.dataset.label)h.dataset.label=label.textContent;
                label.textContent=get('title')?' '+get('title'):h.dataset.label;
             }
          }
          if(id==='notice')node.querySelector('.hz-notice>div').textContent=form.elements.message.value;
          if(get('count')){
             node.querySelectorAll(id==='news'?'.card-body>div':'tbody>tr').forEach((el,i)=>el.hidden=i>=Number(get('count')));
          }
       }
       const target=board.querySelector('[data-zone="'+zone+'"]');
       target.append(node);
    }
    if(!board)return;
    for(const [id,node] of cache)if(!used.has(id))node.remove();
    status.textContent='Your pilot data · Empty and inactive cards stay hidden';
    const current=document.activeElement?.closest?.('article[data-id]');
    if(current){
       const widget=cache.get(current.dataset.id);
       if(widget?.offsetHeight){
          const zone=widget.closest('[data-zone]');
          if(widget.dataset.size!=='full' && widget.offsetWidth>=zone.clientWidth-1)
             status.textContent='Stacked to full width here. Move to a wider area to share a row.';
          const rect=widget.getBoundingClientRect();
          if(rect.top<0||rect.bottom>frame.contentWindow.innerHeight)frame.contentWindow.scrollBy(0,rect.top-18);
       }else if(current.closest('section').dataset.area!=='off'){
          status.textContent='This widget has no activity for your pilot right now.';
       }
    }
 }
 function update(){
    cancelAnimationFrame(pending);
    pending=requestAnimationFrame(draw);
 }
 form.addEventListener('board-update',update);
 function attach(){
    doc=frame.contentDocument;
    board=doc?.querySelector('[data-canvas]');
    if(!board){status.textContent='Preview unavailable. Check your admin session and the active Horizon layout.';return}
    doc.documentElement.dataset.bsTheme=dark.getAttribute('aria-pressed')==='true'?'dark':'light';
    cache=new Map(Array.from(board.querySelectorAll('[data-widget]'),node=>[node.dataset.widget,node]));
    size();update();
 }
 frame.addEventListener('load',attach);
 document.addEventListener('DOMContentLoaded',()=>{if(frame.contentDocument?.querySelector('[data-canvas]'))attach()});
})();
</script>
@endverbatim
