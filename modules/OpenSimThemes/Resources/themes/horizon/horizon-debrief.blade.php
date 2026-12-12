<section class="hz-panel mb-3">
    <h2>Flight debrief</h2>
    <dl class="hz-pilot-stats">
        @foreach($context['metrics'] as $metric=>$value)
            <div><dt>{{ $metric }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    @if(isset($context['metrics']['Cabin satisfaction']))
        <small class="hz-sub">Cabin satisfaction comes from the simulated cabin review.</small>
    @endif
</section>
