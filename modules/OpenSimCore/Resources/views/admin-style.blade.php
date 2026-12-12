<style>
@verbatim
.os-admin {
    --ink:#142e48; --muted:#51687f; --line:#dae3ec; --accent:#066ba7; --wash:#edf6fd;
    --jga-line:#b9c9d8; --jga-soft:white; --jga-ink:var(--ink); --jga-muted:var(--muted); --jga-surface:white;
    margin:0 auto; max-width:1500px; padding:20px clamp(12px,2.1vw,36px) 36px;
    color:var(--ink); font:14px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;
}
.os-admin *, .os-admin *::before,.os-admin *::after {box-sizing:border-box}
.os-admin .os-head,.os-admin .os-actions,.os-admin .os-trail {display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.os-admin .os-head {justify-content:space-between;margin-bottom:22px;gap:16px}
.os-admin .os-intro {flex:1 1 350px;min-width:0}
.os-admin .os-trail {font-size:13px;font-weight:600;color:var(--muted);gap:8px;margin-bottom:6px}
.os-admin .os-trail a,.os-admin .os-switch summary {color:var(--accent);text-decoration:none}
.os-admin .os-trail a:hover {text-decoration:underline}
.os-admin .os-switch {position:relative;margin:0;padding:0}
.os-admin .os-switch summary {padding:4px 0;cursor:pointer;list-style:none}
.os-admin .os-switch summary::after {content:"";display:inline-block;width:6px;height:6px;border:solid currentColor;border-width:0 1.5px 1.5px 0;transform:rotate(45deg);margin:0 2px 3px 8px}
.os-admin .os-switch nav {position:absolute;top:100%;left:-90px;display:grid;z-index:100;background:white;border-radius:12px;width:min(255px,80vw);max-height:54vh;overflow:auto;box-shadow:0 8px 36px #152b4933;padding:7px;border:1px solid var(--line)}
.os-admin .os-switch nav a {padding:9px 12px;color:var(--ink);border-radius:7px}
.os-admin .os-switch nav a:is(:hover,[aria-current]) {background:var(--wash);color:var(--accent);text-decoration:none}
.os-admin .os-head h1 {font-size:clamp(24px,2.2vw,32px);font-weight:680;line-height:1.2;letter-spacing:-.03em;margin:0;color:var(--ink);overflow-wrap:anywhere}
.os-admin .os-head p {margin:7px 0 0;color:var(--muted);font-size:14px;max-width:70ch}
.os-admin .os-page :is(.content,.container-fluid,.jcm,.jtr,.jjs,.jfr,.jgo-assign-admin) {min-height:0;margin:0;padding:0;max-width:none;width:100%;font:inherit;color:inherit;background:transparent}
.os-admin .os-page :is(h2,h3,h4,h5,.title) {font-family:inherit;color:var(--ink);font-weight:650;line-height:1.3;letter-spacing:-.018em;margin:0 0 12px;overflow-wrap:anywhere}
.os-admin .os-page :is(h2,h3) {font-size:18px}
.os-admin .os-page :is(h4,h5,.title) {font-size:16px}
.os-admin .os-page :is(p,li,label,td,th,summary) {font-family:inherit;line-height:1.5}
.os-admin .os-page p {color:var(--muted);font-size:14px}
.os-admin .os-page p:last-child {margin-bottom:0}
.os-admin .os-page :is(.card,.os-panel,.jjs-panel,.jtr-panel,.jcm-panel,.jfr-panel,.jfr-side-panel) {
    background:white;color:var(--ink);border:1px solid var(--line);border-radius:13px;
    box-shadow:0 2px 4px #16365306;padding:20px;margin:0 0 18px;min-width:0;max-width:100%;
}
.os-admin .os-page .card :is(.content,.card-body,.header) {padding:0;margin:0;min-height:0}
.os-admin .os-page .card .header {margin-bottom:14px;border:0}
.os-admin .os-page .card .table-full-width {width:100%;margin:0}
.os-admin .os-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:start}
.os-admin .os-grid>.os-panel {margin-bottom:0}
.os-admin .os-grid+.os-panel,.os-admin .os-grid+details {margin-top:18px}
.os-admin .os-stack {display:grid;gap:14px}
.os-admin .os-status {display:flex;gap:14px;flex-wrap:wrap;margin-bottom:20px}
.os-admin .os-status>div {flex:1 1 220px;background:#fff;border-radius:12px;padding:14px 18px;border:1px solid var(--line)}
.os-admin .os-status small {display:block;margin-top:4px;color:var(--muted)}
.os-admin .os-page label {font-size:13px;font-weight:600;color:var(--ink);text-transform:none;letter-spacing:normal;max-width:100%}
.os-admin .os-page form>label:has(input:not([type=checkbox],[type=radio]),select,textarea) {display:block;margin:0 0 12px}
.os-admin .os-page :is(input:not([type=hidden],[type=checkbox],[type=radio],[type=submit],[type=file],[type=color],[type=range]),select,textarea) {
    display:block;max-width:100%;width:100%;min-width:0;min-height:39px;height:auto;
    padding:8px 10px;border-radius:7px;border:1px solid #b9c9d8;background:#fff;color:var(--ink);
    box-shadow:none;line-height:1.45;font-family:inherit;font-weight:400;font-size:14px;
}
.os-admin .os-page :is(input,textarea,select):disabled {background:#f1f5f9;color:#526174}
.os-admin .os-page :is(input[type=checkbox],input[type=radio]) {accent-color:var(--accent);width:16px;height:16px;vertical-align:middle}
.os-admin .os-page textarea {min-height:86px}
.os-admin .os-page :is(.form-group,label)>:is(input:not([type=checkbox],[type=radio]),textarea,select) {margin-top:5px}
.os-admin .os-page .form-group {margin-bottom:14px}
.os-admin .os-page details:not(.os-switch)>summary {cursor:pointer;font-weight:600;color:var(--accent);padding-block:10px}
.os-admin .os-page :is(.btn,button:not(.close),.jcm-button,.jcm-primary,.jfr-primary,.jfr-secondary,.jtr-primary,.jtr-secondary),.os-admin .os-actions :is(a,button) {
    display:inline-flex;align-items:center;justify-content:center;gap:6px;text-align:center;min-height:38px;
    padding:8px 14px;border:0;border-radius:8px;font:600 13px/1.4 system-ui,sans-serif;letter-spacing:0;
    background:var(--wash);color:#075988;text-transform:none;white-space:normal;box-shadow:none;
    opacity:1;cursor:pointer;text-decoration:none;max-width:100%;
}
.os-admin .os-page :is(.btn-primary,.btn-success,.jcm-primary,.jtr-primary,.jfr-primary,button:not([class]),button[type=submit]:not(.btn,.jcm-button,.jfr-secondary,.jtr-secondary)),.os-admin .os-actions .btn-primary {background:var(--accent);color:white}
.os-admin .os-page :is(.btn-danger,.jcm-danger),.os-admin .os-actions .btn-danger {background:#fff0ef;color:#a12332}
.os-admin .os-page :is(.btn-sm,.btn-xs,td button) {min-height:32px;padding:6px 10px}
.os-admin :is(button,.btn,.os-actions a):hover {filter:brightness(.93)}
.os-admin :is(button,.btn):disabled {opacity:.55;cursor:not-allowed}
.os-admin :focus-visible {outline:3px solid #288ace;outline-offset:3px}
.os-admin .os-page :is(.table-responsive,.jfr-table-wrap,.jcm-table,.jtr-table-scroll,.os-scroll) {overflow:auto;width:100%;max-width:100%;border:0;position:relative}
.os-admin .os-page table {width:100%;border-collapse:collapse;font-size:13px;margin:0;color:var(--ink)}
.os-admin .os-page table :is(th,td) {border:0;border-bottom:1px solid #e6ecf2;padding:12px;vertical-align:middle;text-align:left;line-height:1.45;color:var(--ink);font-size:13px}
.os-admin .os-page table thead th {font-size:12px;letter-spacing:.01em;font-weight:650;text-transform:none;color:#40576e;background:#f2f6fa}
.os-admin .os-page table tbody tr {background:#fff}
.os-admin .os-page table tbody tr:hover {background:#f7fbff}
.os-admin .os-page table tbody tr:last-child>* {border-bottom:0}
.os-admin .os-page :is(.badge,.jcm-status,.jfr-status,.os-tag),.os-admin .os-tag {border-radius:6px;padding:4px 8px;display:inline-block;font:600 12px/1.4 system-ui,sans-serif;color:#32516d;background:#eaf1f8;white-space:normal}
.os-admin .os-page :is(.badge-success,.bg-success,.os-good) {background:#def6ec;color:#126447}
.os-admin .os-page :is(.badge-danger,.os-bad) {background:#ffedef;color:#a32330}
.os-admin .os-page .badge-warning {background:#fff2ce;color:#784a00}
.os-admin .os-page :is(.jcm-tabs,.acars-section-nav) {display:flex;flex-wrap:wrap;gap:4px;padding:6px;background:white;border:1px solid var(--line);border-radius:11px;margin:0 0 18px;position:static}
.os-admin .os-page :is(.jcm-tabs,.acars-section-nav) a {background:transparent;color:var(--muted);border:0;padding:9px 12px;font-size:13px;font-weight:600;border-radius:7px;text-decoration:none}
.os-admin .os-page :is(.jcm-tabs,.acars-section-nav) a:is(:hover,[aria-current=page]) {background:var(--wash);color:#035d93}
.os-admin .os-gates {display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));align-items:end;gap:14px}
.os-admin .os-page .os-gates>label {margin:0!important}
.os-admin .os-page .os-panel :is(h3,h4):not(:first-child) {margin-top:20px}
.os-admin .os-page .os-panel form+details {margin-top:12px}
.os-admin .os-page .text-muted {color:var(--muted)!important}
@media(max-width:900px){
 .os-admin .os-grid {grid-template-columns:minmax(0,1fr)}
 .os-admin .os-page :is(.jfr-layout,.jfr-library-layout) {display:block}
}
@media(max-width:650px){
 .os-admin {padding:14px 10px 24px}
 .os-admin .os-page :is(.os-panel,.card,.jcm-panel,.jfr-panel,.jtr-panel,.jjs-panel,.jfr-side-panel){padding:14px}
 .os-admin .os-page :is(.jfr-field-grid,.jtr-fields,.jjs-settings,.jcm-grid) {grid-template-columns:minmax(0,1fr)}
 .os-admin .os-page .row {margin-left:0;margin-right:0}
 .os-admin .os-page .row>[class*=col-] {padding-inline:0;min-width:0}
 .os-admin .os-page :is(h2,h3){font-size:17px}
}
.os-admin .os-page [hidden] {display:none!important}
.os-admin .os-page :is(input,textarea)::placeholder {color:#687c90;opacity:1}
.os-admin .os-page .badge {border:0;text-transform:none}
.os-admin .os-page .jfr-photo-tabs button[aria-selected=false] {background:white;color:var(--muted)}
.os-admin .os-page .jfr-photo-tabs button[aria-selected=true] {background:var(--accent);color:white}
.os-admin .os-page :is(.os-metrics,.jcm-stats,.jfr-metrics) {
    display:grid;grid-template-columns:repeat(auto-fit,minmax(125px,1fr));gap:1px;
    background:var(--line);border:1px solid var(--line);border-radius:13px;margin:0 0 18px;overflow:hidden;padding:0;
}
.os-admin .os-page :is(.os-metrics,.jcm-stats,.jfr-metrics)>div {padding:16px;background:white;border:0;border-radius:0}
.os-admin .os-page :is(.os-metrics,.jcm-stats,.jfr-metrics)>div>span {color:var(--muted);font:500 13px/1.5 system-ui,sans-serif}
.os-admin .os-page :is(.os-metrics,.jcm-stats,.jfr-metrics)>div>strong {display:block;font:650 23px/1.25 system-ui,sans-serif;color:var(--ink);margin:4px 0 0}
.os-admin .os-page .os-gates {margin-bottom:18px}
.os-admin .os-page .os-gates label {min-width:0}
.os-admin .os-page .os-remove,.os-admin .os-page button.btn.os-remove {background:#fff0ef;color:#a12332}
.os-admin .os-page .os-panel .os-toggle {display:flex;align-items:center;gap:8px;margin-bottom:12px}
.os-admin .os-page .os-status strong {margin-right:6px}
.os-admin .os-page .os-integrations td {white-space:normal}
@media(max-width:750px){
 .os-admin .os-page .os-integrations :is(tbody,table) {display:block}
 .os-admin .os-page .os-integrations thead {position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
 .os-admin .os-page .os-integrations tbody tr {display:grid;grid-template-columns:auto 1fr;gap:5px 8px;align-items:center;padding:12px 0;border-top:1px solid var(--line)}
 .os-admin .os-page .os-integrations tbody :is(th,td) {padding:0;border:0}
 .os-admin .os-page .os-integrations td:first-of-type::before {content:"+ ";color:var(--muted)}
 .os-admin .os-page .os-integrations td:nth-of-type(n+2) {grid-column:1/-1;color:var(--muted)}
 .os-admin .os-page :is(.jcm-tabs,.acars-section-nav) a {flex:1 1 40%;text-align:left}
}
@endverbatim
</style>
