@if($hzNav['layout']==='top')
<script>
(()=>{
    const rail=document.getElementById('hz-nav'), bar=rail.querySelector('.hz-menu');
    const nav=bar.querySelector('nav'), links=Array.from(nav.children);
    const more=document.getElementById('hz-more'), drop=more.querySelector('.hz-drop');
    const tools=document.getElementById('hz-tools'), desktop=matchMedia('(min-width:992px)');
    const actions=document.getElementById('hz-actions'), header=actions.parentElement;
    const profile=actions.nextElementSibling;
    const groups=links.filter(link=>link.matches('.hz-group'));
    const menus=[...groups,more,tools];
    function arrange(){
        for(const group of groups)group.open=!desktop.matches && !!group.querySelector('[aria-current]');
        if(desktop.matches)bar.insertBefore(actions,tools);
        else header.insertBefore(actions,profile);
        document.body.classList.toggle('hz-unified',desktop.matches);
        nav.append(...links);
        more.hidden=true;
        more.open=false;
        tools.open=!desktop.matches;
        if(!desktop.matches){actions.querySelector('time').hidden=false;return;}
        const clock=actions.querySelector('time');
        clock.hidden=false;
        if(nav.scrollWidth>nav.clientWidth+1)clock.hidden=true;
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
    for(const group of groups)group.addEventListener('toggle',()=>{
        if(!group.open||!desktop.matches||group.parentElement!==nav)return;
        const panel=group.querySelector('.hz-submenu');
        panel.style.left='0';
        const edge=panel.getBoundingClientRect().right;
        if(edge>innerWidth-14)panel.style.left=(innerWidth-14-edge)+'px';
    });
    document.addEventListener('focusin',e=>{
        if(desktop.matches) for(const menu of menus) if(!menu.contains(e.target)) menu.open=false;
    });
    document.addEventListener('click',e=>{
        if(desktop.matches) for(const menu of menus) if(!menu.contains(e.target)) menu.open=false;
    });
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape' && desktop.matches) for(const menu of menus) if(menu.open){
            menu.open=false;
            menu.querySelector('summary').focus();
            break;
        }
    });
})();
</script>
@endif
