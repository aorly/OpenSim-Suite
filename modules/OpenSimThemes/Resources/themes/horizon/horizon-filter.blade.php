<label class="hz-filter">
    <i class="bi bi-search" aria-hidden="true"></i>
    <input type="search" aria-label="{{ $hint }}" placeholder="{{ $hint }}" aria-controls="hz-results">
</label>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const field=document.querySelector('.hz-filter input'), list=document.getElementById('hz-results');
    const entries=[...list.querySelectorAll('tbody tr,li.list-group-item,[data-pilot]')];
    if(!entries.length){field.parentElement.hidden=true;return}
    const status=document.createElement('p');
    status.setAttribute('role','status');
    status.className='hz-sub';
    list.after(status);
    field.addEventListener('input',()=>{
        const query=field.value.trim().toLowerCase();
        let found=0;
        for(const row of entries){
            row.hidden=!row.textContent.toLowerCase().includes(query);
            if(!row.hidden) found++;
        }
        list.querySelectorAll('[data-file-group]').forEach(section=>section.hidden=!section.querySelector('li:not([hidden])'));
        status.textContent=query?(found?found+' of '+entries.length+' shown':'No matches on this page'):'';
    });
});
</script>
