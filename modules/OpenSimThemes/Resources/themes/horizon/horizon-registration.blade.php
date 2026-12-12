<script>
(()=>{
    const country=document.getElementById('country'), zone=document.getElementById('timezone');
    if(country){
        country.required=true;
        if(!country.querySelector('option[value=""]'))country.prepend(new Option('Choose your country',''));
        country.value=@json((string)old('country',''));
    }
    if(!zone)return;
    const local=Intl.DateTimeFormat().resolvedOptions().timeZone;
    const match=Array.from(zone.options).find(option=>option.value===local);
    if(!match)return;
    const button=document.createElement('button');
    button.type='button';
    button.className='btn btn-link px-0';
    button.textContent='Use detected time zone · '+local;
    button.onclick=()=>{
        if(zone.tomselect)zone.tomselect.setValue(local);
        else zone.value=local;
    };
    zone.after(button);
})();
</script>
