<style>
.hz .hz-launch{color:var(--link);font-size:14px;font-weight:650;white-space:nowrap}
.hz-launch i{font-size:17px;vertical-align:middle}
#hz-tools-dialog{width:min(710px,94vw);max-height:88dvh;background:var(--paper);color:var(--ink);border:0;border-radius:var(--curve);padding:var(--gap);box-shadow:0 12px 64px #0003}
#hz-tools-dialog::backdrop{background:#08152899}
#hz-tools-dialog h3{margin:20px 0 10px;font-size:15px;font-weight:650}
.hz-tool-grid,.hz-band{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr));gap:10px}
#hz-tools-dialog .hz-tool-grid{grid-template-columns:repeat(auto-fit,minmax(min(184px,100%),1fr))}
.hz .hz-tool-grid a,.hz-band a{display:flex;align-items:center;gap:9px;padding:12px;background:var(--sky);font-weight:600;font-size:14px;border-radius:min(12px,var(--curve))}
.hz-tool-grid a:hover,.hz-band a:hover{box-shadow:inset 0 0 0 1px var(--link)}
.hz .hz-tool-grid a[aria-current=page]{background:var(--action);color:white}
.hz-tool-grid i{font-size:18px}
.hz-departures,.hz-quick{margin-bottom:var(--gap)}
.hz-departures .hz-line{margin-bottom:6px}
.hz-sub,.hz-activity span,.hz-activity small,.hz-band span{color:var(--quiet);font-size:14px;font-weight:500}
.hz-times{background:var(--sky);border-radius:11px;padding:4px;display:flex}
.hz-times button{color:var(--quiet);font-weight:650;font-size:14px;padding:8px 12px;border:0;background:transparent;border-radius:8px}
.hz-times button[aria-pressed=true]{background:var(--action);color:white}
.hz-band{margin-block:14px}
.hz-band a{display:grid;gap:3px}
.hz-band strong{font-size:25px;letter-spacing:-.03em;color:var(--ink)}
.hz-band a .hz-line{margin:0}
.hz-band p{margin:0;padding:16px;background:var(--sky);border-radius:12px}
.hz-activity>a{display:grid;gap:3px;padding:12px 0;border-top:1px solid var(--wire)}
.hz-activity>a:last-child{padding-bottom:0}
.hz-activity i{color:var(--link);font-size:18px;margin-right:6px}
.hz-stats.hz-five{grid-template-columns:repeat(5,minmax(0,1fr))}
.hz .hz-hero p{margin-top:-10px}
.hz .hz-context{display:flex;align-items:center;gap:10px;overflow-x:auto;white-space:nowrap;margin-bottom:16px;padding:4px}
.hz .hz-context a{font-size:14px;font-weight:600;padding:9px 13px;border-radius:10px;background:var(--paper)}
@media(max-width:1000px){.hz-stats.hz-five{grid-template-columns:repeat(2,1fr)}.hz-stats.hz-five div:nth-child(odd){border:0}}
@media(max-width:480px){.hz-bar{gap:4px}.hz-bar strong{font-size:16px}.hz-bar .hz-icon{min-width:32px}.hz .hz-hero .hz-bids{display:inline-block;margin-top:8px}.hz-tool-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hz-tool-grid a{overflow-wrap:anywhere}}

.hz .hz-context{flex-wrap:wrap;gap:6px;padding:0}
.hz .hz-context .hz-sub{white-space:normal;margin-right:auto}
.hz .hz-context a:hover,.hz .hz-context a:focus-visible{background:var(--action);color:white}
.hz .hz-context i{margin-right:4px}
.hz-library{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(345px,100%),1fr));gap:var(--gap);align-items:start}
.hz .hz-filter{display:flex;align-items:center;gap:8px;max-width:100%;padding:8px 12px;border:1px solid var(--wire);border-radius:10px;background:var(--paper);color:var(--quiet);margin-bottom:10px}
.hz .hz-filter input{min-width:0;background:transparent;color:var(--ink);border:none}
.hz-live:fullscreen{overflow:auto;background:var(--paper)}
.hz-live:fullscreen .leaflet-container{height:calc(100dvh - 130px)!important}
.hz #hz-results [hidden],.hz .hz-filter[hidden]{display:none!important}
@media(max-width:700px){.hz .hz-context{flex-wrap:nowrap}.hz .hz-context .hz-sub{min-width:13rem}}

