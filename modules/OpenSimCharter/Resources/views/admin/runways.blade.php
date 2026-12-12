@extends('opensimcharter::admin.layout')
@section('charter_admin')
<section class="os-panel"><h2>Runway screening</h2>
<p>Enter one runway direction per row using your airline’s own simulator data. Repeat the airport and designator to update a row. Leave optional distances empty to use full length. Zero disables that operation.</p>
<form class="os-gates" method="post" action="{{ route('opensimcharter.manage.runways.save') }}">
@csrf
<label>Airport ICAO <input name="airport_id" maxlength="4" required></label>
<label>Direction <input name="designator" placeholder="09L" required></label>
@foreach(['length_m'=>'Length','width_m'=>'Width','tora_m'=>'Takeoff run (optional)','lda_m'=>'Landing distance (optional)'] as $name=>$label)
<label>{{ $label }} (m) <input name="{{ $name }}" type="number" min="0" @required(in_array($name,['length_m','width_m']))></label>
@endforeach
<label>Surface <select name="surface"><option>PAVED</option><option>UNPAVED</option></select></label>
<label>Status <select name="closed"><option value="0">Open</option><option value="1">Closed</option></select></label>
<button class="btn btn-primary">Save runway</button>
</form>
<div class="os-scroll"><table class="table"><thead><tr><th>Airport</th><th>Runway</th><th>Dimensions</th><th>TORA / LDA</th><th>Status</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row->airport_id }}</td><td>{{ $row->designator }}</td><td>{{ $row->length_m }} × {{ $row->width_m }} m</td><td>{{ $row->tora_m ?? $row->length_m }} / {{ $row->lda_m ?? $row->length_m }} m</td><td>{{ $row->surface }} · {{ $row->closed?'Closed':'Open' }}</td></tr>
@empty
<tr><td colspan="5">Add runways for at least two airports to begin generating charters.</td></tr>
@endforelse
</tbody></table></div>
{{ $rows->links() }}
</section>
@endsection
