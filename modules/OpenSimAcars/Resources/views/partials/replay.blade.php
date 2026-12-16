<script src="https://cdn.jsdelivr.net/npm/echarts@5.6.0/dist/echarts.min.js"></script>
<script>
(()=>{
const data=@json($traces) || {}, airports=@json($airports);
const el=id=>document.getElementById('od-'+id),root=el('map').closest('.os-db');
const phase=el('phase'),slider=el('scrub'),play=el('play');
const titles={whole_flight:'Full flight',phpvms_track:'phpVMS track',departure:'Departure',approach_landing:'Approach & landing',missed_approach:'Go-around',final_approach:'Final approach'};
const fields={
    agl:['Height AGL','ft','alt_agl_ft','altitude_agl_ft','agl_ft','agl'],
    msl:['Altitude MSL','ft','alt_true_msl_ft','altitude_msl_ft','alt_msl_ft'],
    ias:['Airspeed','kt','ias_kt','ias'],gs:['Groundspeed','kt','gs_kt','gs'],
    vs:['Vertical speed','fpm','vs_fpm','vs'],g:['Load factor','G','g_force','g'],
    pitch:['Pitch','°','pitch','pitch_deg'],bank:['Bank','°','bank','bank_deg'],
    fuel:['Fuel','kg','fuel_kg'],wind:['Wind','kt','wind_speed_kt'],
    flap:['Flaps','%','flaps_pct'],gear:['Gear down','','gear_down'],spoiler:['Spoilers','%','spoilers_pct'],
    n1:['Engine 1 N1','%','engine1_n1_pct'],n2:['Engine 2 N1','%','engine2_n1_pct'],
    belt:['Seatbelt sign','','seatbelts_on'],turb:['Turbulence','','turbulence_active']
};
const num=v=>v==null||v===''||!Number.isFinite(+v)?null:+v;
const coords=(a,b)=>num(a)!==null&&num(b)!==null&&Math.abs(a)<=90&&Math.abs(b)<=180&&(+a!==0||+b!==0)?[+a,+b]:null;
const fmt=t=>[Math.floor(t/3600),Math.floor(t/60)%60,Math.floor(t)%60].map(n=>String(n).padStart(2,'0')).join(':');
const segments={};
let events=[];
for(const key of Object.keys(titles)){
    const seg=data[key],cols=seg?.columns||data.columns;
    if(!Array.isArray(seg?.samples)||!Array.isArray(cols))continue;
    const find=names=>cols.findIndex(c=>names.includes(c));
    const time=find(['t_ms']),lat=find(['lat','latitude']),lon=find(['lon','lng','longitude']);
    const indices=Object.entries(fields).map(([k,v])=>[k,find(v.slice(2))]).filter(([,i])=>i>=0);
    const ground=find(['on_ground']),flapIndex=find(['flaps_index','flap_index']);
    const rows=[];
    for(const row of seg.samples){
        if(!Array.isArray(row)||num(row[time])===null)continue;
        const sample={t:+row[time]/1000,pos:coords(row[lat],row[lon]),ground:num(row[ground]),detent:num(row[flapIndex])};
        for(const [k,i] of indices)sample[k]=num(row[i]);
        rows.push(sample);
    }
    if(!rows.length)continue;
    rows.sort((a,b)=>a.t-b.t);
    const first=rows[0].t,steps=[];
    let lon0;
    rows.forEach((p,i)=>{
        p.t-=first;
        if(i&&p.t>rows[i-1].t)steps.push(p.t-rows[i-1].t);
        if(!p.pos)return;
        if(lon0!=null)p.pos[1]+=360*Math.round((lon0-p.pos[1])/360);
        lon0=p.pos[1];
    });
    steps.sort((a,b)=>a-b);
    const gap=Math.max(5,Math.min(600,(steps[Math.floor(steps.length/2)]||1)*4));
    rows.forEach((p,i)=>p.gap=!!i&&p.t-rows[i-1].t>gap);
    segments[key]={rows,first,start:Date.parse(seg.started_at)};
    phase.add(new Option(titles[key],key));
}
let rows=[],index=0,available=[],active=[],frame,chart,map,track,plane,fitBounds,tilesFailed=false;
const colors=['#2474dd','#db4a32','#008d80','#8860cd'];
function source(){
    const recorded=rows.filter(p=>p.pos).length;
    el('source').textContent=(recorded?(phase.value==='phpvms_track'?'phpVMS · ':'ACARS · ')+recorded+(recorded===1?' position in this segment.':' positions · Select the track to move the replay.'):
        'No recorded positions for this segment. '+(airports.length===2?'Dashed line shows the airport connection only.':''))+
        (tilesFailed?' Background tiles unavailable.':'')+(!map?' Map unavailable.':'');
}
function fit(){
    if(!map)return;
    map.invalidateSize();
    if(fitBounds?.isValid())map.fitBounds(fitBounds,{padding:[38,40],maxZoom:16,animate:false});
    else map.setView([20,0],2);
}
function route(){
    source();
    if(!map)return;
    track?.remove();plane?.remove();plane=null;
    track=L.layerGroup().addTo(map);
    const lines=[],path=[];
    let line=[];
    for(const p of rows){
        if(!p.pos||p.gap){if(line.length>1)lines.push(line);line=[]}
        if(p.pos){line.push(p.pos);path.push(p.pos)}
    }
    if(line.length>1)lines.push(line);
    const ends=[];
    for(const [name,a,b] of airports){
        const pos=coords(a,b);
        if(!pos)continue;
        const reference=path[0]||ends[0];
        if(reference)pos[1]+=360*Math.round((reference[1]-pos[1])/360);
        ends.push(pos);
        const label=document.createElement('span');label.textContent=name;
        L.circleMarker(pos,{radius:6,color:'#142b4d',weight:2,fillColor:'#ffb563',fillOpacity:1})
          .bindTooltip(label,{permanent:true,direction:'top',offset:[0,-6]}).addTo(track);
    }
    if(path.length){
        for(const [color,weight] of [['#fff',7],[phase.value==='missed_approach'?'#ad459d':'#155cc9',3.5]])
            L.polyline(lines,{color,weight,interactive:false}).addTo(track);
        if(lines.length){
            L.polyline(lines,{weight:18,opacity:0}).addTo(track).on('click',event=>{
                let nearest=-1,distance=Infinity;
                rows.forEach((p,i)=>{
                    if(!p.pos)return;
                    const d=event.latlng.distanceTo(p.pos);
                    if(d<distance){nearest=i;distance=d}
                });
                if(nearest>=0){stop();chart?.dispatchAction({type:'dataZoom',start:0,end:100});move(nearest)}
            });
        }
    }else if(ends.length===2)L.polyline(ends,{color:'#526d99',weight:3,dashArray:'7 7'}).addTo(track);
    fitBounds=L.latLngBounds(path.length?path:ends);fit();
}
function loadMap(){
    if(!window.L)return;
    map=L.map(el('map'),{scrollWheelZoom:false,zoomSnap:.25});
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',maxZoom:19})
        .on('tileerror',()=>{if(!tilesFailed){tilesFailed=true;source()}}).addTo(map);
    el('fit').onclick=fit;
    el('expand').onclick=()=>{
        const on=root.classList.toggle('od-wide');
        el('expand').textContent=on?'Collapse':'Expand';el('expand').setAttribute('aria-expanded',on);fit();
    };
    new ResizeObserver(fit).observe(el('map'));
    route();move(index);
}
function stop(){cancelAnimationFrame(frame);frame=null;play.textContent='Play'}
function closest(t){
    let a=0,b=rows.length-1;
    while(a<b){const m=Math.floor((a+b)/2);if(rows[m].t<t)a=m+1;else b=m}
    return a>0&&t-rows[a-1].t<rows[a].t-t?a-1:a;
}
function move(i){
    const p=rows[i];if(!p)return;
    index=i;slider.value=i;
    const seg=segments[phase.value];
    el('clock').textContent=Number.isFinite(seg.start)?new Date(seg.start+1000*(seg.first+p.t)).toISOString().slice(11,19)+' UTC':'+'+fmt(p.t);
    el('total').textContent=(i+1)+' / '+rows.length;
    el('live').replaceChildren();
    for(const k of [...new Set([...active,...available])].slice(0,4)){
        const box=document.createElement('div'),dt=document.createElement('dt'),dd=document.createElement('dd');
        dt.textContent=fields[k][0];dd.textContent=p[k]==null?'—':p[k].toLocaleString('en-US',{maximumFractionDigits:2})+' '+fields[k][1];
        box.append(dt,dd);el('live').append(box);
    }
    if(map){
        if(!p.pos){plane?.remove();plane=null}
        else if(plane)plane.setLatLng(p.pos);
        else plane=L.circleMarker(p.pos,{radius:7,weight:3,color:'white',fillColor:'#e54325',fillOpacity:1}).addTo(map);
    }
    if(chart&&active.length){
        const x=chart.convertToPixel({xAxisIndex:0},p.t);
        chart.setOption({graphic:[{id:'needle',type:'line',silent:true,z:50,invisible:!Number.isFinite(x)||x<55||x>chart.getWidth()-34,
            shape:{x1:x,x2:x,y1:36,y2:active.length===1?184:385},style:{stroke:'#ee862b',lineWidth:2}}]});
    }
}
function plot(keys){
    active=keys;
    if(!chart){move(index);return}
    const style=getComputedStyle(root),ink=style.getPropertyValue('--txt').trim(),muted=style.getPropertyValue('--sub').trim();
    const grids=[],axes=[],values=[],series=[],titles=[];
    keys.forEach((k,i)=>{
        const top=36+i*201,color=colors[(i+(['vs','pitch','fuel','belt'].includes(keys[0])?2:0))%4];
        titles.push({text:fields[k][0]+(fields[k][1]?' · '+fields[k][1]:''),top:top-34,left:4,textStyle:{color:ink,fontSize:14}});
        grids.push({top,height:148,left:56,right:35});
        axes.push({gridIndex:i,type:'value',min:0,max:rows[rows.length-1].t||1,axisLabel:{color:muted,formatter:fmt,hideOverlap:true},splitNumber:root.clientWidth<600?3:7,splitLine:{show:false}});
        values.push({gridIndex:i,type:'value',scale:true,splitNumber:4,axisLabel:{color:muted},splitLine:{lineStyle:{color:muted,opacity:.16}}});
        const data=[];
        for(const p of rows){if(p.gap)data.push([p.t,null]);data.push([p.t,p[k]])}
        series.push({markPoint:i?undefined:{symbol:'circle',symbolSize:10,label:{show:false},data:events.filter(e=>rows[e.i][k]!=null).map(e=>({name:e.name,coord:[rows[e.i].t,rows[e.i][k]],itemStyle:{color:e.color,borderColor:'#fff',borderWidth:1}}))},name:fields[k][0],type:'line',showSymbol:false,xAxisIndex:i,yAxisIndex:i,data,
            step:['belt','turb','gear'].includes(k)?'end':false,lineStyle:{width:2.4,color},itemStyle:{color},areaStyle:{opacity:.08,color}});
    });
    const ids=keys.map((_,i)=>i);
    el('chart').style.height=keys.length===1?'270px':'470px';chart.resize();
    chart.setOption({animation:false,grid:grids,xAxis:axes,yAxis:values,series,title:titles,
        tooltip:{trigger:'axis',renderMode:'richText',confine:true},axisPointer:{link:[{xAxisIndex:'all'}]},
        dataZoom:[{type:'slider',xAxisIndex:ids,height:24,bottom:9,showDetail:false,filterMode:'none'}]},true);
    move(index);
}
function profiles(){
    const area=el('profiles'),tabs=el('tabs');
    area.hidden=!available.length||rows.length<2;tabs.replaceChildren();
    active=[];
    if(area.hidden)return;
    if(!window.echarts){el('chart').textContent='Charts unavailable. Use the sample slider to inspect the recording.';el('chart').style.height='auto';return}
    if(!chart){
        chart=echarts.init(el('chart'));
        chart.getZr().on('click',e=>{
            for(let i=0;i<active.length;i++){
                const xy=[e.offsetX,e.offsetY];
                if(chart.containPixel({gridIndex:i},xy)){stop();move(closest(chart.convertFromPixel({gridIndex:i},xy)[0]));break}
            }
        });
        chart.on('datazoom',()=>requestAnimationFrame(()=>move(index)));
        new ResizeObserver(()=>{if(!area.hidden){chart.resize();move(index)}}).observe(el('chart'));
        new MutationObserver(()=>{if(active.length)plot(active)}).observe(document.documentElement,{attributes:true,attributeFilter:['data-bs-theme']});
        el('reset').onclick=()=>chart.dispatchAction({type:'dataZoom',start:0,end:100});
    }
    const altitude=phase.value==='whole_flight'||phase.value==='phpvms_track'?'msl':'agl';
    for(const [name,...list] of [
        ['Profile',available.includes(altitude)?altitude:(altitude==='agl'?'msl':'agl'),available.includes('ias')?'ias':'gs'],
        ['Vertical speed & G','vs','g'],['Attitude','pitch','bank'],['Groundspeed & height','gs','agl'],
        ['Fuel & wind','fuel','wind'],['Configuration','flap','gear'],['Engines','n1','n2'],['Spoilers','spoiler'],['Cabin','belt','turb']
    ]){
        const keys=list.filter(k=>available.includes(k));
        if(!keys.length||keys.length===1&&active.includes(keys[0])||keys.join()===active.join())continue;
        const button=document.createElement('button');button.type='button';
        button.textContent=keys.length===1?fields[keys[0]][0]:name;
        button.onclick=()=>{for(const b of tabs.children)b.setAttribute('aria-pressed',String(b===button));plot(keys)};
        tabs.append(button);if(!active.length)active=keys;
    }
    tabs.firstChild?.click();
}
function milestones(){
    events=[];
    const list=el('milestones');list.replaceChildren();
    rows.forEach((p,i)=>{
        if(!i||p.gap||events.length>=24)return;
        for(const [key,on,off,color] of [['ground','Touchdown','Liftoff','#098562'],['gear','Gear down','Gear up','#ce5d16']]){
            const before=rows[i-1][key];
            if(![0,1].includes(before)||![0,1].includes(p[key])||before===p[key])continue;
            const name=p[key]?on:off;
            events.push({i,name,color});
            const b=document.createElement('button');b.type='button';
            b.textContent=name+' · '+fmt(p.t);b.style.borderLeft='4px solid '+color;
            b.onclick=()=>{stop();chart?.dispatchAction({type:'dataZoom',start:0,end:100});move(i)};
            list.append(b);
        }
    });
}
function choose(){
    stop();index=0;rows=segments[phase.value]?.rows||[];
    phase.hidden=!phase.options.length;el('playback').hidden=!rows.length;
    play.disabled=rows.length<2;slider.max=Math.max(0,rows.length-1);
    available=Object.keys(fields).filter(k=>rows.some(p=>p[k]!=null));
    if(!rows.length)el('clock').textContent='No timed samples';
    milestones();route();profiles();move(0);
}
phase.onchange=choose;
slider.oninput=()=>{stop();move(+slider.value)};
play.onclick=()=>{
    if(frame)return stop();
    if(index===rows.length-1)move(0);
    play.textContent='Pause';
    let prev=performance.now(),t=rows[index].t;
    const step=now=>{
        t+=(now-prev)*Number(el('rate').value)/1000;prev=now;
        if(rows[index+1]?.gap)t=Math.max(t,rows[index+1].t);
        const j=closest(t);
        if(j!==index)move(j);
        if(index===rows.length-1)stop();else frame=requestAnimationFrame(step);
    };
    frame=requestAnimationFrame(step);
};
document.addEventListener('visibilitychange',()=>{if(document.hidden)stop()});
choose();
if(window.L)loadMap();
else{
    const lib=document.createElement('script');lib.src='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
    lib.onload=loadMap;lib.onerror=()=>{for(const k of ['map','fit','expand'])el(k).hidden=true;root.classList.add('od-wide')};
    document.head.append(lib);
}
{
    const ft=1/.3048,meters=111320,deg=Math.PI/180;
    const validXY=(a,b)=>a&&b&&Math.abs(a[0])<89&&Math.abs(b[0])<89;
    function delta(a,b){
        return [((b[1]-a[1]+540)%360-180)*meters*Math.cos(a[0]*deg),(b[0]-a[0])*meters];
    }
    function axis(a,b){
        if(!validXY(a,b))return null;
        const [x,y]=delta(a,b),length=Math.hypot(x,y);
        if(length<100||length>6500)return null;
        return {length,project(pos){
            const [e,n]=delta(a,pos);
            return {x:(e*x+n*y)/length,y:(e*y-n*x)/length};
        }};
    }

@include('opensimacars::partials.departure-script')
@include('opensimacars::partials.runway-script')
}
})();
</script>
