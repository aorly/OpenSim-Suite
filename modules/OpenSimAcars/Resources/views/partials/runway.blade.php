<section class="od-card" id="od-landing">
    <div class="od-tools">
        <h2>Final approach · {{ $pirep->arr_airport_id }} {{ $land['runway']??'' }}</h2>
        <div class="od-controls" id="od-rwy-tools" hidden>
            <button type="button" id="od-rwy-zoom" aria-pressed="false">Last 3 NM</button>
            <button type="button" id="od-rwy-replay">Replay touchdown ↑</button>
        </div>
    </div>
    <p id="od-rwy-info">Runway plots require an arrival track and a usable runway reference.</p>
    <div id="od-rwy-plots" hidden>
        <div class="od-rwy-grid">
            <div><h3>Lateral profile</h3><small>Centreline offset · ft</small><div id="od-lateral"></div></div>
            <div><h3>Glideslope</h3><small>Height AGL · ft &nbsp; / &nbsp; Dashed 3° reference at 50 ft</small><div id="od-slope"></div></div>
        </div>
        <h3>Runway alignment &amp; rollout</h3>
        <small id="od-strip-label"></small>
        <div id="od-strip"></div>
        <div id="od-roll"></div>
        <small>Click a recorded point to move the replay. Distances are projected along the runway axis. Lateral scale is exaggerated.</small>
    </div>
    <dl id="od-rwy-stats">
        <div><dt>Touchdown from threshold</dt><dd id="od-td">{{ $v($land['distance_from_threshold_m']??null,' m') }}</dd></div>
        <div><dt>Centreline offset</dt><dd id="od-offset">{{ $v($land['centerline_offset_m']??null,' m') }}</dd></div>
        <div><dt>Recorded rollout</dt><dd id="od-length">—</dd></div>
        <div><dt>Groundspeed at last point</dt><dd id="od-last">—</dd></div>
    </dl>
</section>
<style>
#od-landing h3{font-size:16px;font-weight:650;margin:16px 0 0;color:inherit}
#od-rwy-info{color:var(--sub);margin:10px 0;font-size:14px}
.od-rwy-grid{display:grid;grid-template-columns: minmax(0,1fr) minmax(0,2fr);gap:20px}
#od-lateral,#od-slope{height:320px}
#od-strip,#od-roll{height:220px}
#od-rwy-stats{grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr))}
@media(max-width:780px){.od-rwy-grid{grid-template-columns:100%}}
</style>
