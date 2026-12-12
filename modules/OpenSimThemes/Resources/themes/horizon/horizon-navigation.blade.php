@if($hzNav['layout']==='top')
<script>
(()=>{
    const rail=document.getElementById('hz-nav'), bar=rail.querySelector('.hz-menu');
    const nav=bar.querySelector('nav'), links=Array.from(nav.children);
    const more=document.getElementById('hz-more'), drop=more.querySelector('.hz-drop');
    const tools=document.getElementById('hz-tools'), desktop=matchMedia('(min-width:992px)');
    function arrange(){
        nav.append(...links);
        more.hidden=true;
        more.open=false;
        tools.open=!desktop.matches;
        if(!desktop.matches) return;
        if(nav.scrollWidth>nav.clientWidth+1){
            more.hidden=false;
            while(nav.lastElementChild && nav.scrollWidth>nav.clientWidth+1) drop.prepend(nav.lastElementChild);
        }
    }
    arrange();
    document.fonts.ready.then(arrange);
    bar.querySelector('img')?.addEventListener('load',arrange);
    let lastWidth=window.innerWidth;
    window.addEventListener('resize',()=>{
        if(window.innerWidth!==lastWidth){lastWidth=window.innerWidth;arrange()}
    });
    document.addEventListener('click',e=>{
        if(desktop.matches) for(const menu of [more,tools]) if(!menu.contains(e.target)) menu.open=false;
    });
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape' && desktop.matches) for(const menu of [more,tools]) if(menu.open){
            menu.open=false;
            menu.querySelector('summary').focus();
        }
    });
})();
</script>
@endif
