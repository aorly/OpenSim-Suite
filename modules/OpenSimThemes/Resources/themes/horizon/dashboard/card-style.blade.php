<style>
.hz-board .hz-column{grid-template-columns:repeat(6,minmax(0,1fr));container-type:inline-size}
.hz-board [data-widget]{grid-column:span 6;container-type:inline-size;min-width:0}
.hz-board [data-widget]:not(:has(>section,>dl)){display:none}
.hz-board [data-widget]>:is(section,dl){margin:0!important;height:100%;min-width:0}
.hz-board [data-height="200"]{min-height:200px}
.hz-board [data-height="300"]{min-height:300px}
.hz-board [data-height="400"]{min-height:400px}
.hz-board [data-widget] h2{overflow-wrap:anywhere}
.hz-board [data-corners=square]{--curve:4px}
.hz-board [data-corners=round]{--curve:26px}
.hz-board [data-spacing=compact]{--gap:12px}
.hz-board [data-spacing=roomy]{--gap:30px}
.hz-board [data-spacing=compact]>:is(section,dl){padding-block:12px}
.hz-board [data-spacing=roomy]>:is(section,dl){padding-block:32px}
.hz-board [data-skin=stripe]>:is(section,dl){border-inline-start:5px solid var(--card-accent)}
.hz-board [data-skin=outline]>:is(section,dl){box-shadow:inset 0 0 0 2px var(--card-accent)}
.hz-board [data-skin=tinted]>:is(section,dl){background-color:color-mix(in srgb,var(--card-accent) 11%,var(--paper))}
.hz-board [data-skin=tinted]>.hz-hero{box-shadow:inset 0 -6px var(--card-accent)}
.hz-board .hz-custom i{color:var(--link);margin-right:5px}
.hz-board .hz-custom .btn{white-space:normal;overflow-wrap:anywhere}
@container (min-width: 550px){
    .hz-board [data-size=half]{grid-column:span 3}
}
@container (min-width: 820px){
    .hz-board [data-size=third]{grid-column:span 2}
    .hz-board [data-size=two-thirds]{grid-column:span 4}
}
@container (max-width: 640px){
    .hz-board [data-widget] .hz-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .hz-board [data-widget] .hz-hero>div{max-width:none}
    @media(min-width:761px){
        .hz-board [data-widget] .hz-hero .hz-airliner{display:none}
        .hz-board [data-widget] .hz-hero{padding:22px;background:var(--night)}
    }
    .hz-board [data-widget] .hz-hero h1{font-size:30px}
    .hz-board [data-widget] .hz-line{flex-wrap:wrap}
    .hz-board [data-widget] .hz-route{font-size:22px}
    .hz-board [data-widget] .hz-stats div{padding:0 12px}
}
@media(max-width:991px){
    .hz-board .hz-columns [data-widget]{width:100%}
    .hz-board [data-widget][data-height]{min-height:0}
}
@verbatim
.hz-board .hz-line{gap:10px;margin-bottom:12px}
.hz-board .hz-line:last-child{margin:0}
.hz-board .hz-panel h2{font-size:clamp(18px,2.4cqi,22px);font-weight:680}
.hz-board [data-spacing=normal]>.hz-panel{padding:clamp(16px,3cqi,24px)}
.hz-board .hz-hero h1{text-wrap:balance;margin:12px 0 20px}
.hz-board .hz-hero>div{max-width:52%}
.hz-board .hz-stats dd{font-size:clamp(20px,2.55cqi,28px);margin-top:5px}
.hz-board .hz-stats dt{font-size:14px}
.hz-board .hz-stats{padding-block:18px}
.hz-board .hz-panel .hz-tool-grid a{line-height:1.28;min-height:44px;background:var(--mist);color:var(--ink);font-weight:550}
.hz-board .hz-tool-grid a i{color:var(--link);font-size:17px}
.hz-board .hz-departures .hz-tool-grid{grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr))}
.hz-board .hz-departures .hz-tool-grid a{background:transparent;justify-content:center;padding:8px}
.hz-board .hz-departures .hz-tool-grid a:hover{background:var(--mist);box-shadow:none}
.hz-board .hz-departures>.hz-sub{margin:-5px 0 16px}
.hz-board .hz-departures .hz-band{grid-template-columns:repeat(3,minmax(0,1fr));margin:0 0 10px}
@container(min-width:781px){
 .hz-board .hz-departures .hz-band:has(>a:nth-child(4):last-child),
 .hz-board .hz-departures .hz-band:has(>a:nth-child(2):last-child){grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container(min-width:1030px){
 .hz-board .hz-departures .hz-band:has(>a:nth-child(4):last-child){grid-template-columns:repeat(4,minmax(0,1fr))}
}
.hz-board .hz-band>p{grid-column:1/-1}
.hz-board .hz-band .hz-ticket{display:grid;grid-template-columns:minmax(0,1fr);background:var(--sky);gap:0;overflow:hidden;padding:0;border-radius:min(16px,var(--curve))}
.hz-board .hz-ticket .hz-ticket-sky{position:relative;isolation:isolate;display:grid;align-content:center;color:white;gap:4px;padding:15px 44px 15px 17px;min-height:91px;background:linear-gradient(115deg,#102c51 12%,#275d92 60%,#86cce0)}
.hz-board .hz-ticket:nth-child(3n+2) .hz-ticket-sky{background:linear-gradient(115deg,#18374b,#20616c 60%,#8bcfbd)}
.hz-board .hz-ticket:nth-child(3n) .hz-ticket-sky{background:linear-gradient(115deg,#292e53,#655079 65%,#efa36c)}
.hz-ticket-sky svg{position:absolute;width:100%;height:100%;inset:0;z-index:-1}
.hz-board .hz-ticket-sky b{font-size:12px;letter-spacing:.08em}
.hz-board .hz-ticket-sky i{position:absolute;inset:14px 14px auto auto;color:#fff}
.hz-board .hz-ticket-sky strong{font-size:22px;line-height:1.15;color:white;text-shadow:0 1px 5px #13243977}
.hz-board .hz-band .hz-ticket .hz-sector{margin:12px 16px 8px;font-size:19px;letter-spacing:.01em}
.hz-board .hz-sector i:before{order:1}
.hz-board .hz-sector i:after,.hz-board .hz-sector i{flex:1}
.hz-board .hz-band .hz-ticket .hz-ticket-foot{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;margin:0 16px;padding:9px 0 12px;gap:4px}
.hz-ticket-foot b{color:var(--ink)}
.hz-board .hz-performance{display:flex;flex-wrap:wrap;justify-content:space-between;background:var(--mist);padding:14px 16px;gap:12px;border-radius:min(12px,var(--curve))}
.hz-performance dt,.hz-log-meta{font-size:13px;font-weight:500;color:var(--quiet)}
.hz-performance dd{font-size:18px;font-weight:680;margin:3px 0 0}
.hz-log-meta,.hz-wx-empty{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:space-between}
.hz-board .hz-recent .hz-route{margin:12px 0}
.hz-wx-empty{justify-content:start;color:var(--quiet);font-size:14px}
.hz-wx-empty i{font-size:24px;color:var(--link)}
.hz-replay{background:var(--action);padding:9px 14px;border-radius:min(12px,var(--curve));color:white!important}
.hz-board .hz-activity>a:first-of-type{border:0;padding-top:4px}
.hz-board .hz-activity>a:is(.hz-job,.hz-event){grid-template-columns:minmax(0,1fr) auto;gap:4px 12px;align-items:center}
.hz-board .hz-activity>a.hz-event{grid-template-columns:auto minmax(0,1fr) auto}
.hz-board .hz-activity>a:is(.hz-job,.hz-event) strong{color:var(--ink);font-size:16px}
.hz-board .hz-activity>a:is(.hz-job,.hz-event):hover strong{color:var(--link)}
.hz-board .hz-activity>a:is(.hz-job,.hz-event) small{grid-column:-2;grid-row:1/3;font-size:13px}
.hz-board .hz-event>i,.hz-board .hz-event>img{grid-row:1/3;width:50px;height:50px;border-radius:min(var(--curve),12px);object-fit:cover;background:var(--mist);display:grid;place-items:center;font-size:22px;margin:0}
.hz-board .hz-activity .hz-event:nth-of-type(even)>i{background:color-mix(in srgb,var(--sun) 20%,var(--paper));color:var(--ink)}
.hz-board .hz-bulletins .card-body{font-size:15px;line-height:1.65}
@media (prefers-reduced-motion:no-preference){
 .hz-board .hz-ticket{transition:transform .18s ease, box-shadow .18s ease}
 .hz-board .hz-ticket:is(:hover,:focus-visible){transform:translateY(-3px);box-shadow:0 8px 18px #102e5624}
}
@container(max-width:780px){
 .hz-board .hz-departures .hz-band{grid-template-columns:1fr;gap:8px}
 .hz-board .hz-band .hz-ticket{grid-template-columns:38% minmax(0,1fr);align-content:stretch;align-items:stretch}
 .hz-board .hz-ticket .hz-ticket-sky{grid-row:1/3;padding:10px 12px;min-height:82px}
 .hz-board .hz-ticket-sky i{display:none}
 .hz-board .hz-ticket-sky strong{font-size:17px}
 .hz-board .hz-band .hz-ticket .hz-sector{font-size:16px;margin:10px 12px 6px}
 .hz-board .hz-band .hz-ticket .hz-ticket-foot{font-size:12px;padding:6px 0 9px;margin:0 12px}
 .hz-board .hz-departures .hz-tool-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container(max-width:480px){
 .hz-board .hz-activity>a:is(.hz-job,.hz-event) small{grid-column:auto;grid-row:auto}
 .hz-board .hz-activity>a.hz-event{grid-template-columns:auto minmax(0,1fr)}
 .hz-board .hz-activity>a.hz-job{grid-template-columns:1fr}
 .hz-board .hz-event>i,.hz-board .hz-event>img{grid-row:1/4}
 .hz-board .hz-times{width:100%}
 .hz-board .hz-times button{flex:1;padding:10px 4px}
 .hz-board .hz-panel .hz-tool-grid a{font-size:13px}
 .hz-board .hz-departures>.hz-sub{font-size:13px;margin:0 0 12px}
}
@container(max-width:335px){
 .hz-board .hz-band .hz-ticket .hz-sector{font-size:14px;gap:4px}
 .hz-board .hz-ticket-sky strong{font-size:15px}
 .hz-board .hz-departures .hz-tool-grid a{justify-content:start;padding:5px}
}
.hz-board .hz-hero h1 br{display:none}
.hz-board .hz-activity:has(.hz-empty-link){display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.hz-board .hz-activity:has(.hz-empty-link) .hz-line{margin:0}
.hz-board .hz-activity:has(.hz-empty-link) .hz-line a{display:none}
.hz-board .hz-activity a.hz-empty-link{padding:0;font-size:14px}
.hz-board .hz-band .hz-ticket-sky:after{content:'';position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,#081c3644,transparent)}
.hz-board .hz-band .hz-ticket-sky strong{text-wrap:balance;overflow-wrap:anywhere;word-break:normal;hyphens:auto}
.hz-board .hz-stats div{display:grid;grid-template-rows:1fr auto}
.hz-board .hz-panel .hz-tool-grid a:hover{text-decoration:none}
@container(max-width:780px){
 .hz-board [data-widget] .hz-stats.hz-five div:last-child{padding-inline:12px}
 .hz-board .hz-band .hz-ticket-sky strong{overflow-wrap:anywhere;font-size:clamp(14px,4cqi,17px)}
 .hz-board .hz-home-dispatch .jgd-widget{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container(max-width:440px){
 .hz-board .hz-home-dispatch .jgd-widget{grid-template-columns:1fr}
 .hz-board .hz-stats.hz-five div:last-child{padding-inline:12px}
 .hz-board .hz-hero>div{max-width:none}
 .hz-board .hz-ticket .hz-ticket-sky{padding-inline:9px}
}
@endverbatim
</style>
