@extends('app')
@section('title', 'Shared Cockpit')
@section('content')
<h1>Shared Cockpit</h1><p>Find a flying partner. {{ $stats['open_flights'] }} open listings.</p>
<form method="GET" class="form-inline mb-3"><label for="crew-search" class="mr-2">Search pairings</label><input id="crew-search" class="form-control mr-2" name="search" value="{{ $filters['search'] }}"><button class="btn btn-secondary">Search</button></form>
@forelse($listings as $listing)<section class="card mb-3"><div class="card-body"><h2 class="h4">{{ $listing->dpt_airport_id }} â†’ {{ $listing->arr_airport_id }}</h2>
<p>{{ $listing->flight_number }} Â· {{ $listing->aircraft_type }} Â· {{ $listing->simulator }} Â· {{ $listing->departure_time }} UTC</p><p>{{ $listing->connection_tool }} Â· {{ $listing->required_role }} Â· {{ $listing->status }}</p><p>{{ $listing->notes }}</p>
@if((int)$listing->user_id === (int)$user->id || (int)$listing->paired_user_id === (int)$user->id)<p>Contact: {{ $listing->discord_tag }}</p>@endif
@if((int)$listing->user_id !== (int)$user->id && $listing->status === 'open' && !$listing->requests->contains('user_id', $user->id))<form method="POST" action="{{ route('sharedcockpit.join', $listing->id) }}">@csrf<label for="contact-{{ $listing->id }}">Your contact for the host</label><input id="contact-{{ $listing->id }}" class="form-control mb-2" name="discord_tag" maxlength="100" required><button class="btn btn-primary">Request to join</button></form>@endif
</div></section>@empty<p>No pairings match this view.</p>@endforelse
{{ $listings->links() }}
<h2 class="h4">Your listings</h2>@foreach($userListings['hosted'] as $listing)<section class="card mb-3"><div class="card-body"><h3 class="h5">{{ $listing->flight_number }} Â· {{ $listing->status }}</h3>
@foreach($listing->requests as $application)<p>{{ $application->user?->name_private }} Â· {{ $application->status }} Â· {{ $application->discord_tag }}</p>@if($application->status === 'pending' && $listing->status === 'open')<form method="POST" action="{{ route('sharedcockpit.accept', [$listing->id, $application->id]) }}">@csrf<button class="btn btn-primary mb-2">Accept request</button></form>@endif @endforeach
@if(in_array($listing->status, ['open','paired']))<form method="POST" action="{{ route('sharedcockpit.cancel', $listing->id) }}">@csrf<button class="btn btn-outline-secondary">Cancel listing</button></form>@endif</div></section>@endforeach
<details class="card"><summary class="card-header">Create a pairing</summary><form class="card-body" method="POST" action="{{ route('sharedcockpit.store') }}">@csrf
@foreach(['flight_number'=>'Flight number','dpt_airport_id'=>'Departure ICAO','arr_airport_id'=>'Arrival ICAO','aircraft_type'=>'Aircraft type','departure_time'=>'Departure (UTC)','discord_tag'=>'Your contact'] as $field=>$label)<div class="form-group"><label for="crew-{{ $field }}">{{ $label }}</label><input class="form-control" id="crew-{{ $field }}" name="{{ $field }}" type="{{ $field === 'departure_time' ? 'datetime-local' : 'text' }}" maxlength="100" required></div>@endforeach
@foreach(['simulator'=>'simulators','connection_tool'=>'connection_tools','required_role'=>'roles'] as $field=>$key)<div class="form-group"><label for="crew-{{ $field }}">{{ str_replace('_',' ',ucfirst($field)) }}</label><select class="form-control" id="crew-{{ $field }}" name="{{ $field }}">@foreach(config('sharedcockpit.'.$key,[]) as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>@endforeach
<label for="crew-notes">Notes</label><textarea class="form-control mb-3" id="crew-notes" name="notes" maxlength="4000"></textarea><button class="btn btn-primary">Create pairing</button></form></details>
@endsection
