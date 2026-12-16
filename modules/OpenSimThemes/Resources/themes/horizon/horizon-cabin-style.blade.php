<style>
@verbatim
.hz {
    --sky:#edf4fa;
    --ink:#142942;
    --quiet:#4c6379;
    --wire:#d3e2ef;
    --mist:color-mix(in srgb,var(--action) 8%,var(--paper));
    --haze:#add6f8;
    font-family:Inter,"Segoe UI",system-ui,sans-serif;
    font-variant-numeric:tabular-nums;
}
html[data-bs-theme=dark] .hz {--haze:#325980;--mist:color-mix(in srgb,var(--link) 10%,var(--paper))}
.hz .hz-panel,.hz .card,.hz .hz-stats {box-shadow:0 6px 24px #123b6410}
.hz .cc-window a.cc-link {color:white;opacity:1;text-decoration:underline}
.hz .cc-window a.cc-btn {color:var(--night);background:white}
.hz .hz-filters :is(input,textarea)::placeholder {color:var(--quiet);opacity:1}
.hz .hz-bar strong {font-weight:650}
.hz .hz-main h2 {letter-spacing:-.036em}
.hz-menu a[aria-current] {box-shadow:inset 3px 0 var(--sun);background:#ffffff20}
.hz .hz-icon {background:var(--paper);border-radius:min(24px,var(--curve))}
.hz-hero {
    background:linear-gradient(112deg,var(--night) 17%,color-mix(in srgb,var(--night) 87%,var(--action)) 39%,transparent 80%),
        linear-gradient(160deg,#528bc4,var(--haze) 70%,color-mix(in srgb,var(--sun) 25%,var(--paper)));
}
.hz-hero>div {max-width:49%}
.hz-airliner {position:absolute;width:55%;height:100%;right:0;top:0;pointer-events:none;z-index:-1}
.hz-hero .btn {border-radius:min(30px,calc(var(--curve)*2));font-size:15px;line-height:1.35}
.hz-hero .hz-bids {display:inline-block;margin:12px 0 0 12px}
.hz-hero .hz-bids i {margin:0 5px 0 0}
.hz-hero .hz-eyebrow {color:white;display:flex;align-items:center;gap:10px;letter-spacing:.1em}
.hz-hero .hz-eyebrow:before {content:"";width:24px;height:3px;background:var(--sun);flex:none}
.hz-login .hz-airliner {width:100%;height:63%;top:0}
.hz-login .hz-hero {padding-top:clamp(170px,20vw,270px);background:linear-gradient(170deg,var(--haze),#528bc4 44%,var(--night) 78%)}
.hz-login h1 {margin-bottom:0}
.hz-stats dt {display:flex;gap:6px;align-items:center}
.hz-stats i {display:grid;place-items:center;min-width:28px;height:28px;border-radius:50%;background:var(--mist)}
.hz-stats dd {margin-top:10px}
.hz-kicker {display:block;color:var(--link);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin-bottom:6px}
.hz .hz-times {border-radius:min(25px,calc(var(--curve)*2));max-width:100%}
.hz .hz-times button {border-radius:inherit;min-height:40px;padding-inline:clamp(8px,2vw,17px)}
.hz .hz-band {grid-template-columns:repeat(auto-fit,minmax(min(224px,100%),1fr));gap:14px}
.hz .hz-band a {background:linear-gradient(120deg,var(--mist),var(--sky));padding:16px;gap:10px;align-content:start}
.hz .hz-band a:hover {text-decoration:none!important}
.hz .hz-band small {font-size:13px;font-weight:700;color:var(--link)}
.hz .hz-band .hz-sector {display:flex;align-items:center;gap:9px;font-size:clamp(18px,1.65vw,25px);letter-spacing:-.025em}
.hz-sector i {display:flex;align-items:center;flex:1;gap:5px;color:var(--link);font-size:15px}
.hz-sector i:before {transform:rotate(90deg)}
.hz-sector i:after {content:"";border-top:1px dashed var(--quiet);opacity:.65;flex:1}
.hz .hz-band .hz-sector+span {padding-top:10px;border-top:1px dashed var(--wire);font-size:13px}
@media(max-width:1050px) {
    .hz-login .hz-hero {padding-top:155px}
    .hz-login .hz-airliner {height:155px}
}
@media(max-width:760px) {
    .hz-hero {padding-top:155px;background:linear-gradient(165deg,var(--haze),#528bc4 23%,var(--night) 53%)}
    .hz-airliner {width:100%;height:150px}
    .hz-hero>div {max-width:none}
    .hz-stats dt {font-size:13px}
    .hz-stats i {margin:0}
}
@media(max-width:400px) {
    .hz-stats i {display:none}
    .hz-hero .hz-bids {font-size:14px;margin-left:6px}
    .hz-hero .btn {padding:12px 14px}
}
@media(prefers-reduced-motion:no-preference) {
    .hz-airliner {animation:hz-arrive .75s cubic-bezier(.16,1,.3,1)}
    @keyframes hz-arrive {from{opacity:0;transform:translate(-28px,10px)}}
    .hz .hz-band a,.hz .hz-hero .btn {transition:transform .18s ease,box-shadow .18s ease}
    @media(hover:hover) {
        .hz .hz-band a:hover,.hz .hz-hero .btn:hover {transform:translateY(-2px);box-shadow:0 6px 16px #163e6120}
    }
}
@endverbatim
</style>
