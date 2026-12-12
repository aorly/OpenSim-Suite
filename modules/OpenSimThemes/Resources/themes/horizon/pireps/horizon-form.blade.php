<div class="hz-line">
    <h1>{{ __($editing?'pireps.editflightreport':'pireps.newflightreport') }}</h1>
    <output id="hz-leg-summary" aria-live="polite"></output>
</div>
@include('flash::message')
<form id="hz-report" method="post" action="{{ $editing ? route('frontend.pireps.update',$pirep->id) : route('frontend.pireps.store') }}">
    @csrf
    @if($editing)
        @method('PATCH')
    @endif
    @include('pireps.fields')
</form>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const form=document.getElementById('hz-report');
    const station=id=>form.querySelector('#'+id)?.value || '—';
    const update=()=>{
        document.getElementById('hz-leg-summary').textContent=station('dpt_airport_id')+' → '+station('arr_airport_id');
    };
    form.addEventListener('change',update);
    update();
});
</script>
