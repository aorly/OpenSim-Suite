@once
@section('css')
    @parent
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endsection
@endonce
@php
    $isSchedule=$scheduleMap??false;
    $panelId=$isSchedule?'hz-schedule-routes':'hz-routes';
    $coordinates=[];
    foreach($options as $window=>$rows){
        foreach($rows as $idx=>$choice){
            $from=$choice['flight']->dpt_airport;
            $to=$choice['flight']->arr_airport;
            if(!empty($choice['suggestion'])) [$from,$to]=[$to,$from];
            if(is_numeric($from?->lat) && is_numeric($from?->lon) && is_numeric($to?->lat) && is_numeric($to?->lon)){
                $leg=$choice['flight'];
                $coordinates['hz-band-'.$window][$idx]=[
                    [(float)$from->lat,(float)$from->lon],[(float)$to->lat,(float)$to->lon],!empty($choice['suggestion']),
                    $isSchedule ? route('frontend.flights.show',$leg->id) : null,
                    $isSchedule ? $leg->ident.' · '.$leg->dpt_airport_id.' → '.$leg->arr_airport_id : null,
                ];
            }
        }
    }
@endphp
@if($coordinates)
<details class="mb-3" id="{{ $panelId }}">
    <summary>{{ $isSchedule?'Map this page of flights':'Route map' }}</summary>
    <p class="hz-sub mt-2">Direct airport connections @unless($isSchedule) · Dashed lines indicate free route ideas. @endunless</p>
    <div class="hz-route-canvas" style="height:clamp(280px,44vh,490px);border-radius:14px;isolation:isolate"></div>
    <output></output>
</details>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const data=@json($coordinates), schedule=@json($isSchedule), panel=document.getElementById(@json($panelId)), status=panel.querySelector('output');
    let map,lines,loading=false;
    function draw(){
        if(!panel.open)return;
        if(!window.L){
            if(loading)return;
            loading=true;
            const script=document.createElement('script');
            script.src='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
            script.onload=draw;
            script.onerror=()=>{loading=false;status.textContent='Map unavailable. Select a departure above.'};
            document.head.append(script);return;
        }
        if(!map){
            map=L.map(panel.querySelector('.hz-route-canvas'),{scrollWheelZoom:false});
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'})
                .on('tileerror',()=>status.textContent='Basemap unavailable. Route links remain above.').addTo(map);
            lines=L.featureGroup().addTo(map);
        }
        map.invalidateSize();lines.clearLayers();status.textContent='';
        const band=document.querySelector('.hz-band:not([hidden])');
        const cards=band?.querySelectorAll('a')||[];
        for(const [index,[a,b,idea,url,title]] of Object.entries(data[schedule?'hz-band-page':band?.id]||{})){
            const link=cards[index];if(!url&&!link)continue;
            const popup=document.createElement('a');popup.href=url||link.href;popup.textContent=title||link.innerText.replace(/\s+/g,' ');
            const color=idea?'#a45312':'#1758ab';
            const lon=Number(b[1]),delta=lon-Number(a[1]);
            const dest=[Number(b[0]),lon+(delta>180?-360:delta< -180?360:0)];
            L.polyline([a,dest],{color,weight:3,dashArray:idea?'6 6':null}).addTo(lines).bindPopup(popup);
            L.circleMarker(dest,{radius:6,color,fillOpacity:1}).bindPopup(popup.cloneNode(true)).addTo(lines);
            L.circleMarker(a,{radius:5,color:'#173347',fillOpacity:1}).addTo(lines);
        }
        if(lines.getLayers().length)map.fitBounds(lines.getBounds(),{padding:[32,32],maxZoom:9});
        else status.textContent='No mapped routes in this time range.';
    }
    panel.ontoggle=draw;
    if(!schedule)document.querySelectorAll('.hz-times button').forEach(button=>button.addEventListener('click',()=>requestAnimationFrame(draw)));
});
</script>
@endif
