@section('css')
    @parent
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.7.1/dist/leaflet.css">
@endsection
<div id="map" aria-label="Flight route"></div>
<output class="hz-sub mt-2" id="hz-map-note"></output>
@section('scripts')
    @parent
    <script>
    (()=>{
        const note=document.getElementById('hz-map-note'), fit=document.getElementById('hz-fit');
        const points=@json($map_features['route_points']);
        const stations=points.features.filter(p=>p.properties.icon==='airport');
        if(!window.L || stations.length<2 || stations.some(p=>!p.geometry?.coordinates?.every(Number.isFinite) || p.geometry.coordinates.length<2)){
            note.textContent='Route map unavailable. Check the airport details above.';
            document.getElementById('map').hidden=true;
            return;
        }
        const map=L.map('map',{scrollWheelZoom:false});
        const tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
            maxZoom:19,attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(map);
        const caption=points.features.length>2?'Planned route · Select a waypoint for details.':'Direct airport connection · No intermediate fixes plotted.';
        note.textContent=caption;
        tiles.on('tileerror',()=>note.textContent='Some map tiles are unavailable. '+caption);
        const weather=@json(config('map.metar_wms'));
        if(weather?.url)L.tileLayer.wms(weather.url,{format:'image/png',transparent:true,minZoom:4,maxZoom:14,...weather.params}).addTo(map);
        const fixes=points.features.filter(p=>p.geometry?.coordinates?.length>=2 && p.geometry.coordinates.slice(0,2).every(Number.isFinite));
        const coords=[];
        for(const feature of fixes){
            let [lon,lat]=feature.geometry.coordinates;
            if(coords.length)lon+=360*Math.round((coords[coords.length-1][1]-lon)/360);
            coords.push([lat,lon]);
        }
        const colour=()=>getComputedStyle(document.getElementById('map')).getPropertyValue('--link').trim();
        const line=L.Geodesic?new L.Geodesic([coords],{wrap:false,steps:5}):L.polyline(coords);
        line.setStyle({color:colour(),weight:3}).addTo(map);
        let index=0;
        for(const feature of fixes){
            const airport=feature.properties.icon==='airport';
            const marker=L.circleMarker(coords[index++],{radius:airport?7:4,color:'#fff',weight:2,fillColor:'#1756c5',fillOpacity:1}).addTo(map);
            const label=document.createElement('span');
            label.textContent=feature.properties.name;
            marker.bindTooltip(label,{permanent:airport,direction:'top',offset:[0,-9]});
            const info=document.createElement('span');
            info.textContent=feature.properties.popup || label.textContent;
            marker.bindPopup(info);
        }
        fit.hidden=false;
        fit.onclick=()=>map.fitBounds(line.getBounds(),{padding:[48,53],maxZoom:12});
        fit.onclick();
        new MutationObserver(()=>{
            line.setStyle({color:colour()});
        }).observe(document.documentElement,{attributes:true,attributeFilter:['data-bs-theme']});
    })();
    </script>
@endsection
