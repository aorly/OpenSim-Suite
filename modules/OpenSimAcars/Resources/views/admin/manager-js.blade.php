<script>
@verbatim
(() => {
  'use strict';
  const root = document.getElementById('acars-rules');
  if (!root) return;
  const data = JSON.parse(document.getElementById('acars-rule-data').textContent);
  const form = root.querySelector('#acars-rule-form');
  const field = name => form.elements.namedItem(name);
  const metrics = data.metrics;
  const group = root.querySelector('#acars-match');
  const clauses = root.querySelector('#acars-clauses');
  const json = field('condition_json');
  const error = root.querySelector('#acars-json-error');
  const note = root.querySelector('#acars-editor-note');
  const title = root.querySelector('#acars-editor-title');
  const libraryView = root.querySelector('[data-rule-view="library"]');
  const editorView = root.querySelector('#acars-rule-editor');
  const flowView = root.querySelector('#acars-flow-lab');
  function showWorkspace(view, focus=false) {
    const editing=view==='editor';
    const flowing=view==='flow';
    libraryView.hidden=editing||flowing;editorView.hidden=!editing;flowView.hidden=!flowing;
    root.querySelectorAll('.acars-workspace-nav button').forEach(button=>{
      const current=button.hasAttribute(flowing?'data-show-flow':editing?'data-show-editor':'data-show-library');
      if(current)button.setAttribute('aria-current','page');else button.removeAttribute('aria-current');
    });
    if(focus){const heading=flowing?root.querySelector('#acars-flow-title'):editing?title:root.querySelector('#acars-rules-title');heading.scrollIntoView({block:'start'});heading.focus({preventScroll:true});}
  }
  const operators = {lt:'Less than',lte:'At most',gt:'Greater than',gte:'At least',eq:'Equals',neq:'Not equal'};
  let serial = 0;
  let generatedKey = '';
  function syncScope(){const selected=form.querySelector('[name="scope_mode"]:checked')?.value==='selected';root.querySelector('#acars-scope-options').hidden=!selected;const scope={types:selected?[...form.querySelectorAll('[data-scope-type]:checked')].map(el=>el.value):[],aircraft_ids:selected?[...form.querySelectorAll('[data-scope-tail]:checked')].map(el=>Number(el.value)):[]};field('aircraft_scope_json').value=JSON.stringify(scope);preview();}
  function preview() {
    const phases=[...form.querySelectorAll('[name="phases[]"]:checked')].map(el=>el.value.replaceAll('_',' '));
    const parts=[...clauses.children].map(row=>{
      const metric=row.querySelector('[data-metric]').value;
      const op=row.querySelector('[data-op]').value;
      const value=row.querySelector('[data-value]').value;
      return (metrics[metric]?.label||metric)+' '+(operators[op]||op).toLowerCase()+' '+(metrics[metric]?.type==='boolean'?(value==='true'?'on':'off'):value);
    });
    const scope=JSON.parse(field('aircraft_scope_json').value);const aircraft=(scope.types.length||scope.aircraft_ids.length)?'selected aircraft':'all aircraft';
    root.querySelector('#acars-rule-preview').textContent=(field('name').value.trim()||'This rule')+' runs for '+aircraft+' during '+(phases.join(', ')||'the selected phases')+' when '+(parts.join(group.value==='all'?' AND ':' OR ')||'a condition matches')+' for at least '+(field('min_duration_sec').value||0)+' seconds.';
    const severity=field('severity').value;
    root.querySelector('#acars-rule-impact').textContent=(severity==='info'?'Record an observation':severity==='reject'?'Mark the report for rejection':'Apply a '+severity+' and '+(field('points').value||0)+' score points')+'. Repeat no sooner than '+(field('cooldown_sec').value||0)+' seconds. '+(root.querySelector('#acars-enabled').checked?'Enabled for new flights.':'Saved disabled until you enable it.');
    root.querySelector('#acars-save-rule').textContent=root.querySelector('#acars-enabled').checked?'Save and enable rule':'Save disabled rule';
  }
  function option(select, value, label) { const opt = document.createElement('option'); opt.value=value;opt.textContent=label;select.append(opt); }
  function control(row, label, element) {
    const wrap=document.createElement('label');element.id='acars-clause-'+(++serial);wrap.htmlFor=element.id;wrap.append(document.createTextNode(label),element);row.append(wrap);element.className='form-control';return element;
  }
  function sync() {
    const values=[...clauses.children].map(row => {
      const metric=row.querySelector('[data-metric]').value;
      const input=row.querySelector('[data-value]');
      return {metric,op:row.querySelector('[data-op]').value,value:metrics[metric].type==='boolean'?input.value==='true':Number(input.value)};
    });
    json.value=JSON.stringify({[group.value]:values},null,2);error.textContent='';preview();
  }
  function add(clause={metric:'ias_kt',op:'gt',value:260}) {
    if (clauses.children.length>=16) return;
    const row=document.createElement('div');row.className='acars-clause';
    const metric=control(row,'Signal',document.createElement('select'));metric.dataset.metric='';
    Object.entries(metrics).forEach(([key,m])=>option(metric,key,m.label+(m.supported?'':' · Needs verified client')));
    metric.value=clause.metric;
    const op=control(row,'Comparison',document.createElement('select'));op.dataset.op='';
    const valueWrap=document.createElement('label');valueWrap.textContent='Value';row.append(valueWrap);
    function setValue(value,selectedOp) {
      valueWrap.querySelector('input,select')?.remove();op.replaceChildren();
      const bool=metrics[metric.value].type==='boolean';
      Object.entries(operators).filter(([key])=>!bool||['eq','neq'].includes(key)).forEach(([key,label])=>option(op,key,label));
      op.value=bool&&!['eq','neq'].includes(selectedOp)?'eq':selectedOp;
      const input=document.createElement(bool?'select':'input');input.dataset.value='';input.id='acars-clause-'+(++serial);valueWrap.htmlFor=input.id;input.className='form-control';input.required=true;
      if(bool){option(input,'true','True / on');option(input,'false','False / off');input.value=String(value===true);}
      else {input.type='number';input.step='any';input.min='-1000000000';input.max='1000000000';input.value=Number.isFinite(value)?String(value):'0';}
      valueWrap.append(input);input.addEventListener('change',sync);input.addEventListener('input',sync);
    }
    setValue(clause.value,clause.op);
    const remove=document.createElement('button');remove.type='button';remove.className='btn btn-default';remove.textContent='Remove';remove.setAttribute('aria-label','Remove condition');remove.addEventListener('click',()=>{row.remove();sync();});row.append(remove);
    metric.addEventListener('change',()=>{setValue(0,'eq');sync();});op.addEventListener('change',sync);clauses.append(row);
  }
  function render(condition) {
    const keys=Object.keys(condition||{});const mode=keys[0];
    if(keys.length!==1||!['all','any'].includes(mode)||!Array.isArray(condition[mode])||condition[mode].length<1||condition[mode].length>16)throw Error('Use one all/any group with 1–16 conditions.');
    for(const c of condition[mode]) {
      if(!metrics[c.metric]||!operators[c.op]||Object.keys(c).length!==3)throw Error('Unknown signal or comparison.');
      if(metrics[c.metric].type==='boolean'?typeof c.value!=='boolean'||!['eq','neq'].includes(c.op):typeof c.value!=='number'||!Number.isFinite(c.value))throw Error('Use a number for numeric signals or true/false for switches.');
    }
    group.value=mode;clauses.replaceChildren();condition[mode].forEach(add);
  }
  function load(rule={}, isTemplate=false, focus=true) {
    showWorkspace('editor');
    form.reset();field('rule_id').value=isTemplate?'':rule.id||'';field('revision').value=isTemplate?'':rule.revision||'';
    field('rule_key').value=isTemplate?rule.id||'':rule.rule_key||'';field('rule_key').readOnly=!!rule.id&&!isTemplate;
    generatedKey='';
    ['name','category','severity','points','min_duration_sec','cooldown_sec','sort_order'].forEach(key=>{if(rule[key]!==undefined)field(key).value=rule[key];});
    const scope=rule.aircraft_scope||{types:[],aircraft_ids:[]};const scoped=!!((scope.types||[]).length||(scope.aircraft_ids||[]).length);
    form.querySelector(`[name="scope_mode"][value="${scoped?'selected':'all'}"]`).checked=true;
    form.querySelectorAll('[data-scope-type]').forEach(el=>{el.checked=(scope.types||[]).includes(el.value);});
    form.querySelectorAll('[data-scope-tail]').forEach(el=>{el.checked=(scope.aircraft_ids||[]).map(Number).includes(Number(el.value));});
    syncScope();
    root.querySelector('#acars-enabled').checked=!isTemplate&&!!Number(rule.enabled);
    form.querySelectorAll('[name="phases[]"]').forEach(el=>{el.checked=(rule.phases||['climb']).includes(el.value);});
    const condition=rule.condition||{all:[{metric:'ias_kt',op:'gt',value:260}]};
    try {render(condition);sync();}catch(e){clauses.replaceChildren();json.value=JSON.stringify(condition,null,2);error.textContent=e.message;}
    if(window.jQuery?.fn?.iCheck)window.jQuery(form).find('input[type=checkbox]').iCheck('update');
    title.textContent=rule.id&&!isTemplate?'Edit rule':'New rule';note.textContent=rule.note||'';
    preview();if(focus){title.scrollIntoView({block:'start'});title.focus({preventScroll:true});}
  }
  root.querySelectorAll('[data-edit-rule]').forEach(button=>button.addEventListener('click',()=>load(data.rules[button.dataset.editRule])));
  root.querySelectorAll('[data-new-rule]').forEach(button=>button.addEventListener('click',()=>load()));
  root.querySelectorAll('[data-show-library]').forEach(button=>button.addEventListener('click',()=>showWorkspace('library',true)));
  root.querySelector('[data-show-editor]').addEventListener('click',()=>showWorkspace('editor',true));
  root.querySelector('[data-show-flow]').addEventListener('click',()=>showWorkspace('flow',true));
  form.querySelectorAll('[name="scope_mode"],[data-scope-type],[data-scope-tail]').forEach(el=>el.addEventListener('change',syncScope));
  [['#acars-type-search','#acars-type-list'],['#acars-tail-search','#acars-tail-list']].forEach(([search,list])=>root.querySelector(search).addEventListener('input',event=>{const query=event.target.value.trim().toLowerCase();root.querySelectorAll(list+' [data-scope-label]').forEach(label=>{label.hidden=!label.textContent.toLowerCase().includes(query);});}));
  root.querySelector('[data-add-clause]').addEventListener('click',()=>{add();sync();});group.addEventListener('change',sync);
  root.querySelector('[data-apply-json]').addEventListener('click',()=>{try{render(JSON.parse(json.value));sync();}catch(e){error.textContent=e.message;}});
  const template=root.querySelector('#acars-template');
  template.addEventListener('change',()=>{root.querySelector('#acars-template-note').textContent=data.templates[template.value]?.note||'';});
  root.querySelector('[data-load-template]').addEventListener('click',()=>{if(data.templates[template.value])load(data.templates[template.value],true);});
  const quickTemplate=root.querySelector('#acars-quick-template');
  root.querySelector('[data-quick-template]').addEventListener('click',()=>{if(data.templates[quickTemplate.value])load(data.templates[quickTemplate.value],true);else load();});
  field('name').addEventListener('input',()=>{const key=field('rule_key');if(!field('rule_id').value&&(!key.value||key.value===generatedKey)){generatedKey=field('name').value.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g,'_').replace(/^_+|_+$/g,'').slice(0,64);key.value=generatedKey;}preview();});
  ['severity','points','min_duration_sec','cooldown_sec'].forEach(name=>field(name).addEventListener('input',preview));
  root.querySelector('#acars-enabled').addEventListener('change',preview);
  form.querySelectorAll('[name="phases[]"]').forEach(el=>el.addEventListener('change',preview));
  root.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('submit',event=>{if(!window.confirm(el.dataset.confirm))event.preventDefault();}));
  function filter(){const query=root.querySelector('#acars-rule-search').value.toLowerCase();const status=root.querySelector('#acars-rule-status').value;const category=root.querySelector('#acars-rule-category').value;let shown=0;root.querySelectorAll('[data-rule-row]').forEach(row=>{row.hidden=!(row.textContent.toLowerCase().includes(query)&&(!status||row.dataset.status===status)&&(!category||row.dataset.category===category));if(!row.hidden)shown++;});root.querySelectorAll('[data-rule-group]').forEach(group=>{group.hidden=![...group.querySelectorAll('[data-rule-row]')].some(row=>!row.hidden);});root.querySelector('#acars-search-empty').hidden=shown>0;}
  root.querySelector('#acars-rule-search').addEventListener('input',filter);root.querySelector('#acars-rule-status').addEventListener('change',filter);
  root.querySelector('#acars-rule-category').addEventListener('change',filter);
  form.addEventListener('submit',event=>{
    try{const parsed=JSON.parse(json.value);render(parsed);if(!form.querySelector('[name="phases[]"]:checked'))throw Error('Select at least one flight phase.');
      const scope=JSON.parse(field('aircraft_scope_json').value);if(form.querySelector('[name="scope_mode"]:checked')?.value==='selected'&&!scope.types.length&&!scope.aircraft_ids.length)throw Error('Select at least one aircraft type or registration.');
      if(root.querySelector('#acars-enabled').checked&&Object.values(parsed)[0].some(c=>!metrics[c.metric].supported))throw Error('Save this rule disabled until its client release is verified.');
      if(field('severity').value==='info'&&Number(field('points').value)!==0)throw Error('Informational rules need zero points.');
    }catch(e){event.preventDefault();error.textContent=e.message;note.textContent=e.message;title.focus();}
  });
  filter();
  load({},false,false);
  showWorkspace('library');
  if(data.old){const old=data.old;try{old.condition=JSON.parse(old.condition_json);}catch{}try{old.aircraft_scope=JSON.parse(old.aircraft_scope_json);}catch{}old.id=old.rule_id;load(old,false,false);json.value=old.condition_json||json.value;}
})();

@endverbatim
</script>
