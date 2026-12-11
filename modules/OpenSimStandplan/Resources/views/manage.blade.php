@extends('admin.app')
@section('content')
<h2>Gate assignments</h2>
<p>Enter an existing airport and gate number to change its availability for new bookings.</p>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<form method="post" action="{{ route('standplan.configure') }}">
@csrf
<label>Airport <input name="airport_id" maxlength="5" required></label>
<label>Gate <input name="gate_number" maxlength="50" required></label>
<label>Aircraft <select name="allowed_sizes">
@foreach(['all','turboprop','narrowbody','widebody'] as $size)<option>{{ $size }}</option>@endforeach
</select></label>
<label>Status <select name="is_active"><option value="1">Open</option><option value="0">Closed</option></select></label>
<button class="btn btn-primary">Save gate</button>
</form>
<table class="table"><thead><tr><th>Airport</th><th>Gate</th><th>Aircraft</th><th>Status</th></tr></thead><tbody>
@foreach($gates as $gate)
<tr><td>{{ $gate->airport_id }}</td><td>{{ $gate->gate_number }}</td><td>{{ $gate->allowed_sizes }}</td><td>{{ $gate->is_active ? 'Open' : 'Closed' }}</td></tr>
@endforeach
</tbody></table>
{{ $gates->links() }}
@endsection
