<script>
(()=>{
    const el=id=>document.getElementById('bf-'+id);
    const points=@json($points);
    const select=el('waypoint'), status=el('status');
    let map,highlight,bounds;
    function inspect(index,focus){
        const p=points[index];
        select.value=index;
        el('readout').textContent=[p.via||p.role,p.alt,p.speed,p.time,!p.pos?'No position':''].filter(v=>v&&v!=='—').join(' · ');
        highlight?.remove();
        if(map && p.pos){
            highlight=L.circleMarker(p.pos,{radius:10,color:'#ea7420',weight:3,fill:false,interactive:false}).addTo(map);
            if(focus)map.panInside(p.pos,{padding:[40,45],animate:false});
        }
    }
    select.onchange=()=>inspect(+select.value,true);
    document.querySelectorAll('[data-fix]').forEach(button=>button.onclick=()=>{
        inspect(+button.dataset.fix,true);
        select.focus({preventScroll:true});
        el('map').scrollIntoView({block:'center'});
    });
    const copy=el('copy');
    if(copy)copy.onclick=async()=>{
        try{await navigator.clipboard.writeText(el('route-text').textContent);copy.textContent='Copied';}
        catch{const range=document.createRange();range.selectNodeContents(el('route-text'));window.getSelection().removeAllRanges();window.getSelection().addRange(range);copy.textContent='Route selected';}
        setTimeout(()=>copy.textContent='Copy route',2000);
    };
    const docPanel=el('document');
    el('open').onclick=()=>{docPanel.open=true};
    const reader=docPanel.querySelector('.bf-reader');
    if(reader){
        const blocks=[...reader.querySelectorAll('pre')],original=blocks.map(b=>b.textContent);
        let matches=[],cursor=-1;
        const show=()=>{
            if(!matches.length)return;
            matches[cursor]?.classList.remove('current');
            cursor=(cursor+1)%matches.length;
            const node=matches[cursor];
            node.classList.add('current');
            reader.scrollTop=node.offsetTop-45;
            reader.scrollLeft=Math.max(0,node.offsetLeft-70);
            el('count').textContent=(cursor+1)+' / '+matches.length;
        };
        el('section').onchange=()=>{
            el('search').value='';el('search').dispatchEvent(new Event('input'));
            reader.scrollLeft=0;
            reader.scrollTop=blocks[+el('section').value].offsetTop-12;
        };
        el('search').oninput=()=>{
            const term=el('search').value.trim().toLowerCase();
            matches=[];cursor=-1;
            blocks.forEach((b,i)=>{
                const text=original[i],lower=text.toLowerCase();
                b.replaceChildren();
                let start=0,at;
                while(term && (at=lower.indexOf(term,start))!==-1){
                    const mark=document.createElement('mark');
                    mark.textContent=text.slice(at,at+term.length);
                    b.append(text.slice(start,at),mark);matches.push(mark);
                    start=at+term.length;
                }
                b.append(text.slice(start));
            });
            el('count').textContent=term?'No matches':'';
            if(term)el('section').value='';
            show();
        };
        el('next').onclick=show;
        el('search').onkeydown=e=>{if(e.key==='Enter')show()};
    }
    const formats=document.getElementById('download_fms_select');
    if(formats){
        const options=[...formats.options];
        formats.onchange=()=>el('download').href=formats.value;
        el('format').oninput=()=>{
            const term=el('format').value.trim().toLowerCase();
            const hits=options.filter(o=>o.text.toLowerCase().includes(term));
            formats.replaceChildren(...hits);
            formats.disabled=el('download').hidden=!hits.length;
            if(hits.length)formats.onchange();else formats.add(new Option('No matching format',''));
        };
    }
    inspect(0,false);
    function unavailable(){
        status.textContent='Map unavailable. Use the navigation log below to review the route.';
        for(const id of ['map','fit','expand'])el(id).hidden=true;
    }
    function draw(){
        const path=[];
        let last;
        for(const p of points){
            if(!p.pos)continue;
            while(p.pos[1]-last>180)p.pos[1]-=360;
            while(p.pos[1]-last< -180)p.pos[1]+=360;
            last=p.pos[1];path.push(p.pos);
        }
        if(!window.L || path.length<2)return unavailable();
        map=L.map(el('map'),{scrollWheelZoom:false,zoomSnap:.25});
        const tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',maxZoom:19});
        tiles.on('loading',()=>{if(status.textContent.startsWith('Some map tiles'))status.textContent=''});
        tiles.on('tileerror',()=>{status.textContent='Some map tiles are unavailable. The planned track is still visible.'});
        tiles.addTo(map);
        bounds=L.latLngBounds(path);
        const fit=()=>{map.invalidateSize();map.fitBounds(bounds,{padding:[44,44],maxZoom:13,animate:false})};
        fit();
        const lines=[];let segment=[];
        for(const p of points){
            if(p.pos)segment.push(p.pos);
            else{if(segment.length>1)lines.push(segment);segment=[]}
        }
        if(segment.length>1)lines.push(segment);
        if(path.length!==points.length)status.textContent='Missing waypoint coordinates. Gaps are left open.';
        else if(points.length===2)status.textContent='Direct airport connection only. No intermediate fixes supplied.';
        for(const [color,weight] of [['#fff',7],['#1756c5',3.5]])L.polyline(lines,{color,weight,interactive:false}).addTo(map);
        const markers=[];
        points.forEach((p,i)=>{
            if(!p.pos)return;
            const end=p.role!=='Waypoint';
            const marker=L.circleMarker(p.pos,{radius:end?6:4,weight:2,color:'#142b4d',fillColor:end?'#ffae67':'#fff',fillOpacity:1}).addTo(map);
            const label=document.createElement('span');label.textContent=p.name;
            marker.bindTooltip(label,{permanent:true,direction:'top',offset:[0,-6]});
            marker.on('click',()=>inspect(i,false));
            markers.push({marker,p,end});
        });
        function declutter(){
            const used=[];
            for(const {marker,p} of markers.slice().sort((a,b)=>Number(b.end)-Number(a.end))){
                const xy=map.latLngToContainerPoint(p.pos);
                const hide=used.some(m=>Math.abs(xy.x-m.x)<64 && Math.abs(xy.y-m.y)<44);
                marker.getTooltip().setOpacity(hide?0:1);
                if(!hide)used.push(xy);
            }
        }
        map.on('zoomend moveend',declutter);declutter();
        el('fit').onclick=fit;
        el('expand').onclick=()=>{
            const expanded=el('map').closest('.sb-brief').classList.toggle('bf-wide');
            el('expand').textContent=expanded?'Collapse':'Expand';
            el('expand').setAttribute('aria-expanded',String(expanded));fit();
        };
        new ResizeObserver(fit).observe(el('map'));
        inspect(0,false);
    }
    if(window.L)draw();
    else{
        const script=document.createElement('script');
        script.src='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
        script.onload=draw;script.onerror=unavailable;document.head.append(script);
    }
})();
</script>
