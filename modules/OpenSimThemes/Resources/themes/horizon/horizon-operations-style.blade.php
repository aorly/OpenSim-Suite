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
</style>
