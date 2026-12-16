<style>
@verbatim
.hz-sector-grid {display:grid;grid-template-columns:minmax(0,2fr) minmax(310px,1fr);gap:var(--gap)}
.hz-overview {position:relative;background:linear-gradient(125deg,var(--paper) 40%,var(--mist))}
.hz-overview h1 {font-size:24px;letter-spacing:-.04em;margin:0}
.hz-overview .hz-line>span,.hz-endpoints span,.hz-overview dt,.hz-prepare p,.hz-prepare small,.hz-wx small {font-size:14px;color:var(--quiet)}
.hz-endpoints {display:grid;grid-template-columns:1fr .85fr 1fr;gap:12px;align-items:start;margin:24px 0}
.hz-endpoints>div:last-child {text-align:right}
.hz .hz-endpoints a {font-weight:730;font-size:clamp(28px,3.8vw,60px);letter-spacing:-.05em;color:var(--ink);line-height:1.1}
.hz-endpoints strong {display:block;margin-top:8px;font-size:17px}
.hz-track {text-align:center;padding-top:6px;color:var(--quiet);font-size:14px}
.hz-track span {display:flex;align-items:center;gap:8px}
.hz-track span:before,.hz-track span:after {content:"";flex:1;border-top:1px dashed var(--quiet)}
.hz-track i:before {color:var(--link);font-size:22px;transform:rotate(90deg)}
.hz-overview dl {display:flex;gap:12px 32px;flex-wrap:wrap;border-top:1px dashed var(--wire);padding-top:14px;margin:0}
.hz-overview dt {font-weight:500}
.hz-overview dd {font-weight:650;margin:0}
.hz-prepare,.hz-side {display:flex;flex-direction:column;gap:12px;min-width:0}
.hz-prepare {justify-content:center}
.hz-prepare :is(p,h2,.hz-kicker) {margin:0}
.hz-prepare>a:not(.btn) {font-size:14px;font-weight:600;align-self:start}
.hz-chart #map {height:clamp(310px,43vh,500px);border-radius:min(15px,var(--curve));isolation:isolate;background:var(--sky)}
html[data-bs-theme=dark] .hz-chart .leaflet-tile-pane {filter:invert(1) hue-rotate(180deg) brightness(1.3) saturate(.55)}
.hz-chart .leaflet-tooltip {background:var(--night);color:white;border:0;box-shadow:none;font-weight:bold}
.hz-chart .leaflet-tooltip:before {display:none}
.hz-wx .nav {background:var(--sky);padding:4px;border-radius:12px;margin:16px 0;gap:4px}
.hz-wx .nav-link {flex:auto;font-weight:650;font-size:14px;color:var(--quiet)}
.hz-wx .nav-link.active {background:var(--action);color:white}
.hz-wx .tab-pane>span {display:block;font:14px/1.6 ui-monospace,monospace;padding:0!important;margin:10px 0}
.hz-wx .tab-pane>.btn {width:100%;font-size:14px}
.hz-related {display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(126px,100%),1fr));font-size:14px;font-weight:600}
.hz-related i {margin-right:7px}
@media(max-width:900px),(min-width:992px) and (max-width:1120px) {
    .hz-sector-grid {grid-template-columns:minmax(0,1fr)}
}
@media(max-width:520px) {
    .hz-endpoints {gap:5px;grid-template-columns:1fr 66px 1fr;margin:18px 0}
    .hz-endpoints span,.hz-track {font-size:12px}
    .hz-endpoints strong {font-size:14px}
    .hz-overview .hz-line {gap:8px}
}
@endverbatim
</style>
