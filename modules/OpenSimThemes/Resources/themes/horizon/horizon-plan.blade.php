@if(request()->routeIs('frontend.simbrief.briefing') && isset($simbrief->xml))
    @php($planRoute=trim((string)($simbrief->xml->general->route??'')))
    @if($planRoute!=='')
        <section class="hz-panel mb-3">
            <div class="hz-line">
                <h2>ATC route</h2>
                <button type="button" class="btn btn-primary" id="hz-copy-route" hidden>Copy route</button>
            </div>
            <p class="font-monospace text-break" id="hz-route">{{ $planRoute }}</p>
            <output id="hz-route-status" class="hz-sub"></output>
        </section>
        <script>
        (()=>{
            const button=document.getElementById('hz-copy-route');
            if(!navigator.clipboard?.writeText)return;
            button.hidden=false;
            button.onclick=async()=>{
                const status=document.getElementById('hz-route-status');
                try{
                    await navigator.clipboard.writeText(document.getElementById('hz-route').textContent);
                    status.textContent='Route copied';
                }catch{status.textContent='Clipboard unavailable. Select the route to copy it manually.'}
            };
        })();
        </script>
    @endif
@elseif(request()->routeIs('frontend.simbrief.generate') && isset($flight,$aircraft))
    <section class="hz-panel mb-3">
        <div class="hz-line">
            <h2>{{ $flight->dpt_airport_id }} → {{ $flight->arr_airport_id }}</h2>
            <strong>{{ $aircraft->registration }} · {{ $aircraft->icao }}</strong>
        </div>
        <p class="hz-sub">{{ $flight->ident }} · Scheduled block time @minutestotime($flight->flight_time)</p>
        <output class="font-monospace text-break" id="hz-route-preview"></output>
    </section>
    <script>
    document.addEventListener('DOMContentLoaded',()=>{
        const field=document.querySelector('#sbapiform [name="route"]');
        if(!field)return;
        field.setAttribute('aria-label','Planned ATC route');
        const refresh=()=>document.getElementById('hz-route-preview').textContent=field.value.trim()||'No route entered';
        field.addEventListener('input',refresh);
        refresh();
    });
    </script>
@endif
