<div class="hz-home-ops" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:var(--gap);margin:var(--gap) 0">
@auth
    @if(app()->bound('horizon.desk'))
        @php($frontData=app('horizon.desk')->summary(auth()->user(),null,null,['pilot.assignments','crew.pairing']))
        @foreach(['pilot.assignments','crew.pairing'] as $frontSource)
            @include('dashboard.activities',['activity'=>$frontData,'onlySource'=>$frontSource,'showEmpty'=>true])
        @endforeach
    @endif
@else
    @foreach(['opensimroster.index'=>['Monthly assignments','Build a roster from your station and fleet access.'],'sharedcockpit.index'=>['Shared cockpit','Find a crew partner or offer a seat on a booked flight.']] as $name=>[$heading,$copy])
        @if(app('router')->has($name))
            <section class="hz-panel"><h2>{{ $heading }}</h2><p>{{ $copy }}</p><a href="{{ route($name) }}">Sign in to explore →</a></section>
        @endif
    @endforeach
@endauth
</div>
@auth
@include('free-route-card')
@endauth
