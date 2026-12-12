@extends('app')
@section('title',__('common.livemap'))
@section('content')
    <section class="hz-panel hz-live">
        <div class="hz-line">
            <h1>@lang('common.livemap')</h1>
            <button type="button" class="btn btn-secondary" hidden id="hz-expand">Full screen</button>
        </div>
        <div id="hz-traffic" hidden>
            <div class="hz-line mb-3">
                <label>Filter live flights
                    <input type="search" class="form-control" placeholder="Flight, airport or registration">
                </label>
                <output></output>
            </div>
            <div class="hz-traffic-list mb-3"></div>
        </div>
        {{ Widget::liveMap(['table'=>true]) }}
    </section>
    <script>
    (()=>{
        const control=document.getElementById('hz-expand'), panel=control.closest('section');
        const table=document.getElementById('live_flights_table');
        if(table){
            const tools=document.getElementById('hz-traffic'), field=tools.querySelector('input'), list=tools.querySelector('.hz-traffic-list');
            tools.hidden=false;
            const update=()=>{
                const query=field.value.trim().toLowerCase(), counts=new Map();
                let total=0,visible=0;
                for(const row of table.tBodies[0].rows){
                    const cells=Array.from(row.cells,cell=>cell.textContent.trim());
                    if(!cells[0]||cells[0].includes('{'))continue;
                    total++;
                    row.hidden=!cells.join(' ').toLowerCase().includes(query);
                    if(row.hidden)continue;
                    visible++;
                    for(const code of new Set(cells.slice(1,3))){
                        if(/^[A-Z0-9]{3,5}$/.test(code))counts.set(code,(counts.get(code)||0)+1);
                    }
                }
                tools.querySelector('output').textContent=visible+' of '+total+' tracked flights';
                list.replaceChildren();
                for(const [code,count] of [...counts].sort((a,b)=>b[1]-a[1]).slice(0,8)){
                    const a=document.createElement('a');
                    a.href=@json(route('frontend.airports.show',['HZICAO'])).replace('HZICAO',code);
                    a.textContent=code+' · '+count;
                    list.append(a);
                }
            };
            new MutationObserver(update).observe(table,{subtree:true,childList:true,characterData:true});
            field.oninput=update;
            update();
        }
        if(!document.fullscreenEnabled) return;
        control.hidden=false;
        control.onclick=()=>document.fullscreenElement?document.exitFullscreen():panel.requestFullscreen();
        document.addEventListener('fullscreenchange',()=>{
            control.textContent=document.fullscreenElement?'Exit full screen':'Full screen';
            window.dispatchEvent(new Event('resize'));
        });
    })();
    </script>
@endsection
