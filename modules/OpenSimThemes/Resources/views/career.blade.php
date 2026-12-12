@extends('app')
@section('title','Pilot career')
@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <section class="card card-body border-0 h-100">
                <p class="text-body-secondary">{{ $pilot->ident }} · Current rank</p>
                <h1>{{ $current?->name ?: 'Awaiting rank assignment' }}</h1>
                <p class="fs-4">@minutestotime($minutes) credited</p>
                @if($manual)
                    <p>Rank progression requires an airline review at your current rank or credited hours.</p>
                @elseif($next)
                    <div class="d-flex justify-content-between gap-2 flex-wrap">
                        <strong>Next threshold · {{ $next->name }}</strong>
                        <span>{{ $next->hours }} h</span>
                    </div>
                    <progress class="w-100 my-2" aria-label="Hours towards next rank" max="{{ max(1,$next->hours*60) }}" value="{{ min($minutes,$next->hours*60) }}"></progress>
                    @if($next->hours*60 > $minutes)
                        @php($remaining=$next->hours*60-$minutes)
                        <p>@minutestotime($remaining) to the next threshold</p>
                    @else
                        <p>Hours reached. Your assigned rank is shown above.</p>
                    @endif
                @else
                    <p>No higher automatic rank is configured.</p>
                @endif
                <small class="text-body-secondary">Transferred time {{ $transfers?'counts towards promotion':'is excluded from promotion' }}.</small>
                <details class="mt-4"><summary>Rank requirements</summary>
                    @foreach($ranks as $rank)
                        <div class="d-flex justify-content-between border-bottom py-2 gap-3">
                            <span>{{ $rank->name }} {{ $rank->id===$pilot->rank_id?'· Current':'' }}</span>
                            <strong>{{ $rank->auto_promote ? $rank->hours.' h' : 'Manual' }}</strong>
                        </div>
                    @endforeach
                </details>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="card card-body border-0 h-100">
                <h2 class="h4">Your fleet access</h2>
                @forelse($subfleets as $group)
                    <a class="py-2" href="{{ route('frontend.flights.search',['subfleet_id'=>$group->id]) }}">{{ $group->name }} →</a>
                @empty
                    <p>No subfleet access recorded.</p>
                @endforelse
                @if(app('router')->has('typerating-exams.index'))
                    <a class="mt-3" href="{{ route('typerating-exams.index') }}">Type rating academy →</a>
                @endif
            </section>
        </div>
    </div>
    <section class="card card-body border-0 my-3">
        <h2>Achievements</h2>
        <div class="row g-3">
            @forelse($awards as $award)
                <article class="col-md-4">
                    @if($award->image_url)<img width="64" src="{{ $award->image_url }}" alt="">@endif
                    <h3 class="h5">{{ $award->name }}</h3>
                    <p>{{ $award->description }}</p>
                </article>
            @empty
                <p>No airline awards yet.</p>
            @endforelse
        </div>
        <div class="d-flex flex-wrap gap-3">
            @foreach(['opensimroster.index'=>'My assignments','opensimchallenges.index'=>'Events and challenges','pilotpassport.index'=>'Pilot passport'] as $name=>$label)
                @if(app('router')->has($name))<a href="{{ route($name) }}">{{ $label }} →</a>@endif
            @endforeach
        </div>
    </section>
@endsection
