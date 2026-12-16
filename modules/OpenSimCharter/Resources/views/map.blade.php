@section('css')
    @parent
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endsection
<style>
@verbatim
.oc-mapped {display:grid;grid-template-columns:minmax(0,1.65fr) minmax(340px,1fr);gap:18px;align-items:start}
.oc-mapped .oc-grid {grid-template-columns:minmax(0,1fr)}
.oc-mapped .oc-mission {gap:12px}
.oc-mapped .oc-mission[hidden],.oc-mapped [hidden] {display:none!important}
.oc-mapped .oc-mission h2 {font-size:19px}
.oc-map-frame {position:sticky;top:80px;min-width:0;padding:12px}
#oc-map {isolation:isolate;border-radius:12px;height:clamp(355px,58vh,670px);background:var(--sky,#e7eef7)}
#oc-map .leaflet-tooltip {background:#132945;color:white;border:0;border-radius:6px;box-shadow:none;padding:3px 7px;font-size:12px;font-weight:650}
#oc-map .leaflet-tooltip:before {display:none}
html[data-bs-theme=dark] #oc-map .leaflet-tile-pane {filter:invert(1) hue-rotate(180deg) brightness(1.3) saturate(.55)}
.oc-map-bar {display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:4px 0 12px}
.oc-map-bar select {flex:1;min-width:130px;width:auto}
.oc-map-frame output,.oc-map-frame small {display:block;padding:10px 4px 0;font-size:13px;color:var(--oc-muted)}
.oc-locate {background:none;border:0;color:var(--oc-link);padding:4px 0;font-weight:600}
.oc-locate:hover {text-decoration:underline}
@media(max-width:900px){
    .oc-mapped {grid-template-columns:minmax(0,1fr)}
    .oc-map-frame {position:static}
    #oc-map {height:clamp(280px,42vh,410px)}
}
@endverbatim
</style>
<section class="card border-0 oc-map-frame" aria-label="Charter routes">
    <div class="oc-map-bar" hidden>
        <select class="form-select" id="oc-route" aria-label="Filter this page by route or airport" aria-controls="oc-missions">
            <option value="">All routes</option>
        </select>
        <button type="button" class="btn btn-outline-primary" id="oc-reset">Show all</button>
    </div>
    <div id="oc-map" aria-label="Charter airport connections"></div>
    <output id="oc-summary" aria-live="polite"></output>
    <small id="oc-tiles" hidden>Some background tiles could not load.</small>
    <small>Direct connections only. Select an airport or line to see matching missions on this page.</small>
</section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const coords=@json($coordinates);
    const panel=document.querySelector('.oc-map-frame'),canvas=document.getElementById('oc-map');
    const select=document.getElementById('oc-route'),status=document.getElementById('oc-summary');
    const cards=[...document.querySelectorAll('#oc-missions .oc-mission')];
    const groups=new Map(), airports=new Set();
    let missing=0;
    for(const card of cards){
        const {from,to}=card.dataset;
        if(!Array.isArray(coords[from]) || !Array.isArray(coords[to])){missing++;continue}
        const key=[from,to].sort().join(' ↔ ');
        card.dataset.pair=key;
        if(!groups.has(key))groups.set(key,{from,to,count:0});
        groups.get(key).count++;
        airports.add(from);airports.add(to);
    }
    function unavailable(message){
        canvas.hidden=true;
        status.textContent=message;
    }
    if(!groups.size)return unavailable('No complete airport coordinates for this page.');
    if(!window.L)return unavailable('Map unavailable. All missions remain listed.');
    const map=L.map(canvas,{scrollWheelZoom:false});
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
        maxZoom:19,attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
    }).on('tileerror',()=>document.getElementById('oc-tiles').hidden=false).addTo(map);
    // Keep airports near the date line together by placing the largest longitude gap outside the view.
    const longitudes=[...airports].map(code=>coords[code][1]).sort((a,b)=>a-b);
    let start=longitudes[0],gap=start+360-longitudes[longitudes.length-1];
    longitudes.slice(1).forEach((value,i)=>{
        if(value-longitudes[i]>gap){gap=value-longitudes[i];start=value}
    });
    const point=code=>{const [lat,lon]=coords[code];return [lat,lon<start?lon+360:lon]};
    const addOptions=(title,values)=>{
        const group=document.createElement('optgroup');group.label=title;
        values.forEach(([value,text])=>group.append(new Option(text,value)));
        select.append(group);
    };
    addOptions('Connections',[...groups].map(([key,g])=>[key,key+' · '+g.count]));
    addOptions('Airports',[...airports].sort().map(code=>[code,code]));
    function focus(key){
        select.value=key;
        const bounds=L.latLngBounds([]);
        for(const [pair,g] of groups){
            const active=!key || pair===key || key===g.from || key===g.to;
            g.line.setStyle({opacity:active ? .94 : .18,weight:active?4:2});
            if(active)bounds.extend(g.line.getBounds());
        }
        let count=0;
        for(const card of cards){
            card.hidden=!!key && ![card.dataset.pair,card.dataset.from,card.dataset.to].includes(key);
            if(!card.hidden)count++;
        }
        status.textContent=count+' of '+cards.length+' missions · '+groups.size+' connections on page'+(missing?' · '+missing+' unmapped':'');
        if(bounds.isValid())map.fitBounds(bounds,{padding:[50,54],maxZoom:10,animate:false});
    }
    for(const [key,g] of groups){
        const a=point(g.from),b=point(g.to);
        b[1]+=360*Math.round((a[1]-b[1])/360);
        const label=document.createElement('span');label.textContent=key+' · '+g.count;
        g.line=L.polyline([a,b],{color:'#2875dc',weight:4}).addTo(map).bindTooltip(label,{sticky:true}).on('click',()=>focus(key));
    }
    const markers=[...airports].sort((a,b)=>coords[b][0]-coords[a][0]).map(code=>{
        const label=document.createElement('span');label.textContent=code;
        const marker=L.circleMarker(point(code),{radius:7,weight:2,color:'white',fillColor:'#1756c5',fillOpacity:1})
            .addTo(map).on('click',()=>focus(code));
        return {marker,label};
    });
    function placeLabels(){
        const used=[];
        for(const {marker,label} of markers){
            const pos=map.latLngToContainerPoint(marker.getLatLng());
            const slot=[['top',0,-24],['bottom',0,24],['left',-42,0],['right',42,0]].find(([,dx,dy])=>
                !used.some(([x,y])=>Math.abs(pos.x+dx-x)<64 && Math.abs(pos.y+dy-y)<28));
            const [direction,dx,dy]=slot || ['top',0,-24];
            if(slot)used.push([pos.x+dx,pos.y+dy]);
            marker.unbindTooltip().bindTooltip(label,{permanent:!!slot,direction,offset:[Math.sign(dx)*9,Math.sign(dy)*9]});
        }
    }
    map.on('zoomend',placeLabels);
    for(const card of cards){
        const button=card.querySelector('.oc-locate');
        if(!button)continue;
        button.hidden=false;
        button.onclick=()=>{
            focus(card.dataset.pair);
            panel.scrollIntoView({block:'center'});
        };
    }
    select.onchange=()=>focus(select.value);
    document.getElementById('oc-reset').onclick=()=>focus('');
    select.parentElement.hidden=false;
    map.invalidateSize();
    focus('');
    placeLabels();
});
</script>
