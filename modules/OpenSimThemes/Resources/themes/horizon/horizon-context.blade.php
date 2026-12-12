@php
    $context = app(\Modules\OpenSimThemes\Services\PilotContext::class)->navigation(
        (string)request()->route()?->getName(), auth()->user(), [
            'flight'=>$flight??null, 'simbrief'=>$simbrief??null, 'pirep'=>$pirep??null,
            'airport'=>$airport??null, 'user'=>$user??null,
        ]);
@endphp
@if($context['actions'] || $context['description'])
    <nav class="hz-context" aria-label="Related pilot tools">
        @if($context['description'])
            <span class="hz-sub">{{ $context['description'] }}</span>
        @endif
        @foreach($context['actions'] as [$href,$caption,$symbol])
            <a href="{{ $href }}"><i aria-hidden="true" class="bi bi-{{ $symbol }}"></i> {{ $caption }}</a>
        @endforeach
    </nav>
@endif

@if(!empty($context['metrics']))
    @include('horizon-debrief')
@endif
