<script>
document.addEventListener('DOMContentLoaded',()=>{
    const form=document.getElementById('airportForm');
    if(!form)return;
    const {icao,lat,lon}=form.elements;
    if(!icao || (icao.value && icao.value!==@json($code)))return;
    icao.value=@json($code);
    @if($point)
    if(lat && lon && !lat.value && !lon.value){
        lat.value=@json($point->lat);
        lon.value=@json($point->lon);
    }
    @endif
});
</script>