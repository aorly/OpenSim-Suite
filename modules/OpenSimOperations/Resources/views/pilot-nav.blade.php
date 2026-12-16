<nav aria-label="Pilot operations" class="d-flex flex-wrap gap-3 mb-3">
@foreach(['index'=>'Overview','points'=>'Pilot points','maintenance'=>'Hangar','maintenance-notices'=>'Updates','defects'=>'My aircraft reports'] as $page=>$label)
<a href="{{ route('opensimoperations.'.$page) }}" @if(request()->routeIs('opensimoperations.'.$page)) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
