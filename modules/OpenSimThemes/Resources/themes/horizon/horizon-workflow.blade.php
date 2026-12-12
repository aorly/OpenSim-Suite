<script>
document.addEventListener('DOMContentLoaded',()=>{
    const main=document.getElementById('hz-main');
    const headers=[...main.querySelectorAll('.card-header')].filter(el=>!el.closest('.modal,.offcanvas') && el.textContent.trim());
    if(headers.length>1){
        const nav=document.createElement('nav');
        nav.className='hz-context hz-jump';
        nav.setAttribute('aria-label','Page sections');
        headers.forEach((head,index)=>{
            const target=head.closest('.card')||head;
            if(!target.id)target.id='hz-section-'+index;
            const link=document.createElement('a');
            link.href='#'+target.id;
            link.textContent=head.textContent.trim().replace(/\s+/g,' ').split(' for ')[0];
            nav.append(link);
        });
        (main.querySelector('#sbapiform,#hz-report')||headers[0].closest('.row')||headers[0]).before(nav);
    }
    const plan=main.querySelector('#sbapiform');
    if(plan){
        const names={altn:'Alternate ICAO',fl:'Cruise flight level',callsign:'ATC callsign',contpct:'Contingency fuel',
            resvrule:'Reserve fuel',find_sidstar:'Find departure and arrival procedures',stepclimbs:'Step climbs',
            etops:'ETOPS planning',planformat:'Briefing format',units:'Weight units',navlog:'Navigation log',
            tlr:'Takeoff and landing report',notams:'Airport NOTAMs',firnot:'Airspace NOTAMs',maps:'Flight maps'};
        for(const [key,name] of Object.entries(names)){
            const field=plan.querySelector('[name="'+key+'"]:not([type=hidden])');
            if(field)field.setAttribute('aria-label',name);
        }
        const generate=plan.querySelector('input[type=button][value="Generate"]');
        if(generate)generate.value='Generate SimBrief briefing';
    }
    const select=main.querySelector('#download_fms_select');
    if(select && select.options.length>6){
        const filter=document.createElement('input');
        filter.type='search';
        filter.placeholder='Find an FMS format';
        filter.setAttribute('aria-label',filter.placeholder);
        filter.className='form-control mb-2';
        filter.oninput=()=>{
            for(const opt of select.options)opt.hidden=!opt.text.toLowerCase().includes(filter.value.toLowerCase().trim());
        };
        select.before(filter);
    }
    for(const input of main.querySelectorAll('#sbapiform input:not([type=hidden]),#sbapiform select,#download_fms_select')){
        if(input.labels?.length || input.hasAttribute('aria-label'))continue;
        const name=input.name||input.id;
        if(name)input.setAttribute('aria-label',name.replace(/_/g,' '));
    }
});
</script>
