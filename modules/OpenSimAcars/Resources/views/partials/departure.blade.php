<section class="od-card" id="od-departure">
    <div class="od-tools">
        <h2>Departure analysis · {{ $pirep->dpt_airport_id }} <span id="od-dep-runway"></span></h2>
        <div class="od-controls">
            <button type="button" id="od-dep-focus" hidden>First 3 NM</button>
            <button type="button" id="od-dep-jump" hidden>Replay liftoff ↑</button>
        </div>
    </div>
    <p id="od-dep-info">No detailed departure samples available.</p>
    <div id="od-dep-graphs" hidden>
        <div class="od-rwy-grid">
            <div id="od-dep-side"><h3>Lateral profile</h3><small id="od-dep-axis"></small><div id="od-dep-lateral"></div></div>
            <div id="od-dep-main"><h3>Climb profile</h3><small id="od-dep-label"></small><div id="od-dep-climb"></div></div>
        </div>
        <div class="od-controls" id="od-dep-events"></div>
        <div id="od-dep-ground">
            <h3>Takeoff roll</h3>
            <small id="od-dep-groundlabel"></small>
            <div id="od-dep-roll"></div>
        </div>
        <dl id="od-dep-stats"></dl>
    </div>
</section>
<style>
#od-departure h3{font-size:16px;font-weight:650;margin:16px 0 0;color:inherit}
#od-dep-info{color:var(--sub);margin:10px 0;font-size:14px}
#od-dep-lateral,#od-dep-climb{height:320px}
#od-dep-roll{height:230px}
#od-dep-events button{font-size:13px;min-height:36px}
#od-dep-stats{grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr))}
#od-dep-side[hidden]+#od-dep-main{grid-column:1/-1}
</style>
