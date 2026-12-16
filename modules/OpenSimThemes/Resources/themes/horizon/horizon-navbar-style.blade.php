<style>
.hz .hz-actions,.hz .hz-launch,.hz .hz-user,.hz .hz-bar>.hz-icon,.hz #hz-mode{display:flex;align-items:center;justify-content:center;flex:none;gap:8px}
.hz .hz-actions{margin-left:auto}
.hz .hz-actions time{margin-right:8px}
.hz .hz-launch,.hz #hz-mode,.hz .hz-bar>.hz-icon,.hz .hz-user{min-width:44px;min-height:44px;border-radius:14px;transition:background .16s ease}
.hz .hz-launch{padding:0 12px;font-size:14px;font-weight:600;white-space:nowrap}
.hz .hz-launch i,.hz #hz-mode i{font-size:17px}
.hz .hz-launch kbd{background:var(--sky);color:var(--quiet);font:500 11px system-ui;border-radius:5px;padding:3px 6px}
.hz .hz-avatar{background:var(--sun);color:#142238;width:34px;height:34px;border-radius:50%;display:inline-grid;place-items:center;letter-spacing:-.03em;font:750 13px system-ui;flex:none}
.hz #hz-nav .hz-avatar{background:white;color:var(--night)}
html[data-bs-theme=dark] #hz-mode .bi-moon-stars,html:not([data-bs-theme=dark]) #hz-mode .bi-sun{display:none}
.hz #hz-nav .hz-menu a,.hz #hz-nav summary{min-height:44px;transition:background .16s ease}
.hz #hz-nav .hz-menu summary{cursor:pointer;list-style:none}
.hz #hz-nav summary::-webkit-details-marker{display:none}
.hz #hz-nav summary .bi-chevron-down{font-size:12px}
.hz #hz-nav details[open]>summary>.bi-chevron-down{transform:rotate(180deg)}
.hz #hz-nav #hz-tools .hz-profile-link{background:#ffffff10;margin-bottom:8px;padding:12px}
.hz .hz-profile-link small{display:block;color:#fffd;margin-top:3px;font-size:12px}
.hz #hz-nav .hz-menu a:hover,.hz #hz-nav summary:hover{background:#ffffff17;text-decoration:none!important}
.hz #hz-nav .hz-menu :focus-visible{outline:2px solid white;outline-offset:-2px}
.hz #hz-nav .hz-menu nav{gap:4px}
.hz #hz-nav .hz-menu a[aria-current]{background:#ffffff1a;color:white!important}
.hz #hz-nav .hz-menu nav a[aria-current] i{color:var(--sun)}
.hz #hz-tools-dialog a[hidden]{display:none!important}
.hz #hz-tools-dialog a{min-height:44px}
.hz #hz-tools-dialog .hz-icon{width:44px;height:44px}
.hz #hz-tools-dialog input{margin-top:12px}
.hz #hz-tools-dialog .hz-tool-grid a:hover{background:var(--wire)}
@media(min-width:992px){
    .hz-unified .hz-bar{position:absolute;width:1px;height:1px;min-height:0;overflow:hidden;clip-path:inset(50%);padding:0}
    .hz-unified .hz-bar>a{display:none!important}
    .hz-unified .hz-main{padding-top:var(--gap)}
    .hz-top #hz-nav{box-shadow:0 4px 20px #06183214}
    .hz-top #hz-nav .hz-menu{min-height:72px;max-width:1470px;padding:10px clamp(16px,3vw,48px);gap:8px}
    .hz-top #hz-nav .hz-menu>nav{flex:1;overflow:hidden}
    .hz-top #hz-nav .hz-menu>nav a{padding:0 12px;gap:8px;border-radius:12px}
    .hz-top #hz-nav .hz-menu>nav a[aria-current],.hz-top #hz-more:has([aria-current])>summary{box-shadow:inset 0 -3px var(--sun);background:#ffffff18}
    .hz-top #hz-nav .hz-menu>nav a i{font-size:16px}
    .hz-top #hz-nav .hz-actions{gap:4px;border-left:1px solid #ffffff26;padding-left:12px}
    .hz-top #hz-nav .hz-actions .hz-icon{background:transparent;color:white}
    .hz-top #hz-nav .hz-actions .hz-icon:hover,.hz-top #hz-nav .hz-actions .hz-launch{background:#ffffff14}
    .hz-top #hz-nav .hz-actions .hz-launch:hover{background:#ffffff26}
    .hz-top #hz-nav kbd{background:#0002;color:white}
    .hz-top #hz-clock{color:white;order:3;margin:0 4px 0 8px!important;font-size:12px}
    .hz-top #hz-nav .hz-signin{background:white;color:var(--night)!important;padding:10px 16px;white-space:nowrap;flex:none;order:3}
    .hz-sidebar #hz-nav .hz-signin,.hz-top #hz-nav .hz-login-link{display:none!important}
    .hz-top #hz-tools>summary{padding:5px 7px;gap:8px;border-radius:22px}
    .hz-top #hz-tools>summary span{display:none}
    .hz-top #hz-nav .hz-drop{width:270px;padding:10px;border:1px solid #ffffff1a;border-radius:16px;box-shadow:0 16px 36px #07183142;top:calc(100% + 12px)}
    .hz-top #hz-nav .hz-drop a{white-space:normal}
    .hz-top #hz-nav .hz-logo span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .hz-sidebar .hz-menu{padding:22px 14px;gap:22px}
    .hz-sidebar .hz-menu>nav{display:grid}
    .hz-sidebar .hz-menu #hz-tools{border-top:1px solid #ffffff20;padding-top:14px}
    .hz-sidebar .hz-bar>.hz-user{display:none}
}
@media(min-width:992px) and (max-width:1499px){
    .hz-top .hz-launch kbd,.hz-top #hz-clock{display:none}
    .hz-top #hz-nav .hz-menu>nav a{padding-inline:9px}
}
@media(min-width:992px) and (max-width:1199px){
    .hz-top .hz-launch span{display:none}
}
@media(max-width:991px){
    .hz #hz-nav{width:min(330px,90vw);z-index:1045}
    .hz #hz-nav .hz-menu{padding:14px 16px 24px;gap:18px}
    .hz #hz-nav .btn-close{width:44px;height:44px;padding:0;flex:none}
    .hz #hz-nav .hz-menu>nav{display:grid}
    .hz #hz-nav .hz-menu a{min-height:48px}
    .hz #hz-nav #hz-tools{border-top:1px solid #ffffff26;padding-top:14px}
    .hz .hz-bar{gap:6px;min-height:68px}
    .hz .hz-actions{gap:6px}
    .hz .hz-user span,.hz .hz-launch kbd{display:none!important}
}
@media(max-width:680px){
    .hz .hz-launch span,.hz .hz-actions time{display:none}
    .hz .hz-bar{padding-inline:10px}
    .hz .hz-bar strong{font-size:16px}
    .hz .hz-small-logo{max-width:44px;max-height:36px}
}
@media(max-width:420px){.hz .hz-bar .hz-small-logo{display:none}.hz .hz-bar,.hz .hz-actions{gap:4px}.hz .hz-bar>strong{margin-left:4px}}
@media(prefers-reduced-motion:reduce){.hz #hz-nav .hz-menu a,.hz #hz-nav summary,.hz .hz-icon{transition:none}}
.hz #hz-nav .hz-group>summary{display:flex;justify-content:space-between;align-items:center;gap:8px;list-style:none}
.hz #hz-nav .hz-group:has([aria-current])>summary{color:white!important;background:#ffffff1a;box-shadow:inset 3px 0 var(--sun)}
.hz #hz-nav .hz-submenu{padding-left:12px;margin-left:12px;border-left:1px solid #ffffff29}
.hz #hz-nav .hz-submenu a{white-space:normal}
@media(min-width:992px){
    .hz-top #hz-nav .hz-menu>nav{overflow:visible}
    .hz-top #hz-nav nav>.hz-group{position:relative;flex:none}
    .hz-top #hz-nav nav>.hz-group>summary{white-space:nowrap}
    .hz-top #hz-nav nav>.hz-group:has([aria-current])>summary{box-shadow:inset 0 -3px var(--sun)}
    .hz-top #hz-nav nav>.hz-group>.hz-submenu{position:absolute;top:calc(100% + 12px);left:0;width:270px;max-height:70vh;overflow:auto;background:var(--night);box-shadow:0 16px 36px #07183142;padding:10px;border:1px solid #ffffff1a;margin:0;border-radius:16px;z-index:2}
    .hz-top #hz-nav nav>.hz-group .hz-submenu a{white-space:normal;padding:10px}
}
</style>
