@php
    $departureActions=$logs->filter(fn($entry)=>preg_match('/^(?:landing gear|gear|flaps?)\b/i',trim($entry->log??'')))
        ->map(fn($entry)=>[$entry->created_at?->getTimestamp(),mb_substr(trim($entry->log),0,60)])->values();
@endphp
function departureAnalysis(){
    const refs=@json($departureEnds),logs=@json($departureActions);
    const get=k=>el('dep-'+k),info=get('info');
    const transition=(p,i,a)=>i>0&&p.ground===0&&a[i-1].ground===1&&!p.gap&&p.t-a[i-1].t<=10;
    const key=segments.departure?.rows.length>1?'departure':'whole_flight';
    const seg=segments[key];
    if(!seg?.rows.length)return;
    if(!window.echarts){info.textContent='Departure charts unavailable. Reload to try again.';return}
    const all=seg.rows;
    const lift=all.findIndex(transition);
    if(key==='whole_flight'&&lift<0)return;
    let first=0;
    if(lift>0){
        first=lift-1;
        while(first>0&&all[first].ground===1&&!all[first].gap&&all[lift].t-all[first].t<120){
            if(all[first].gs!=null&&all[first].gs<=5){
                if(all[first].gs>0&&all[first-1].gs===0)first--;
                break;
            }
            first--;
        }
    }
    const origin=airports.find(a=>a[0]===@json($pirep->dpt_airport_id));
    const airport=origin&&coords(origin[1],origin[2]);
    const samples=[];
    let distance=0,continuous=true;
    for(let i=first;i<all.length;i++){
        const p=all[i],prev=all[i-1];
        if(p.t-all[first].t>600||i>lift&&lift>=0&&p.t-all[lift].t>360)break;
        if(i>lift&&lift>=0&&p.ground===1)break;
        if(p.pos&&airport&&Math.hypot(...delta(airport,p.pos))>55000)break;
        if(i>first){
            if(p.gap||p.t-prev.t>15)break;
            if(prev.pos&&p.pos){
                const step=Math.hypot(...delta(prev.pos,p.pos));
                if(step>200*(p.t-prev.t)+15)break;
                distance+=step;
            }else continuous=false;
        }
        samples.push({...p,i,d:distance,s:p.t-all[first].t});
        if(key==='whole_flight'&&i>lift&&p.agl>=10000)break;
    }
    if(samples.length<2)return;
    const up=samples.find(p=>p.i===lift),roll=up?samples.filter(p=>p.i<=lift):[];
    const byDistance=continuous&&distance>10;
    const hasRoll=roll.length>=2&&roll.some(p=>p.gs!=null||p.ias!=null);
    const rollStart=roll[0],rollEnd=up;
    let frame=null,matched=null;
    if(up?.pos&&byDistance&&up.d>100){
        const back=roll.find(p=>p.d>=Math.max(0,up.d-500));
        if(back&&up.d-back.d>=100){
            const candidates=[];
            for(const r of refs||[]){
                const f=axis(coords(r.lat,r.lon),coords(r.end_lat,r.end_lon));
                if(!f)continue;
                const end=f.project(up.pos),prior=f.project(back.pos);
                if(end.x>f.length+150||end.x< -100||Math.abs(end.y)>50||Math.abs(prior.y)>55||
                    Math.abs(Math.atan2(end.y-prior.y,end.x-prior.x))>15*deg)continue;
                candidates.push([f,r]);
            }
            if(candidates.length===1)[frame,matched]=candidates[0];
            else frame=axis(back.pos,up.pos);
        }
    }
    if(frame)for(const p of samples)p.cross=frame.project(p.pos).y*ft;
    const markers=[];
    const add=(p,name,kind)=>markers.push({p,name,kind});
    if(up)add(up,'Liftoff','lift');
    const detents=samples.some(p=>p.detent!=null);
    let lastFlap=-Infinity;
    for(let j=1;j<samples.length;j++){
        const a=samples[j-1],p=samples[j];
        if([0,1].includes(a.gear)&&[0,1].includes(p.gear)&&a.gear!==p.gear)add(p,p.gear?'Gear down':'Gear up','gear');
        if(detents){
            if(a.detent!=null&&p.detent!=null&&p.detent!==a.detent)add(p,'Flaps · '+p.detent,'flap');
        }else if(p.flap!=null&&a.flap!=null&&Math.abs(p.flap-a.flap)>.01){
            const m=markers.slice().reverse().find(m=>m.kind==='flap');
            if(m&&p.t-lastFlap<=1.5){m.p=p;m.name='Flaps · '+Math.round(p.flap)+'%'}
            else add(p,'Flaps · '+Math.round(p.flap)+'%','flap');
            lastFlap=p.t;
        }
    }
    if(Number.isFinite(seg.start))for(const [utc,label] of logs){
        const t=utc-(seg.start/1000)-seg.first;
        if(t<samples[0].t-1||t>samples.at(-1).t+1)continue;
        const p=samples.reduce((a,b)=>Math.abs(a.t-t)<=Math.abs(b.t-t)?a:b);
        const kind=/gear/i.test(label)?'gear':'flap';
        if(Math.abs(p.t-t)<=1&&!markers.some(m=>m.kind===kind&&Math.abs(m.p.t-t)<3))add(p,label,kind);
    }
    markers.sort((a,b)=>a.p.i-b.p.i);
    const hues={lift:'#00976e',gear:'#db6a13',flap:'#0097bd'};
    const symbols={lift:'circle',gear:'diamond',flap:'triangle'};
    const open=p=>{
        if(phase.value!==key){phase.value=key;choose()}
        stop();chart?.dispatchAction({type:'dataZoom',start:0,end:100});move(p.i);
        el('map').scrollIntoView({block:'center'});
    };
    if(up){get('jump').hidden=false;get('jump').onclick=()=>open(up)}
    for(const m of markers.slice(0,32)){
        const button=document.createElement('button');button.type='button';
        button.textContent=m.name+' · +'+fmt(m.p.s);button.style.borderLeft='4px solid '+hues[m.kind];
        button.onclick=()=>open(m.p);get('events').append(button);
    }
    const h=samples.some(p=>p.agl!=null)?'agl':'msl';
    const speed=samples.some(p=>p.gs!=null)?'gs':'ias';
    const hasHeight=samples.some(p=>p[h]!=null),hasSpeed=samples.some(p=>p[speed]!=null);
    if(!hasHeight&&!hasSpeed&&!frame)return;
    get('graphs').hidden=false;get('side').hidden=!frame;get('ground').hidden=!hasRoll;
    get('main').hidden=!hasHeight&&!hasSpeed;
    get('runway').textContent=matched?.ident||'';
    const partial=hasRoll&&(rollStart.gs==null||rollStart.gs>5);
    info.textContent=[matched?(matched.synthetic?'Simulated runway centreline.':'Airport runway centreline.'):
        frame?'Estimated axis from the takeoff track. Offsets show drift from that line.':'No reliable runway axis for lateral analysis.',
        partial?'Recording starts during the roll.':!up?'No recorded ground-to-air transition.':'',
        !byDistance?'Time shown because position coverage is incomplete.':'',
        markers.some(m=>m.kind!=='lift')?'':'No gear or flap changes recorded.'].filter(Boolean).join(' ');
    get('axis').textContent=matched?'Centreline offset · ft':'Track offset · ft';
    get('label').textContent=[hasHeight?'Blue · '+fields[h][0]+' (ft)':'',hasSpeed?'Red · '+fields[speed][0]+' (kt)':''].filter(Boolean).join('   /   ');
    get('groundlabel').textContent='Speed from the first recorded roll sample to liftoff · kt';
    function stat(label,value){
        const box=document.createElement('div'),dt=document.createElement('dt'),dd=document.createElement('dd');
        dt.textContent=label;dd.textContent=value;box.append(dt,dd);get('stats').append(box);
    }
    if(up){
        if(byDistance)stat('Recorded roll',Math.round(up.d*ft).toLocaleString('en-US')+' ft');
        stat('Recorded roll time',up.s.toFixed(1)+' s');
        if(up.ias!=null)stat('Liftoff IAS',Math.round(up.ias)+' kt');
        if(up.pitch!=null)stat('Liftoff pitch',up.pitch.toFixed(1)+'°');
        if(matched)stat('Liftoff offset',Math.abs(up.cross).toFixed(1)+' ft '+(up.cross<0?'left':'right'));
    }
    const plots={};
    for(const k of ['lateral','climb','roll']){
        const node=get(k);
        if(node.parentNode.hidden)continue;
        const graph=plots[k]=echarts.init(node);
        new ResizeObserver(()=>graph.resize()).observe(node);
        graph.on('click',e=>{const i=e.value?.[2];if(Number.isInteger(i))open({i})});
    }
    let close=false;
    const dist=p=>byDistance?p.d/1852:p.s;
    const total=dist(samples.at(-1));
    get('focus').hidden=!byDistance||total<=3;
    get('focus').onclick=()=>{
        close=!close;get('focus').textContent=close?'Full departure':'First 3 NM';draw();
    };
    function draw(){
        const style=getComputedStyle(root),ink=style.getPropertyValue('--txt').trim(),muted=style.getPropertyValue('--sub').trim();
        const dark=document.documentElement.dataset.bsTheme==='dark',blue=dark?'#74b8ff':'#1564c6',red=dark?'#ff8b79':'#cf432e';
        const scale=(name,min=0,max)=>({type:'value',name,min,max,nameLocation:'middle',nameGap:32,nameTextStyle:{color:ink},splitNumber:4,
            axisLabel:{color:muted,hideOverlap:true,fontSize:11,formatter:v=>Number(v.toFixed(2)).toLocaleString('en-US')},
            splitLine:{lineStyle:{color:muted,opacity:.15}}});
        const line=(name,pts,color,yAxisIndex=0)=>({name,data:pts,type:'line',symbol:'circle',symbolSize:4,yAxisIndex,
            lineStyle:{color,width:2.4},itemStyle:{color},connectNulls:false});
        const eventSeries=(items,point)=>items.flatMap(m=>{
            const xy=point(m.p);
            if(xy[0]==null||xy[1]==null)return [];
            return [{name:m.name,type:'scatter',symbol:symbols[m.kind],symbolSize:13,z:8,clip:false,
                itemStyle:{color:hues[m.kind],borderColor:'white',borderWidth:1,opacity:1},data:[[...xy,m.p.i]]}];
        });
        function render(id,xAxis,yAxis,series){
            const plot=plots[id];if(!plot)return;
            plot.setOption({animation:false,grid:{left:55,right:yAxis.length>1?44:32,top:25,bottom:56},
                tooltip:{trigger:'item',renderMode:'richText',confine:true,formatter:e=>e.seriesName+'\n'+
                    xAxis.name+': '+e.value[0].toFixed(2)+'\n'+yAxis[e.componentType==='series'?series[e.seriesIndex].yAxisIndex||0:0].name+': '+e.value[1].toFixed(1)+'\n+'+fmt(all[e.value[2]].t-all[first].t)},
                xAxis,yAxis,series},true);
        }
        const limit=close?3:Math.max(.1,Math.ceil(total*10)/10);
        const shown=samples.filter(p=>dist(p)<=limit),pins=markers.filter(m=>dist(m.p)<=limit);
        const distanceName=byDistance?'Distance flown (NM)':'Elapsed time (s)';
        if(frame){
            const extent=Math.max(close?150:500,Math.ceil(Math.max(...shown.map(p=>Math.abs(p.cross)))*1.1/100)*100);
            const cross=scale('Offset (ft)',-extent,extent);
            cross.axisLabel.formatter=v=>v===0?'0':Math.abs(Math.round(v))+(v<0?' L':' R');
            const track=line('Offset',shown.map(p=>[p.cross,dist(p),p.i]),blue);
            track.markLine={silent:true,symbol:'none',label:{show:false},lineStyle:{type:'dashed',color:muted},data:[{xAxis:0}]};
            render('lateral',cross,[scale(distanceName,0,limit)],[track,...eventSeries(pins,p=>[p.cross,dist(p)])]);
        }
        const curves=[],axes=[];
        if(hasHeight){
            const vertical=scale(fields[h][0]+' (ft)',Math.min(0,...shown.map(p=>p[h]??0)));
            vertical.name='ft';vertical.nameLocation='end';vertical.nameGap=8;
            axes.push(vertical);curves.push(line(fields[h][0]+' (ft)',shown.map(p=>[dist(p),p[h],p.i]),blue));
        }
        if(hasSpeed){
            const speedAxis=scale('kt');speedAxis.nameLocation='end';speedAxis.nameGap=8;
            speedAxis.splitLine.show=!hasHeight;
            curves.push(line(fields[speed][0]+' (kt)',shown.map(p=>[dist(p),p[speed],p.i]),red,axes.length));axes.push(speedAxis);
        }
        render('climb',scale(distanceName,0,limit),axes,[...curves,...eventSeries(pins,p=>[dist(p),p[hasHeight?h:speed]])]);
        if(hasRoll){
            const x=p=>byDistance?p.d*ft:p.s;
            const lines=[];
            if(roll.some(p=>p.ias!=null))lines.push(line('Airspeed',roll.map(p=>[x(p),p.ias,p.i]),blue));
            if(roll.some(p=>p.gs!=null))lines.push(line('Groundspeed',roll.map(p=>[x(p),p.gs,p.i]),red));
            get('groundlabel').textContent=lines.map(l=>(l.name==='Airspeed'?'Blue · ':'Red · ')+l.name).join('   /   ')+' · from first roll sample to liftoff';
            render('roll',scale(byDistance?'Recorded roll (ft)':'Elapsed time (s)',0,Math.ceil(x(rollEnd))),[scale('Speed (kt)')],
                [...lines,...eventSeries(markers.filter(m=>m.p.i<=lift),p=>[x(p),p.ias??p.gs])]);
        }
    }
    new MutationObserver(draw).observe(document.documentElement,{attributes:true,attributeFilter:['data-bs-theme']});
    draw();
}
departureAnalysis();
