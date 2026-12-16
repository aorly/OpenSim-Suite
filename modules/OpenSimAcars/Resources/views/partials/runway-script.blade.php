// Runway coordinates are relative to the landing direction, positive to the right.
function runwayAnalysis(){
    const ref=@json($runway),land=@json($land),info=el('rwy-info');
    const start=coords(ref.lat,ref.lon),end=coords(ref.end_lat,ref.end_lon);
    let frame=axis(start,end),estimated=false;
    const tdDist=num(land.distance_from_threshold_m);
    let selected,td=-1,flight;
    for(const key of ['final_approach','approach_landing','whole_flight','phpvms_track']){
        const samples=segments[key]?.rows;
        if(!samples)continue;
        let found=-1;
        for(let i=1;i<samples.length;i++){
            const p=samples[i],prev=samples[i-1];
            if(p.gap||!p.pos||!prev.pos||p.t-prev.t>10)continue;
            if(p.ground===1&&prev.ground===0){
                if(found<0||p.t-samples[found].t>60)found=i;
            }
        }
        if(found<0&&key==='phpvms_track'){
            const on=Date.parse(@json($times['on_utc']??null));
            const seg=segments[key];
            if(Number.isFinite(on)&&Number.isFinite(seg.start)){
                const target=(on-seg.start)/1000-seg.first;
                found=samples.findIndex(p=>p.pos&&Math.abs(p.t-target)<=1);
            }
        }
        if(found<0)continue;
        selected=key;td=found;flight=samples;break;
    }
    if(!flight){
        info.textContent='No position samples at touchdown. Only the saved landing measurements are shown.';
        return;
    }
    const contact=flight[td],ground=[contact];
    const destination=airports.find(a=>a[0]===@json($pirep->arr_airport_id));
    const airport=destination&&coords(destination[1],destination[2]);
    if(land.landed_at_destination===false||(airport&&Math.hypot(...delta(airport,contact.pos))>15000)){
        info.textContent='Touchdown outside the destination airport. Destination runway plots withheld.';return;
    }
    for(let i=td+1;i<flight.length;i++){
        const prev=flight[i-1],p=flight[i];
        if(!p.pos||p.gap||p.t-prev.t>10||p.t-contact.t>180||
            Math.hypot(...delta(prev.pos,p.pos))>125*(p.t-prev.t)+20)break;
        ground.push(p);
        if(p.gs!=null&&p.gs<=10)break;
    }
    if(!frame){
        const ahead=ground.find(p=>Math.hypot(...delta(contact.pos,p.pos))>=350);
        if(tdDist===null||tdDist<0||tdDist>5500||!ahead){
            info.textContent='No matched runway geometry or sufficient ground track for an estimated axis. Saved measurements only.';
            return;
        }
        const dir=axis(contact.pos,ahead.pos);
        if(!dir)return;
        estimated=true;
        frame={length:num(ref.length_m),project(pos){
            const {x,y}=dir.project(pos);
            return {x:x+tdDist,y};
        }};
    }
    const width=num(ref.width_m),half=width>0&&width<250?width/2:null;
    const touch=frame.project(contact.pos);
    if(Math.abs(touch.y)>150||touch.x< -200||(frame.length&&touch.x>frame.length+200)||
        (!estimated&&tdDist!==null&&Math.abs(tdDist-touch.x)>250)){
        info.textContent='Touchdown does not match the runway reference. Alignment plots withheld to avoid a misleading offset.';
        return;
    }
    const final=[],roll=[];
    for(let i=td;i>=0;i--){
        const p=flight[i],later=flight[i+1];
        if(!p.pos||(i!==td&&(later.gap||p.ground===1||later.t-p.t>15||
            Math.hypot(...delta(p.pos,later.pos))>175*(later.t-p.t)+30)))break;
        const {x,y}=frame.project(p.pos);
        if(x< -18520||Math.abs(y)>4500||contact.t-p.t>420||x>touch.x+100)break;
        if(final.length&&x>final.at(-1).x+30)break;
        final.push({i,x,y,h:p.agl,gs:p.gs});
    }
    final.reverse();
    for(const [j,p] of ground.entries()){
        const {x,y}=frame.project(p.pos);
        if(j&&(x<roll.at(-1).x-5||Math.abs(y)>(half||45)*1.5||frame.length&&x>frame.length+100))break;
        roll.push({i:td+j,x,y,gs:p.gs});
        if(half&&Math.abs(y)>half)break;
    }
    const last=roll.at(-1),distance=last.x-touch.x;
    const feet=m=>Math.round(m*ft).toLocaleString('en-US')+' ft';
    const side=m=>Math.abs(m)<.05?'Centre':Math.abs(m*ft).toFixed(1)+' ft '+(m<0?'left':'right');
    el('td').textContent=feet(tdDist??touch.x);
    if(!estimated)el('offset').textContent=side(touch.y);
    if(distance>0){
        el('length').textContent=feet(distance);
        el('last').textContent=last.gs==null?'—':Math.round(last.gs)+' kt';
    }
    info.textContent=(estimated?'Estimated axis from the first 350 m of rollout and saved touchdown distance. Lateral values are relative to that track, not measured centreline error.':
        (ref.synthetic?'Simulated runway reference. ':'Airport runway geometry. ')+'Signed offsets calculated from recorded positions.')+
        ' '+titles[selected]+' · '+(distance>0?'Rollout ends at the last usable sample.':'Rollout not recorded.');
    if(!window.echarts)return;
    const showApproach=final.filter(p=>p.x<0).length>1;
    const showSlope=final.filter(p=>p.x<0&&p.h!=null).length>1;
    const showRoll=roll.filter(p=>p.gs!=null).length>1;
    el('rwy-plots').hidden=el('rwy-tools').hidden=false;
    el('slope').parentNode.hidden=!showSlope;
    el('lateral').parentNode.hidden=!showApproach;
    el('rwy-zoom').hidden=!showApproach||final[0].x>=-5556;
    el('roll').hidden=!showRoll;
    el('strip-label').textContent=(frame.length?feet(frame.length):'Length unavailable')+(half?' × '+feet(width):' · Width unavailable')+
        ' · Green marker = touchdown'+(estimated?' · Estimated axis':'');
    const open=i=>{
        if(phase.value!==selected){phase.value=selected;choose()}
        stop();chart?.dispatchAction({type:'dataZoom',start:0,end:100});move(i);
        el('map').scrollIntoView({block:'center'});
    };
    el('rwy-replay').onclick=()=>open(td);
    const plots={};
    for(const name of ['lateral','slope','strip','roll']){
        const node=el(name);
        if(node.hidden||node.parentNode.hidden)continue;
        const plot=plots[name]=echarts.init(node);
        new ResizeObserver(()=>plot.resize()).observe(node);
        plot.on('click',e=>{if(Number.isInteger(e.value?.[2]))open(e.value[2])});
    }
    let close=false;
    function draw(){
        const style=getComputedStyle(root),ink=style.getPropertyValue('--txt').trim(),muted=style.getPropertyValue('--sub').trim();
        const blue=document.documentElement.dataset.bsTheme==='dark'?'#65b4ff':'#1564c6';
        function scale(name,min,max,inverse=false){
            return {name,min,max,inverse,type:'value',nameLocation:'middle',nameGap:31,nameTextStyle:{color:ink},axisLabel:{color:muted,hideOverlap:true,fontSize:11},
                splitNumber:4,splitLine:{lineStyle:{color:muted,opacity:.18}}};
        }
        const line=(name,values,color,dashed=false)=>({
            name,type:'line',data:values,showSymbol:!dashed,symbol:'circle',symbolSize:4,silent:dashed,
            lineStyle:{color,width:dashed?1.5:2.5,type:dashed?'dashed':'solid'},itemStyle:{color},z:dashed?1:3
        });
        function render(id,xAxis,yAxis,series){
            const plot=plots[id];if(!plot)return;
            yAxis.nameGap=44;
            plot.setOption({animation:false,grid:{left:60,right:32,top:18,bottom:56},xAxis,yAxis,series,
                tooltip:{trigger:'item',renderMode:'richText',confine:true,formatter:e=>e.seriesName+'\n'+
                    xAxis.name+': '+e.value[0].toFixed(2)+'\n'+yAxis.name+': '+e.value[1].toFixed(1)+
                    (e.value[2]!=null?'\n+'+fmt(flight[e.value[2]].t):'')}
            },true);
        }
        const limit=close?3:Math.max(1,Math.min(10,Math.ceil(-final[0].x/1852)));
        const inbound=final.filter(p=>p.x<=0&&p.x>=-limit*1852);
        const tick=close?50:500;
        const extent=Math.max(close?150:1500,Math.ceil(Math.max(0,...inbound.map(p=>Math.abs(p.y*ft)))*1.05/tick)*tick);
        const axisName=estimated?'Track offset (ft)':'Centreline offset (ft)';
        const cross=scale(axisName,-extent,extent);
        cross.axisLabel.formatter=x=>x===0?'0':Math.abs(Math.round(x))+(x<0?' L':' R');
        render('lateral',cross,scale('NM to threshold',0,limit,true),[
            line('Axis',[[0,0],[0,limit]],muted,true),
            line('Aircraft',inbound.map(p=>[p.y*ft,-p.x/1852,p.i]),blue)
        ]);
        render('slope',scale('NM to threshold',0,limit,true),scale('Height AGL (ft)',0,undefined),[
            line('3° reference',[[limit,50+Math.tan(3*deg)*limit*1852*ft],[0,50]],muted,true),
            line('Aircraft',inbound.map(p=>[-p.x/1852,p.h,p.i]),blue)
        ]);
        const length=Math.ceil(Math.max((frame.length||0)*ft,last.x*ft,1000));
        const sideMax=Math.max(50,Math.ceil(Math.max((half||0)*1.6,...roll.map(p=>Math.abs(p.y)*1.2))*ft/25)*25);
        const stripAxis=scale('Offset (ft)',-sideMax,sideMax,true);
        stripAxis.axisLabel.formatter=x=>x===0?(estimated?'Axis':'CL'):Math.abs(Math.round(x))+(x<0?' L':' R');
        const strip=[line('Axis',[[0,0],[length,0]],muted,true)];
        if(half&&frame.length){
            strip[0].markArea={silent:true,itemStyle:{color:'rgba(100,136,172,.15)'},data:[[{xAxis:0,yAxis:-half*ft},{xAxis:frame.length*ft,yAxis:half*ft}]]};
            for(const sign of [-1,1])strip.push(line('Edge',[[0,sign*half*ft],[frame.length*ft,sign*half*ft]],muted,true));
        }
        strip.push(line('Rollout',roll.map(p=>[p.x*ft,p.y*ft,p.i]),blue),
            {type:'scatter',name:'Touchdown',data:[[touch.x*ft,touch.y*ft,td]],symbolSize:15,itemStyle:{color:'#009f76',borderColor:'white',borderWidth:2,opacity:1},z:6});
        render('strip',scale('From threshold (ft)',Math.min(0,touch.x*ft),length),stripAxis,strip);
        render('roll',scale('From touchdown (ft)',0,Math.ceil(Math.max(1,distance*ft))),scale('Groundspeed (kt)',0,undefined),
            [line('Rollout',roll.map(p=>[(p.x-touch.x)*ft,p.gs,p.i]),blue)]);
    }
    el('rwy-zoom').onclick=()=>{
        close=!close;el('rwy-zoom').setAttribute('aria-pressed',String(close));
        el('rwy-zoom').textContent=close?'Full approach':'Last 3 NM';draw();
    };
    new MutationObserver(draw).observe(document.documentElement,{attributes:true,attributeFilter:['data-bs-theme']});
    draw();
}
runwayAnalysis();
