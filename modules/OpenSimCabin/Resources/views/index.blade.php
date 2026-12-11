@extends('app')
@section('title', 'Cabin experience')
@section('content')
<h1>Cabin experience</h1><p>Simulated feedback derived from recorded flights, not passenger surveys.</p>
<p>Your reviewed flights: {{ $userStats['reviewed_flights'] }} · Estimated average: {{ $userStats['avg_csat'] }}</p>
<a class="btn btn-secondary mb-3" href="{{ route('paxexperience.pilot') }}">Your cabin reports</a>
@forelse($reviews as $review)<section class="card mb-3"><div class="card-body"><h2 class="h4">{{ $review->dpt_airport_id }} → {{ $review->arr_airport_id }}</h2><p>{{ $review->comfort_rating }} · {{ $review->satisfaction_score }}/100 estimated</p>
@if((int)$review->user_id === (int)$user->id || $user->hasRole('admin'))<a href="{{ route('paxexperience.flight', $review->pirep_id) }}">Open cabin review</a>@endif
</div></section>@empty<p>No accepted flights have cabin reviews yet.</p>@endforelse {{ $reviews->links() }}
@endsection
