<nav class="os-actions" aria-label="Fleet operations">
@foreach(['index'=>'Overview','points'=>'Pilot points','maintenance'=>'Work orders','maintenance.planning'=>'Planning','maintenance.bases'=>'Bases','maintenance.bases.readiness'=>'Readiness','defects'=>'Defects'] as $page=>$label)
<a href="{{ route('opensimoperations.admin.'.$page) }}" @if(request()->routeIs('opensimoperations.admin.'.$page)) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
