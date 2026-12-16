<style>
.os-flight{--surface:var(--paper,#fff);--line:var(--wire,#dbe4ed);--sub:var(--quiet,#52647b);--space:var(--gap,20px);color:var(--ink,inherit);padding-bottom:22px}
.os-flight .of-head,.os-flight .of-line{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px}
.os-flight .of-head{margin:18px 0 24px}
.os-flight .of-head h1{font-size:clamp(28px,3vw,42px);line-height:1.1;letter-spacing:-.045em;font-weight:720;margin:6px 0}
.os-flight .of-tag{font-size:12px;letter-spacing:.1em;text-transform:uppercase;font-weight:700;color:var(--link,#1756c5)}
.os-flight .of-card{min-width:0;padding:var(--space);border-radius:var(--curve,18px);background:var(--surface);box-shadow:0 3px 20px #142b4d09;margin-bottom:var(--space);overflow-wrap:anywhere}
.os-flight .of-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,385px),1fr));gap:0 var(--space);align-items:start}
.os-flight .of-dark{background:linear-gradient(115deg,var(--night,#142b4d) 25%,#284f76);color:white}
.os-flight .of-dark :is(h2,h3,.of-tag,strong){color:white}
.os-flight .of-dark a.btn{color:var(--night,#142b4d)!important;background:white}
.os-flight .of-dark .of-tag{color:#c6e4ff}
.os-flight .of-route{font-size:clamp(21px,2.1vw,30px);font-weight:700;letter-spacing:-.035em;margin:8px 0}
.os-flight .of-route span{color:var(--sun,#ffae67);padding-inline:6px}
.os-flight .of-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:14px;align-items:end}
.os-flight label{font-size:14px;font-weight:600;display:block;margin:0;min-width:0}
.os-flight label :is(input,select,textarea){margin-top:5px;width:100%;min-height:44px}
.os-flight .of-item{border-top:1px solid var(--line);margin-top:14px;padding-top:14px}
.os-flight .of-sub{font-size:14px;color:var(--sub)}
.os-flight summary{cursor:pointer;font-weight:600;padding:8px 0}
.os-flight progress{width:100%;height:10px;accent-color:var(--action,#1756c5)}
.os-flight .of-card h2{margin:5px 0 12px;font-size:22px}
.os-flight .of-card h3{font-size:18px;margin-block:6px}
.os-flight .btn{min-height:42px}
.os-flight .of-card p:last-child{margin-bottom:0}
.os-flight .of-pill{background:var(--sky,#eef4fb);color:var(--link,#1756c5);padding:5px 10px;border-radius:20px;font-size:13px;font-weight:600}
</style>
