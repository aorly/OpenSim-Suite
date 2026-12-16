<style>
.hz-sb.sb-brief{max-width:1220px;overflow-wrap:anywhere}
.sb-brief .bf-tools,.sb-brief .bf-tools>div,.sb-brief .bf-net{display:flex;flex-wrap:wrap;gap:12px;align-items:center}
.sb-brief .bf-tools{justify-content:space-between}
.sb-brief .bf-tools h2{margin:0}
.sb-brief .bf-link{border:none;background:none;color:var(--link);font-weight:600;padding:6px 0}
.sb-brief #bf-map{height:clamp(280px,36vh,430px);margin:14px 0;border-radius:12px;background:var(--sky);isolation:isolate}
.sb-brief .leaflet-tooltip{background:#142b4d;color:white;border:0;border-radius:6px;box-shadow:none;padding:3px 7px;font-weight:650}
.sb-brief .leaflet-tooltip:before{display:none}
.sb-brief .leaflet-tile-pane{filter:saturate(.45)}
html[data-bs-theme=dark] .sb-brief .leaflet-tile-pane{filter:invert(1) hue-rotate(180deg) brightness(1.3) saturate(.55)}
.sb-brief.bf-wide .sb-columns{grid-template-columns:100%}
.sb-brief.bf-wide #bf-map{height:65vh}
.sb-brief .bf-fix{font-size:14px;color:var(--quiet);padding-bottom:14px;margin-bottom:12px;border-bottom:1px solid var(--wire)}
.sb-brief #bf-waypoint{width:125px}
.sb-brief #bf-route-text{font-size:14px;user-select:all}
.sb-brief .bf-pdf{display:block;text-align:center;margin-top:12px}
.sb-brief .bf-library{padding-block:6px}
.sb-brief .bf-library details:first-child{border:0}
.sb-brief details{scroll-margin-top:90px}
.sb-brief details[open]{padding-bottom:14px}
.sb-brief .bf-library summary{font-size:16px;padding:18px 0}
.sb-brief .bf-library :is(select,input){flex:1 1 200px}
.sb-brief .bf-reader{position:relative;max-height:68vh;overflow:auto;background:var(--sky);color:var(--ink);border-radius:12px;margin:12px 0;padding:16px}
.sb-brief .bf-reader pre{overflow:visible;font:14px/1.48 ui-monospace,Consolas,monospace;color:inherit;white-space:pre;overflow-wrap:normal}
.sb-brief mark{padding:0;background:#ffe69a;color:#142b4d}
.sb-brief mark.current{background:#ff9944;outline:2px solid #bf5100}
.sb-brief .bf-net{margin:16px 0;gap:22px}
.sb-brief .bf-charts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:18px}
.sb-brief .bf-charts img{width:100%;display:block}
.sb-brief .table{white-space:nowrap}
.hz .sb-brief .leaflet-control-attribution a{color:#124785;background:none}
.sb-brief .leaflet-control-attribution{background:#ffffffe6;color:#142b4d}
@media(max-width:560px){.sb-brief .bf-reader{padding:10px}.sb-brief .bf-reader pre{font-size:12px}.sb-brief .bf-route{padding:14px}}
</style>
