<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<style>
.os-db{--bg:var(--paper,var(--bs-body-bg,#fff));--txt:var(--ink,var(--bs-body-color,#17263d));--sub:var(--quiet,var(--bs-secondary-color,#52627a));--mute:var(--sky,var(--bs-tertiary-bg,#edf3fa));--navy:var(--night,#142b4d);--blue:var(--action,#1756c5);--round:var(--curve,18px);max-width:1220px;margin:auto;color:var(--txt);display:grid;grid-template-columns:100%;gap:16px;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.os-db header,.os-db .od-tools,.os-db .od-meta,.os-db .od-controls,.os-db .od-times{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.os-db header,.os-db .od-tools{justify-content:space-between}
.os-db header{padding:clamp(20px,3vw,34px);border-radius:var(--round);background:var(--navy);color:#fff}
.os-db .od-meta{gap:clamp(16px,3vw,40px);font-size:13px}
.os-db .od-meta b{display:block;font-size:17px}
.os-db .od-cap{font-size:13px;font-weight:650;text-transform:uppercase;letter-spacing:.07em}
.os-db h1{font-size:clamp(26px,4vw,48px);font-weight:700;letter-spacing:-.04em;margin:4px 0 0;color:#fff}
.os-db h1 span{color:var(--sun,#ffae67)}
.os-db small,.os-db .od-times,.os-db dt{color:var(--sub);font-size:13px}
.os-db .od-times b{color:var(--txt)}
.os-db .od-card{min-width:0;background:var(--bg);border-radius:var(--round);padding:clamp(16px,2vw,26px);box-shadow:0 6px 26px #152b4c08}
.os-db h2{color:inherit;font-size:21px;font-weight:700;letter-spacing:-.03em;margin:0}
.os-db .od-grid,.os-db .od-pair{display:grid;grid-template-columns:minmax(0,2fr) minmax(290px,1fr);gap:18px;margin:16px 0}
.os-db .od-pair{grid-template-columns:repeat(2,minmax(0,1fr));margin:0}
.os-db #od-map{height:345px;isolation:isolate;border-radius:12px;background:var(--mute)}
.os-db.od-wide .od-grid{grid-template-columns:100%}
.os-db.od-wide #od-map{height:62vh}
.os-db .leaflet-tile-pane{filter:saturate(.38)}
html[data-bs-theme=dark] .os-db .leaflet-tile-pane{filter:invert(1) hue-rotate(180deg) brightness(1.3) saturate(.55)}
.os-db .leaflet-tooltip{background:#142b4d;color:white;border:0;border-radius:6px;box-shadow:none;padding:3px 7px;font-weight:650}
.os-db .leaflet-tooltip:before{display:none}
.hz .os-db .leaflet-control-attribution a{color:#124785}
.os-db .od-side{background:var(--mute);padding:18px;border-radius:12px}
.os-db dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:18px 0 0}
.os-db dt{font-weight:500}
.os-db dd{font-weight:650;font-size:17px;margin:2px 0 0}
.os-db #od-live{margin-bottom:20px}
.os-db button,.os-db select{border:0;border-radius:10px;background:var(--mute);color:var(--txt);min-height:40px;padding:8px 13px;font-size:14px;font-weight:600;max-width:100%}
.os-db button:hover{box-shadow:inset 0 0 0 1px var(--blue)}
.os-db button[aria-pressed=true],.os-db #od-play{background:var(--blue);color:white}
.os-db #od-play{min-width:78px}
.os-db #od-scrub{flex:1;min-width:65px;accent-color:var(--blue)}
.os-db .od-controls{gap:6px}
.os-db #od-tabs{margin-top:14px}
.os-db #od-chart{height:470px}
.os-db .od-logs summary{padding:12px 0;font-weight:650;cursor:pointer}
.os-db .od-logs .od-tools{padding:10px 0}
.os-db [hidden]{display:none!important}
@media(max-width:850px){.os-db .od-grid,.os-db .od-pair{grid-template-columns:100%}.os-db #od-map{height:290px}.os-db .od-meta b,.os-db dd{font-size:15px}.os-db button,.os-db select{font-size:13px;padding:7px 9px}.os-db .od-times{gap:8px}}
</style>
