<style>
.hz-sb{max-width:1100px;margin:auto;display:grid;gap:16px}
.hz-sb .sb-sector{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;padding:clamp(20px,3vw,34px);background:var(--night);border-radius:var(--curve);color:#fff}
.hz-sb .sb-kicker{font-size:13px;font-weight:650;letter-spacing:.08em;text-transform:uppercase}
.hz-sb h1{display:flex;align-items:center;gap:18px;font-size:clamp(26px,4vw,48px);letter-spacing:-.04em;margin:8px 0 0;color:inherit}
.hz-sb h1 i{font-size:.57em;color:var(--sun);transform:rotate(90deg)}
.hz-sb .sb-meta{display:flex;gap:clamp(12px,3vw,40px);flex-wrap:wrap;font-size:13px}
.hz-sb .sb-meta strong{display:block;font-size:16px;margin-top:3px}
.hz-sb .sb-note{display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:14px;padding-inline:5px}
.hz-sb .sb-columns{display:grid;grid-template-columns:minmax(0,1.9fr) minmax(325px,1fr);align-items:start;gap:var(--gap)}
.hz-sb .hz-panel{min-width:0;padding:clamp(18px,2.4vw,30px)}
.hz-sb h2{font-size:21px;margin:0 0 16px}
.hz-sb .sb-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:20px}
.hz-sb label{display:grid;gap:6px;min-width:0;font-size:14px;font-weight:600}
.hz-sb .sb-route{grid-column:1/-1}
.hz-sb :is(.form-control,.form-select){width:100%;min-width:0;font-size:14px;min-height:44px}
.hz-sb details{border-top:1px solid var(--wire)}
.hz-sb summary{font-weight:600;cursor:pointer;padding:15px 0;color:var(--link)}
.hz-sb dl{margin:0 0 14px}
.hz-sb dl div{display:flex;gap:10px;justify-content:space-between;padding:7px 0;font-size:14px}
.hz-sb dt{color:var(--quiet);font-weight:450}
.hz-sb dd{font-weight:650;text-align:right;margin:0;overflow-wrap:anywhere}
.hz-sb #sb-create{min-height:48px}
.hz-sb small{display:block;text-align:center;color:var(--quiet);margin-top:10px}
@media(max-width:850px){.hz-sb .sb-columns{grid-template-columns:100%}}
@media(max-width:560px){.hz-sb .sb-fields{grid-template-columns:100%}.hz-sb .sb-meta strong{font-size:14px}.hz-sb .sb-meta{font-size:12px}.hz-sb .sb-note{font-size:13px}}
</style>
