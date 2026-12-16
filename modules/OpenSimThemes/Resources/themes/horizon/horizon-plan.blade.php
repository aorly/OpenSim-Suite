@php
    // Keep OFP spacing and bookmark names, without executing markup from the plan.
    $chunks=preg_split('~<!--BKMK///(.*?)///\d+-->~s',(string)$xml->text->plan_html,-1,PREG_SPLIT_DELIM_CAPTURE);
    $sections=[];
    foreach($chunks as $i=>$chunk){
        if($i%2)continue;
        $plain=trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i',"\n",$chunk)),ENT_QUOTES|ENT_HTML5,'UTF-8'),"\r\n");
        if(trim($plain)!=='')$sections[]=['name'=>$i?$chunks[$i-1]:'Flight plan','body'=>$plain];
    }
@endphp
<section class="hz-panel bf-library">
    <details id="bf-document">
        <summary>Operational flight plan</summary>
        @if($sections)
            <div class="bf-tools">
                <select class="form-select" id="bf-section" aria-label="Jump to document section">
                    <option value="">All sections</option>
                    @foreach($sections as $i=>$part)<option value="{{ $i }}">{{ $part['name'] }}</option>@endforeach
                </select>
                <input type="search" class="form-control" id="bf-search" aria-label="Find text in flight plan" placeholder="Find in flight plan">
                <button class="bf-link" type="button" id="bf-next">Next match</button>
                <output id="bf-count"></output>
            </div>
            <div class="bf-reader" tabindex="0" aria-label="Flight plan text">
                @foreach($sections as $part)<pre>{{ $part['body'] }}</pre>@endforeach
            </div>
        @else
            <p>No text document was saved with this briefing.</p>
        @endif
    </details>
    <details>
        <summary>Navigation log · {{ count($points) }} points</summary>
        <div class="table-responsive">
            <table class="table align-middle"><thead><tr><th>Fix</th><th>Via</th><th>Altitude</th><th>Groundspeed</th><th>Elapsed</th></tr></thead>
            <tbody>
                @foreach($points as $i=>$p)
                    <tr><td><button class="bf-link" type="button" data-fix="{{ $i }}">{{ $p['name'] }}</button></td><td>{{ $p['via'] ?: '—' }}</td><td>{{ $p['alt'] }}</td><td>{{ $p['speed'] }}</td><td>{{ $p['time'] }}</td></tr>
                @endforeach
            </tbody></table>
        </div>
    </details>
    <details>
        <summary>Downloads &amp; online filing</summary>
        @if($files->isNotEmpty())
            <div class="bf-tools">
                <input class="form-control" id="bf-format" type="search" aria-label="Filter flight plan formats" placeholder="Find a simulator or aircraft">
                <select class="form-select" aria-label="Flight plan format" id="download_fms_select">
                    @foreach($files as $file)<option value="{{ $file['url'] }}">{{ $file['name'] }}</option>@endforeach
                </select>
                <a class="btn btn-primary" id="bf-download" href="{{ $files->first()['url'] }}" download>Download</a>
            </div>
        @endif
        <div class="bf-net">
            @foreach(['ivao','vatsim','poscon'] as $network)
                @if($web($xml->prefile->{$network}->link??''))<a target="_blank" rel="noopener noreferrer" href="{{ $xml->prefile->{$network}->link }}">{{ strtoupper($network) }} ↗</a>@endif
            @endforeach
            <a href="https://skyvector.com/?chart=304&amp;fpl={{ rawurlencode($dep.' '.$route.' '.$arr) }}" target="_blank" rel="noopener noreferrer">SkyVector ↗</a>
        </div>
    </details>
    <details>
        <summary>Airport weather · saved METAR &amp; TAF</summary>
        @foreach(['orig'=>$dep,'dest'=>$arr,'altn'=>(string)$xml->alternate->icao_code] as $key=>$station)
            @if($station)
                <strong>{{ $station }}</strong>
                @foreach(['metar','taf'] as $kind)
                    <p class="font-monospace">{{ (string)($xml->weather->{$key.'_'.$kind}??'') ?: strtoupper($kind).' unavailable' }}</p>
                @endforeach
            @endif
        @endforeach
    </details>
    @if($charts->isNotEmpty())
        <details><summary>Flight charts · {{ $charts->count() }}</summary>
            <div class="bf-charts">
                @foreach($charts as $image)
                    <a target="_blank" rel="noopener noreferrer" href="{{ $image['url'] }}">
                        <img loading="lazy" src="{{ $image['url'] }}" alt="{{ $image['name'] }}"> {{ $image['name'] }} ↗
                    </a>
                @endforeach
            </div>
        </details>
    @endif
    @if($static && $flight && $user->id===$simbrief->user_id)
        <details><summary>Edit in SimBrief</summary>
            <div class="bf-net">
                <a target="_blank" rel="noopener noreferrer" href="https://www.simbrief.com/system/dispatch.php?editflight=last&amp;static_id={{ rawurlencode($static) }}">Open editor ↗</a>
                <a href="{{ route('frontend.simbrief.update_ofp',['ofp_id'=>$simbrief->id,'flight_id'=>$simbrief->flight_id,'aircraft_id'=>$simbrief->aircraft_id,'sb_userid'=>(string)$xml->params->user_id,'sb_static_id'=>$static]) }}">Retrieve updated plan</a>
            </div>
        </details>
    @endif
</section>
