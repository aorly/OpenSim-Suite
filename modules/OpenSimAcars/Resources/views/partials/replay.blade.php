<section class="card border-0 mb-4" id="os-replay">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <h2 class="h5">Recorded profile</h2>
            <select class="form-select w-auto" aria-label="Flight phase"></select>
        </div>
        <p class="text-body-secondary">Recorded height above ground and indicated airspeed</p>
        <canvas height="230" style="width:100%;height:230px;cursor:crosshair" aria-label="Flight profile. Use the sample slider to inspect values."></canvas>
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-primary">Play</button>
            <input class="form-range" type="range" min="0" value="0" aria-label="Recorded sample">
        </div>
        <output></output>
    </div>
</section>
<script>
(()=>{
    const trace=@json($traces);
    const root=document.getElementById('os-replay'), chart=root.querySelector('canvas'), ctx=chart.getContext('2d');
    const select=root.querySelector('select'), scrub=root.querySelector('input'), play=root.querySelector('button'), out=root.querySelector('output');
    const col=(...names)=>(trace.columns||[]).findIndex(name=>names.includes(name));
    const time=col('t_ms'), alt=col('agl','altitude_agl_ft','agl_ft'), speed=col('ias','ias_kt'), vs=col('vs','vs_fpm');
    for(const [key,phase] of Object.entries(trace)){
        if(Array.isArray(phase?.samples)&&phase.samples.length)select.add(new Option(key.replaceAll('_',' '),key));
    }
    if(!select.options.length||time<0){
        root.querySelector('.card-body').textContent='No timed profile samples recorded.';
        return;
    }
    let rows,start,end,timer,series;
    const valid=Number.isFinite;
    const x=(row,w)=>52+(row[time]-start)/Math.max(1,end-start)*(w-104);
    const value=(row,i,unit)=>valid(row[i])?Math.round(row[i])+' '+unit:'not recorded';
    function paint(){
        const w=chart.clientWidth, ratio=window.devicePixelRatio||1;
        if(w<110)return;
        chart.width=w*ratio;chart.height=230*ratio;ctx.scale(ratio,ratio);
        ctx.font='12px system-ui';
        ctx.strokeStyle='#8794a966';
        for(let y=24;y<=204;y+=45){ctx.beginPath();ctx.moveTo(52,y);ctx.lineTo(w-52,y);ctx.stroke()}
        const dark=document.documentElement.dataset.bsTheme==='dark';
        for(const [idx,max,left] of series){
            if(!max)continue;
            ctx.fillStyle=ctx.strokeStyle=left?(dark?'#83caff':'#1262b2'):(dark?'#ffc078':'#b34616');
            ctx.textAlign=left?'left':'right';
            ctx.fillText(left?'AGL ft':'IAS kt',left?0:w,12);
            for(let n=0;n<=2;n++)ctx.fillText(String(Math.round(max*n/2)),left?0:w,207-90*n);
            ctx.beginPath();ctx.lineWidth=2;
            let previous=null;
            for(const row of rows){
                if(!valid(row[idx])||row[idx]<0){previous=null;continue}
                const px=x(row,w),py=204-row[idx]/max*180;
                if(previous===null||row[time]-previous>5000)ctx.moveTo(px,py);
                else ctx.lineTo(px,py);
                previous=row[time];
            }
            ctx.stroke();
        }
        const row=rows[+scrub.value], px=x(row,w);
        ctx.strokeStyle=getComputedStyle(root).color;ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(px,20);ctx.lineTo(px,210);ctx.stroke();
        out.textContent='+'+((row[time]-start)/1000).toFixed(1)+' s · AGL '+value(row,alt,'ft')+' · IAS '+value(row,speed,'kt')+' · VS '+value(row,vs,'fpm');
    }
    function stop(){clearTimeout(timer);timer=null;play.textContent='Play'}
    function step(){
        const i=+scrub.value;
        if(i>=rows.length-1)return stop();
        timer=setTimeout(()=>{scrub.value=i+1;paint();step()},Math.max(16,rows[i+1][time]-rows[i][time]));
    }
    function phase(){
        stop();
        rows=trace[select.value].samples.filter(row=>Array.isArray(row)&&valid(row[time]));
        play.disabled=scrub.disabled=rows.length<2;
        chart.hidden=!rows.length;
        if(!rows.length){out.textContent='No timed samples';return}
        start=rows[0][time];end=rows[rows.length-1][time];scrub.max=rows.length-1;scrub.value=0;
        series=[alt,speed].map((idx,n)=>[idx,rows.reduce((max,r)=>valid(r[idx])?Math.max(max,1,r[idx]):max,0),n===0]);
        paint();
    }
    play.onclick=()=>{if(timer)return stop();if(+scrub.value===rows.length-1)scrub.value=0;play.textContent='Pause';paint();step()};
    select.onchange=phase;scrub.oninput=()=>{stop();paint()};
    chart.onclick=e=>{
        stop();const target=e.offsetX,w=chart.clientWidth;
        scrub.value=rows.reduce((best,row,i)=>Math.abs(x(row,w)-target)<Math.abs(x(rows[best],w)-target)?i:best,0);
        paint();
    };
    document.addEventListener('visibilitychange',()=>{if(document.hidden)stop()});
    phase();
    new ResizeObserver(()=>{if(rows.length)paint()}).observe(chart);
    new MutationObserver(()=>{if(rows.length)paint()}).observe(document.documentElement,{attributes:true,attributeFilter:['data-bs-theme']});
})();
</script>
