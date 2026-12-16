@if(app('router')->has('opensimdispatch.index') && view()->exists('opensimdispatch::widget'))
<section class="hz-panel hz-home-dispatch" style="margin-bottom:var(--gap)">
    <h2>{{ $dispatchTitle??'Free route' }}</h2>
    @include('opensimdispatch::widget')
    <style>
    .hz-home-dispatch .jgd-widget{--gd-soft:var(--sky);--gd-bg:var(--paper);--gd-muted:var(--quiet);--gd-text:var(--ink);--gd-accent:var(--action);--gd-line:var(--wire);grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr))}
    .hz-home-dispatch .jgd-widget button{color:white}
    .hz-home-dispatch .jgd-hint{color:var(--quiet);margin-bottom:0}
    </style>
</section>
@endif
