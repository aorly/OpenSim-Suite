<script>
(()=>{'use strict';
function init(){document.querySelectorAll('[data-jgd-airports]').forEach(form=>{if(form.dataset.jgdBound)return;form.dataset.jgdBound='1';
 form.querySelectorAll('[data-jgd-airport]').forEach(input=>{
   const list=document.createElement('datalist');
   list.id=input.id+'-results';
   input.after(list);input.setAttribute('list',list.id);input.autocomplete='off';
   input.maxLength=80;input.placeholder='City, airport or ICAO';
   let timer, pending;
   input.addEventListener('input',()=>{
     clearTimeout(timer);pending?.abort();list.replaceChildren();
     const term=input.value.trim();
     if(term.length<2)return;
     timer=setTimeout(async()=>{
       pending=new AbortController();
       const u=new URL(form.dataset.jgdAirports,location.origin);u.searchParams.set('q',term);
       try{
         const r=await fetch(u,{headers:{Accept:'application/json'},signal:pending.signal});
         if(!r.ok)return;
         const data=await r.json();
         if(input.value.trim()===term)for(const a of data.results||[])list.append(new Option(a.text,a.id));
       }catch{}
     },260);
   });
   input.addEventListener('change',()=>input.value=input.value.trim().toUpperCase());
 });
 if(!form.dataset.jgdPreview)return;let seq=0,tailSeq=0,timer,aircraftTimer;const from=form.querySelector('[name="dpt_airport_id"]'),to=form.querySelector('[name="arr_airport_id"]'),tail=form.querySelector('[name="aircraft_id"]'),distance=form.querySelector('[data-jgd-distance]'),caption=form.querySelector('[data-jgd-route-caption]'),availability=form.querySelector('[data-jgd-availability]');
 async function aircraft(){const n=++tailSeq;if(!/^[a-z0-9]{4}$/i.test(from.value)){tail.disabled=true;availability.textContent='Choose a valid departure airport first.';return;}tail.disabled=true;availability.textContent='Checking aircraft availability…';try{const u=new URL(form.dataset.jgdChoices,location.origin);u.searchParams.set('from',from.value);const r=await fetch(u,{headers:{Accept:'application/json'},credentials:'same-origin'});const d=await r.json();if(n!==tailSeq)return;if(!r.ok)throw Error();const selected=tail.value;tail.replaceChildren(new Option('Choose an aircraft',''));d.aircraft.forEach(a=>{const o=new Option(`${a.registration} · ${a.icao} · ${a.station}${a.reason?' — '+a.reason:''}`,a.id);o.disabled=!a.available;if(String(a.id)===selected&&a.available)o.selected=true;tail.add(o);});availability.textContent=`${d.aircraft.filter(a=>a.available).length} aircraft available. Checked again when reserving.`;tail.disabled=false;}catch(e){if(n===tailSeq){availability.textContent='Availability could not be refreshed. Reload this page to try again.';tail.disabled=true;}}}
 async function preview(){const n=++seq;distance.textContent='Choose two different airports';caption.textContent='SimBrief calculates the flown route and flight time.';if(!/^[a-z0-9]{4}$/i.test(from.value)||!/^[a-z0-9]{4}$/i.test(to.value)||from.value.toUpperCase()===to.value.toUpperCase())return;distance.textContent='Checking route…';try{const u=new URL(form.dataset.jgdPreview,location.origin);u.searchParams.set('from',from.value);u.searchParams.set('to',to.value);const r=await fetch(u,{headers:{Accept:'application/json'},credentials:'same-origin'});const d=await r.json();if(n!==seq)return;if(!r.ok)throw Error(d.message||'Route could not be checked.');distance.textContent=`${Number(d.distance_nm).toLocaleString(undefined,{maximumFractionDigits:0})} nmi · great-circle`;caption.textContent=`${d.from} → ${d.to}`;}catch(e){if(n===seq){distance.textContent='Route preview unavailable';caption.textContent=e.message;}}}
 from.addEventListener('input',()=>{++seq;++tailSeq;tail.disabled=true;clearTimeout(timer);clearTimeout(aircraftTimer);aircraftTimer=setTimeout(aircraft,250);timer=setTimeout(preview,250);});to.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(preview,250);});preview();
 });}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();

</script>
