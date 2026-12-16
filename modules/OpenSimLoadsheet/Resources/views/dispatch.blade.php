<section class="{{ isset($scheduled) ? 'hz-panel mb-3' : 'jgd-panel' }}" hidden aria-live="polite"></section>
<script>
(()=>{
    const panel=document.currentScript.previousElementSibling,form=panel.closest('form');
    const endpoint=@json(route('loadsheet.preview'));
    let last='',version=0;
    async function update(){
        const fields=form.elements, id=fields.aircraft_id.value;
        const query=new URLSearchParams({aircraft_id:id});
        if(fields.flight_id) query.set('flight_id',fields.flight_id.value);
        else {
            query.set('request_key',fields.request_key.value);
            query.set('flight_type',fields.flight_type.value);
        }
        if(last===query.toString())return;
        last=query.toString();
        const seq=++version;
        panel.hidden=!id;
        if(!id)return;
        panel.textContent='Calculating payload…';
        try{
            const response=await fetch(endpoint+'?'+query,{headers:{Accept:'text/html','X-Requested-With':'XMLHttpRequest'}});
            if(!response.ok||response.redirected)throw Error();
            const html=await response.text();
            if(seq===version)panel.innerHTML=html;
        }catch{
            if(seq===version){panel.textContent='Load preview unavailable. Check the dispatch summary before generating.';last='';}
        }
    }
    form.addEventListener('change',update);
    const select=form.querySelector('select[name="aircraft_id"]');
    if(select)new MutationObserver(update).observe(select,{childList:true,subtree:true});
    update();
})();
</script>