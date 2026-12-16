<style>
@verbatim
.hz-dispatch,.hz-dispatch nav,.hz-more,.hz-ticket footer,.hz-sort div {
    display:flex;align-items:center;gap:12px;flex-wrap:wrap
}
.hz-dispatch {justify-content:space-between;margin:26px 0 20px}
.hz-dispatch h1 {margin:0;font-size:clamp(28px,3vw,44px);letter-spacing:-.05em}
.hz-dispatch nav {gap:4px;padding:5px;border-radius:var(--curve);background:var(--paper)}
.hz .hz-dispatch nav a {padding:11px 15px;font-size:14px;font-weight:600;color:var(--quiet);border-radius:min(13px,var(--curve))}
.hz .hz-dispatch nav a[aria-current] {background:var(--night);color:white}
.hz .hz-find {background:linear-gradient(105deg,var(--paper) 40%,var(--mist));margin-bottom:28px}
.hz-fields,.hz-criteria {display:grid;align-items:end;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr))}
.hz-fields:has(.hz-swap:not([hidden])) {grid-template-columns:minmax(0,1fr) auto minmax(0,1fr) minmax(120px,.6fr) auto}
.hz-find .btn {min-height:46px}
.hz-find label {font-size:13px;font-weight:650;margin-bottom:7px}
.hz-find :is(.ts-wrapper.single .ts-control,.form-control,.form-select:not(.ts-wrapper)) {min-height:46px;border-radius:min(12px,var(--curve));align-items:center;background-color:var(--paper);color:var(--ink)}
.hz-find .ts-wrapper.single .ts-control {display:flex;padding:8px 14px;border:1px solid var(--wire)}
.hz-find .ts-control input::placeholder,.hz-find .form-control::placeholder {color:var(--quiet);opacity:1}
.hz-find .hz-swap {width:44px;height:44px;border:0;border-radius:50%;background:var(--mist);color:var(--link)}
.hz-more {margin-top:16px;align-items:start;font-size:14px}
.hz-more details {flex:1;min-width:0}
.hz-more summary,.hz-sort summary,#hz-schedule-routes summary {color:var(--link);font-weight:600}
.hz-criteria,.hz-sort div {margin-top:14px}
.hz-sort[open] {width:100%}
.hz-sort div {background:var(--paper);padding:16px;border-radius:var(--curve)}
.hz-results .hz-line {margin-bottom:10px}
.hz-results .hz-ticket {display:grid;align-items:center;grid-template-columns:minmax(120px,1fr) minmax(0,3fr) minmax(144px,1fr);gap:18px;margin-block:14px}
.hz-ticket small {display:block;color:var(--quiet);font-size:13px;overflow-wrap:anywhere}
.hz-carrier a {display:inline-block;font-size:17px;font-weight:700;margin-bottom:5px}
.hz-pair {display:grid;grid-template-columns:1fr minmax(86px,.85fr) 1fr;gap:12px;align-items:start}
.hz-pair>div:last-child {text-align:right}
.hz .hz-pair a,.hz-plans h3 {display:block;font-weight:700;font-size:clamp(22px,2vw,30px);letter-spacing:-.035em;color:var(--ink)}
.hz-duration {font-size:13px;text-align:center;color:var(--quiet);padding-top:6px}
.hz-duration span {display:flex;align-items:center;gap:6px;color:var(--link)}
.hz-duration span:before,.hz-duration span:after {content:"";flex:1;border-top:1px dashed var(--quiet)}
.hz-duration i:before {transform:rotate(90deg)}
.hz-ticket-actions {display:grid;gap:8px}
.hz-ticket .btn {font-size:14px;min-height:42px}
.hz-ticket footer {grid-column:1/-1;border-top:1px dashed var(--wire);padding-top:12px;font-size:14px;font-weight:550;gap:10px 20px}
.hz-ticket footer small {margin-right:auto;max-width:100%}
.hz-plans .hz-ticket {display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px 0;border-top:1px dashed var(--wire)}
.hz-plans h3 {margin:4px 0}
@media(max-width:1080px){
    .hz-fields:has(.hz-swap:not([hidden])) {grid-template-columns:minmax(0,1fr) auto minmax(0,1fr)}
    .hz-fields .btn {grid-column:2/-1}
    .hz-results .hz-ticket {grid-template-columns:minmax(0,1fr) auto}
    .hz-carrier {grid-column:1/-1}
}
@media(max-width:700px){
    .hz .hz-fields,.hz .hz-fields:has(.hz-swap:not([hidden])),.hz-results .hz-ticket {grid-template-columns:minmax(0,1fr)}
    .hz-fields .btn {grid-column:auto}
    .hz-find .hz-swap {justify-self:end;margin:-16px 6px -32px;position:relative;z-index:2;transform:rotate(90deg)}
    .hz-dispatch nav {width:100%;display:grid;grid-template-columns:1fr 1fr;text-align:center}
    .hz .hz-dispatch nav a {padding:11px 3px}
    .hz-pair {gap:6px;grid-template-columns:1fr minmax(62px,.7fr) 1fr}
    .hz-ticket footer small {width:100%}
    .hz-ticket-actions {grid-template-columns:repeat(auto-fit,minmax(125px,1fr))}
}
@endverbatim
</style>