.hz-main{--jgo-surface:var(--paper);--jgo-surface-soft:var(--sky);--jgo-ink:var(--ink);--jgo-muted:var(--quiet);--jgo-line:var(--wire);--jgo-action:var(--action);--jgo-control-bg:var(--paper);--jgo-control-text:var(--ink);--jgo-control-border:var(--wire);--jgo-control-placeholder:var(--quiet);--jgo-control-focus:var(--link)}
.hz .jcm{--jga-surface:var(--paper);--jga-ink:var(--ink);--jga-muted:var(--quiet);--jga-soft:var(--sky);--jga-line:var(--wire);--jga-blue:var(--action);--jga-action-ink:white;--jga-focus:var(--link)}
.hz .jgd{--gd-bg:var(--paper);--gd-soft:var(--sky);--gd-text:var(--ink);--gd-muted:var(--quiet);--gd-line:var(--wire);--gd-accent:var(--action)}
.hz .jgd a:not([class]){color:var(--link)}
.hz-library>.hz-panel{min-width:0;overflow-wrap:anywhere}
.hz-leg{display:grid;grid-template-columns:1fr 3fr auto;align-items:center;gap:12px;padding:12px 0;border-top:1px solid var(--wire)}
.hz-leg small{color:var(--quiet)}
.hz-identity,.hz-pilot-stats{display:flex;gap:var(--gap);align-items:center;flex-wrap:wrap}
.hz-identity h1{margin:4px 0}
.hz-initial{display:grid;place-items:center;width:72px;height:72px;border-radius:50%;background:var(--night);color:white;font-size:30px}
.hz-pilot-stats{margin:var(--gap) 0 0;padding-top:var(--gap);border-top:1px solid var(--wire)}
.hz-pilot-stats div{flex:1 0 120px}
.hz-pilot-stats dt{color:var(--quiet);font-size:14px;font-weight:500}
.hz-pilot-stats dd{font-size:22px;font-weight:650}
@media(max-width:700px){
    .hz-leg{grid-template-columns:1fr 3fr}
    .hz-leg small{grid-column:2}
    .hz [data-hz-page="frontend.flights.show"] .card-body{overflow-x:auto;overflow-wrap:anywhere}
    .hz [data-hz-page="frontend.flights.show"] .justify-content-between{flex-wrap:wrap}
}
.hz .leaflet-container{overflow:hidden;isolation:isolate}
.hz .leaflet-container :is(.leaflet-pane,.leaflet-tile,.leaflet-marker-icon,.leaflet-marker-shadow,.leaflet-tile-container,.leaflet-map-pane svg,.leaflet-map-pane canvas){position:absolute;left:0;top:0}
.hz .leaflet-container img.leaflet-tile{max-width:none!important}
.hz .leaflet-container :is(.leaflet-top,.leaflet-bottom){position:absolute;z-index:1000;pointer-events:none}
.hz .leaflet-container .leaflet-top{top:0}
.hz .leaflet-container .leaflet-bottom{bottom:0}
.hz .leaflet-container .leaflet-right{right:0}
.hz .leaflet-container .leaflet-left{left:0}
.hz .leaflet-container .leaflet-control{pointer-events:auto}
.hz .leaflet-container .leaflet-control-zoom a{display:grid;place-items:center;width:34px;height:34px;background:var(--paper);color:var(--ink)}
.hz-tail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(230px,100%),1fr));gap:10px}
.hz-tail-grid label{display:flex;align-items:center;gap:12px;padding:15px;background:var(--sky);border-radius:12px;cursor:pointer}
.hz-tail-grid label:has(:checked){box-shadow:inset 0 0 0 2px var(--link)}
.hz-tail-grid small{display:block;color:var(--quiet)}
.hz-tail-grid [hidden]{display:none!important}
.hz-account{overflow-wrap:anywhere}
.hz-account summary{cursor:pointer;padding:8px 0;color:var(--link)}
.hz .hz-jump a{background:var(--action);color:white;white-space:normal}
.hz #hz-report .card,.hz #sbapiform .card{scroll-margin-top:85px}
.hz :is(#hz-report,#sbapiform) .card-body{overflow-x:auto}
.hz #hz-report .card-body:has(.ts-wrapper){overflow:visible}
.hz [data-hz-page^="frontend.simbrief"] :is(pre,img){max-width:100%}
.hz [data-hz-page^="frontend.simbrief"] pre{overflow:auto;max-height:70vh}

.hz .hz-journey,.hz-journey ol,.hz-traffic-list{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.hz .hz-journey{justify-content:space-between;padding:14px 18px}
.hz-journey ol{list-style:none;padding:0;margin:0;font-size:14px;color:var(--quiet)}
.hz-journey li[aria-current]{background:var(--action);color:white;padding:6px 12px;border-radius:20px;font-weight:650}
.hz-traffic-list a{background:var(--sky);padding:6px 10px;border-radius:8px}
.hz-live #live_flights_table{display:block;overflow:auto}
.hz-live #live_flights_table tr[hidden]{display:none}
.hz-live .map-info-box{height:auto;max-height:45%;overflow:auto}
.hz :is(#hz-routes,#hz-schedule-routes) summary{font-weight:650;color:var(--link);padding:12px 0}
.hz .hz-planning{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr));gap:10px;margin-top:16px}
.hz .hz-planning div{background:var(--sky);border-radius:12px;padding:12px}
.hz .hz-planning dt{font-size:14px;color:var(--quiet)}
.hz .hz-planning dd{margin:0;font-weight:600;overflow-wrap:anywhere}
.hz #sbapiform .card-header{background:var(--night)!important}
.hz #sbapiform input[type=button]{min-height:44px;width:100%}
@media(max-width:850px){
    .hz #sbapiform .row>.col-8,.hz #sbapiform .row>.col-4{width:100%}
    .hz .hz-journey ol{gap:7px;font-size:12px}
    .hz .hz-journey li[aria-current]{padding:5px 7px}
}
</style>
