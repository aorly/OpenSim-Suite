<style>
:root {
    --night:{{ $hz['primary'] }}; --sun:{{ $hz['accent'] }}; --action:{{ $hz['action'] }};
    --curve:{{ $hz['radius'] }}px; --gap:{{ $hz['density']==='compact'?14:22 }}px;
}
@verbatim
.hz{--paper:#fff;--sky:#f2f5f9;--ink:#17263d;--quiet:#56657a;--wire:#dce4ef;--link:var(--action);--bs-body-color:var(--ink);--bs-body-bg:var(--paper);--bs-border-color:var(--wire);--bs-secondary-color:var(--quiet);--bs-link-color:var(--link);--bs-primary:var(--action);--rail:224px;background:var(--sky);color:var(--ink);font:15px/1.5 system-ui,sans-serif}
html[data-bs-theme=dark] .hz{--paper:#172334;--sky:#0e1725;--ink:#edf5ff;--quiet:#b2c2d7;--wire:#30435c;--link:#9fcaff;color-scheme:dark}
.hz a:not(.btn,.dropdown-item,.nav-link,.page-link){color:var(--link);text-decoration:none}
.hz a:hover{text-decoration:underline!important;text-underline-offset:4px}
.hz .btn-primary,.hz .bg-primary,.hz .page-item.active .page-link{background:var(--action)!important;color:white;border-color:var(--action)}
.hz .btn-primary:hover{filter:brightness(.88)}
.hz .btn-outline-primary{--bs-btn-color:var(--link);--bs-btn-border-color:var(--link);--bs-btn-hover-bg:var(--action);--bs-btn-hover-color:white}
.hz .btn{font-weight:600;border-radius:min(11px,var(--curve));padding:.58em 1em}
.hz .card,.hz-panel,.hz-stats{border:0;border-radius:var(--curve);background-color:var(--paper);box-shadow:0 3px 14px #0e233508}
.hz .card-header.bg-primary{background:var(--night)!important}
.hz .card-header{font-weight:650;padding:16px 20px}
.hz .form-control,.hz .form-select{border-color:color-mix(in srgb,var(--wire) 68%,var(--quiet));border-radius:min(10px,var(--curve))}
.hz :focus-visible{outline:3px solid var(--link);outline-offset:3px}
#hz-nav{position:fixed;inset:0 auto 0 0;width:var(--rail);background:var(--night)!important;color:white}
.hz-menu{display:flex;flex-direction:column;gap:32px;width:100%;height:100%;overflow:auto;padding:26px 15px}
.hz-menu a,.hz-menu summary{display:flex;align-items:center;gap:13px;font-size:14px;font-weight:550;padding:11px 14px;color:#ffffffdc!important;border-radius:min(var(--curve),11px);overflow-wrap:anywhere;line-height:1.35}
.hz-menu a:hover,.hz-menu a[aria-current]{background:#ffffff1a;color:white!important;text-decoration:none!important}
.hz-menu a[aria-current] i{color:var(--sun)}
.hz-menu :focus-visible{outline-color:white}
.hz-menu i{font-size:18px}
.hz-menu .hz-logo{padding:0 8px;gap:9px;letter-spacing:-.03em;font-size:19px;color:white!important;font-weight:750}
.hz-logo svg{flex:none}
.hz-shell{margin-left:var(--rail);display:flex;flex-direction:column;min-height:100vh}
.hz-bar,.hz-footer,.hz-main{width:min(100%,1470px);margin-inline:auto;padding-inline:clamp(16px,3vw,48px)}
.hz-bar,.hz-footer,.hz-line,.hz-user{display:flex;align-items:center;gap:16px}
.hz-bar{min-height:76px}
.hz-bar strong{font-size:19px;letter-spacing:-.035em;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}
.hz-bar time{color:var(--quiet);font-variant-numeric:tabular-nums;font-weight:600;font-size:13px;white-space:nowrap}
.hz-user{gap:9px;color:var(--ink)!important;font-size:14px;font-weight:650}
.hz-user i,.hz-icon{font-size:21px}
.hz-icon{background:transparent;color:inherit;border:none;min-width:38px;min-height:42px}
.hz-footer,.hz-line{justify-content:space-between;flex-wrap:wrap}
.hz-footer{margin-top:auto;padding-block:28px;color:var(--quiet);font-size:13px}
.hz-main{min-width:0;padding-bottom:24px}
.hz h1,.hz h2{font-weight:730;letter-spacing:-.04em}
.hz h2{font-size:21px;margin:0 0 18px}
.hz-line{margin-bottom:18px}
.hz-line h2,.hz-line:last-child{margin:0}
.hz-line a{font-size:14px;font-weight:600}
.hz-hero{position:relative;isolation:isolate;overflow:hidden;border-radius:var(--curve);color:white;background:var(--night);margin-bottom:var(--gap);padding:clamp(26px,3.2vw,52px)}
.hz-hero>div{max-width:62%}
.hz-hero h1{font-size:clamp(32px,3.7vw,62px);line-height:1.04;margin:14px 0 26px;overflow-wrap:anywhere;letter-spacing:-.055em}
.hz-hero .btn{background:white;color:var(--night);border:none;padding:12px 19px}
.hz-hero i{margin-left:12px}
.hz-hero .hz-bids{color:white!important;margin-left:20px;font-weight:600}
.hz-eyebrow{font-size:12px;letter-spacing:.13em;text-transform:uppercase;font-weight:700}
.hz-home{padding-block:clamp(56px,8vw,130px)}
.hz-stats{display:grid;grid-template-columns:repeat(4,1fr);margin:0 0 var(--gap);padding-block:var(--gap);row-gap:22px}
.hz-stats div{padding:0 var(--gap);border-left:1px solid var(--wire);min-width:0;overflow-wrap:anywhere}
.hz-stats div:first-child{border:0}
.hz-stats dt{color:var(--quiet);font-weight:530;font-size:14px}
.hz-stats i{color:var(--link);margin-right:5px}
.hz-stats dd{margin:5px 0 0;font-size:clamp(21px,2vw,32px);font-weight:680;letter-spacing:-.045em;line-height:1.2}
.hz-grid,.hz-stack,.hz-crew{display:grid;gap:var(--gap);align-items:start;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
.hz-stack{grid-template-columns:minmax(0,1fr)}
.hz-panel{padding:var(--gap);min-width:0;overflow-wrap:anywhere}
.hz-panel pre{white-space:pre-wrap}
.hz-route{display:flex;align-items:center;gap:20px;margin-block:24px;font-weight:740;font-size:clamp(23px,2.4vw,36px);color:var(--ink)!important}
.hz-route span{display:flex;align-items:center;gap:8px;flex:1}
.hz-route span:before,.hz-route span:after{content:'';height:1px;background:var(--wire);flex:1}
.hz-route i{transform:rotate(90deg);font-size:20px;color:var(--link)}
.hz-weather{border-top:4px solid var(--sun)}
.hz-crew{grid-template-columns:repeat(auto-fit,minmax(min(210px,100%),1fr))}
.hz-crew a{display:flex;align-items:center;gap:12px;font-weight:620}
.hz-crew small{display:block;color:var(--quiet)}
.hz-crew img{border-radius:50%}
.hz-filters{margin-bottom:var(--gap)}
.hz-filters summary{font-weight:650}
.hz-filters[open] summary{margin-bottom:16px}
.hz-filters form{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr));gap:12px;align-items:end}
.hz-filters form>*{min-width:0}
@media(min-width:992px){#hz-nav{visibility:visible}}
@media(max-width:991px){.hz-shell{margin:0}.hz-bar{min-height:64px;gap:8px}.hz-grid{grid-template-columns:minmax(0,1fr)}}
@media(max-width:760px){.hz-stats{grid-template-columns:1fr 1fr}.hz-stats div:nth-child(3){border:0}.hz-hero>div{max-width:none}.hz-hero{padding:24px 20px}.hz-panel{padding:16px}.hz-stats div{padding:0 14px}.hz-bar time{font-size:12px}.hz-hero .hz-bids{margin-left:10px}}
.hz-login{display:grid;grid-template-columns:1.2fr 1fr;max-width:1100px;margin:6vh auto;gap:var(--gap)}
.hz-login .hz-hero{margin:0;display:grid;align-content:end}
.hz-login .hz-panel{padding:clamp(20px,3vw,48px)}
.hz-login .hz-hero>div{max-width:none;text-shadow:0 2px 8px #0007}
.hz-login .hz-hero:after{content:"";position:absolute;inset:0;background:linear-gradient(transparent 35%,var(--night) 80%);z-index:-1}
@media(max-width:1050px){.hz-login{grid-template-columns:1fr;margin-top:12px;max-width:580px}.hz-login h1{margin-bottom:0}}
#hz-nav .hz-logo{min-width:0;max-width:100%;display:flex;align-items:center}
.hz-logo img{max-width:100%;max-height:48px;object-fit:contain;min-width:0}
.hz-logo img:not(:only-child){max-width:56px}
.hz-logo span{min-width:0}
.hz-small-logo{max-width:54px;max-height:32px}
#hz-tools>summary{display:none}
#hz-nav [hidden]{display:none!important}
@media(min-width:992px){
    .hz-top .hz-shell{margin-left:0;min-height:calc(100vh - 68px)}
    .hz-top #hz-nav{position:sticky;top:0;width:100%;height:auto;z-index:1020}
    .hz-top .hz-menu{flex-direction:row;align-items:center;margin:auto;max-width:1500px;gap:6px;min-height:68px;height:auto;padding:10px 24px;overflow:visible}
    .hz-top .hz-menu>div:first-child{max-width:22%;flex:none;margin-right:12px}
    .hz-top .hz-menu>nav{display:flex;align-items:center;min-width:0;gap:3px;overflow-x:auto}
    .hz-top .hz-menu>nav a{white-space:nowrap;flex:none}
    .hz-top .hz-menu>nav a[aria-current]{background:#ffffff24}
    .hz-top .hz-menu a,.hz-top .hz-menu summary{gap:7px;padding:10px}
    .hz-top .hz-menu .hz-logo{padding:0}
    .hz-top #hz-tools>summary{display:flex}
    .hz-top #hz-tools{margin:0 0 0 auto!important}
    .hz-top #hz-tools,.hz-top #hz-more{position:relative;flex:none}
    .hz-top .hz-drop{position:absolute;top:calc(100% + 6px);right:0;width:250px;max-height:70vh;overflow:auto;padding:8px;background:var(--night);border-radius:var(--curve);box-shadow:0 12px 30px #0003}
    .hz-top .hz-menu details[open]>summary{background:#ffffff14}
}
/* Seven's report uses fixed 8/4 columns even on a phone. */
@media (max-width: 991.98px) {
    [data-hz-page="frontend.pireps.show"] > .row > :is(.col-8,.col-4) {
        width: 100%;
        margin-bottom: 1rem;
    }
    [data-hz-page="frontend.pireps.show"] .table td {
        white-space: normal;
        overflow-wrap: anywhere;
    }
    [data-hz-page="frontend.pireps.show"] .list-group-item {
        flex-wrap: wrap;
        gap: .375rem;
        overflow-wrap: anywhere;
    }
}
@endverbatim
</style>
