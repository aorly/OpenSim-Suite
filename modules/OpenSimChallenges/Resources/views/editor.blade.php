@verbatim
<script>
(()=>{
 const by=id=>document.getElementById('tc-'+id);
 const form=by('editor'), fields=form.elements, list=by('legs');
 const cards=()=>Array.from(list.children);
 const message=text=>by('message').textContent=text;
 const read=node=>Object.fromEntries(Array.from(node.querySelectorAll('[data-key]'),e=>[e.dataset.key,e.hasAttribute('data-airport')?e.value.toUpperCase():e.value]));
 const itinerary=()=>cards().map(read);
 const routed=()=>['tour','group_flight'].includes(fields.type.value);
 const limit=()=>fields.type.value==='group_flight'?1:100;
 function refresh(){
   const rows=itinerary();
   fields.legs.value=JSON.stringify(rows);
   by('route').hidden=!routed();
   by('target').hidden=routed();
   fields.target_value.disabled=routed();
   fields.target_value.required=!routed();
   fields.legs.disabled=!routed();
   by('add').disabled=rows.length>=limit();
   let minutes=0,nm=0;
   cards().forEach((el,i)=>{
     const row=rows[i], prev=rows[i-1]?.arr_airport_id;
     minutes+=Number(row.flight_time); nm+=Number(row.distance);
     el.querySelector('strong').textContent='Leg '+String(i+1).padStart(2,'0');
     el.querySelector('.tc-gap').textContent=prev && row.dpt_airport_id && prev!==row.dpt_airport_id?'Reposition '+prev+' → '+row.dpt_airport_id:'';
     el.querySelector('[data-act=up]').disabled=i===0;
     el.querySelector('[data-act=down]').disabled=i===rows.length-1;
     el.querySelector('[data-act=reverse]').disabled=rows.length>=limit();
     el.querySelectorAll('[data-key]').forEach(e=>e.disabled=!routed());
   });
   by('summary').textContent=rows.length+' leg'+(rows.length===1?'':'s')+(nm?' · '+nm+' NM':'')+(minutes?' · '+Math.floor(minutes/60)+'h '+minutes%60+'m':'')+
      (rows.some(r=>!r.distance||!r.flight_time)&&(nm||minutes)?' (entered values)':'');
 }
 function insert(row={},before=null){
   const el=by('template').content.firstElementChild.cloneNode(true);
   el.querySelectorAll('[data-key]').forEach(e=>e.value=row[e.dataset.key]??'');
   list.insertBefore(el,before);
   return el;
 }
 function apply(rows,replace=false){
   const blank=cards().length===1 && Object.values(read(list.firstChild)).every(v=>!v);
   if(rows.length+(replace||blank?0:cards().length)>limit()){
     message('This format allows up to '+limit()+' leg(s).');return;
   }
   if(replace&&!blank&&!confirm('Replace the current legs in this editor?'))return;
   if(replace||blank)list.replaceChildren();
   rows.forEach(row=>insert(row));
   refresh();message('Added '+rows.length+(rows.length===1?' leg.':' legs.')+' Review the order before saving.');
   by('review').hidden=true;
 }
 by('build').onclick=()=>{
   const codes=by('chain').value.trim().toUpperCase().split(/[\s,>→-]+/);
   if(codes.length<2||codes.some(c=>!/^[A-Z0-9]{3,4}$/.test(c)))return message('Enter at least two airport codes.');
   apply(codes.slice(1).map((arr_airport_id,i)=>({dpt_airport_id:codes[i],arr_airport_id})));
 };
 by('file').onchange=()=>{by('review').hidden=true;message('')};
 by('preview').onclick=async()=>{
   const file=by('file').files[0];
   if(!file)return message('Choose a CSV file first.');
   const body=new FormData();
   body.append('csv',file);body.append('_token',fields._token.value);
   by('preview').disabled=true;by('review').hidden=true;message('Checking airports…');
   try{
     const res=await fetch(by('preview').dataset.url,{method:'POST',body,headers:{Accept:'application/json'}});
     const data=await res.json();
     if(!res.ok)return message(data.message||'Cannot read this CSV.');
     if(file!==by('file').files[0])return;
     by('list').textContent=data.legs.length+' validated · '+data.legs.map(r=>r.dpt_airport_id+' → '+r.arr_airport_id).join('  /  ');
     by('append').onclick=()=>apply(data.legs);
     by('replace').onclick=()=>apply(data.legs,true);
     by('review').hidden=false;message('');
   }catch{message('CSV preview failed. Check your connection and session.');}
   finally{by('preview').disabled=false;}
 };
 by('add').onclick=()=>{
   const last=list.lastElementChild;
   const el=insert({dpt_airport_id:last?read(last).arr_airport_id:''});
   refresh();el.querySelector('input').focus();
 };
 list.onclick=e=>{
   const el=e.target.closest('article');
   if(!el)return;
   const row=read(el);
   switch(e.target.dataset.act){
     case 'up':list.insertBefore(el,el.previousElementSibling);break;
     case 'down':list.insertBefore(el.nextElementSibling,el);break;
     case 'remove':if(Object.values(row).some(Boolean)&&!confirm('Remove this leg?'))return;el.remove();break;
     case 'reverse':insert({dpt_airport_id:row.arr_airport_id,arr_airport_id:row.dpt_airport_id},el.nextSibling);break;
     default:return;
   }
   refresh();
 };
 let initial=[];
 try{initial=JSON.parse(fields.legs.value)}catch{}
 if(Array.isArray(initial)&&initial.length)initial.slice(0,100).forEach(row=>insert(row||{}));else insert();
 list.oninput=refresh;
 let previous=fields.type.value;
 fields.type.onchange=()=>{
   if(!routed()&&['group_flight','tour'].includes(previous)&&itinerary().some(row=>Object.values(row).some(Boolean))
       &&!confirm('Saving a flying target will remove the itinerary. Switch formats?'))fields.type.value=previous;
   previous=fields.type.value;
   refresh();
 };
 form.onsubmit=e=>{
   refresh();
   if(routed()&&(!list.children.length||list.children.length>limit())){
     e.preventDefault();message('Use 1 to '+limit()+' leg(s) for this format.');by('message').scrollIntoView();
   }
 };
 refresh();
})();
</script>
@endverbatim
