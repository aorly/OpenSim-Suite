@if(request()->routeIs('frontend.simbrief.briefing') && isset($simbrief->xml))
    @php($xml=$simbrief->xml)
    <dl class="hz-planning">
        @foreach(['Block fuel'=>$xml->fuel->plan_ramp??null,'Trip fuel'=>$xml->fuel->enroute_burn??null,'Reserve'=>$xml->fuel->reserve??null,'Payload'=>$xml->weights->payload??null] as $caption=>$weight)
            @if(is_numeric((string)$weight))
                <div><dt>{{ $caption }}</dt><dd>{{ number_format((float)(string)$weight) }} {{ $xml->params->units??'' }}</dd></div>
            @endif
        @endforeach
    </dl>
    @if(!empty($xml->weather->orig_metar) || !empty($xml->weather->dest_metar))
        <details class="hz-panel mb-3">
            <summary>Departure and arrival METAR · saved briefing</summary>
            @foreach([$xml->weather->orig_metar??null,$xml->weather->dest_metar??null] as $metar)
                @if((string)$metar!=='')<p class="font-monospace mt-2 text-break">{{ (string)$metar }}</p>@endif
            @endforeach
        </details>
    @endif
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
        <dl class="hz-planning" id="hz-load-summary"></dl>
        <output class="font-monospace text-break" id="hz-route-preview"></output>
    </section>
    <script>
    document.addEventListener('DOMContentLoaded',()=>{
        const field=document.querySelector('#sbapiform [name="route"]');
        if(!field)return;
        field.setAttribute('aria-label','Planned ATC route');
        const summary=document.getElementById('hz-load-summary');
        const refresh=()=>{
            document.getElementById('hz-route-preview').textContent=field.value.trim()||'No route entered';
            summary.replaceChildren();
            for(const [label,selector] of [
                ['Passengers','[name=pax]'],['Payload','#tPayload'],['Cargo','#tCargoload'],
                ['Alternate','[name=altn]'],['Contingency','[name=contpct]'],['Reserve','[name=resvrule]'],['Units','#kgslbs']
            ]){
                const control=field.form.querySelector(selector);
                const value=control?.selectedOptions?.[0]?.textContent||control?.value;
                if(!value)continue;
                const cell=document.createElement('div'), title=document.createElement('dt'), data=document.createElement('dd');
                title.textContent=label;data.textContent=value;
                cell.append(title,data);summary.append(cell);
            }
        };
        field.form.addEventListener('change',refresh);
        field.addEventListener('input',refresh);
        refresh();
    });
    </script>
@endif
