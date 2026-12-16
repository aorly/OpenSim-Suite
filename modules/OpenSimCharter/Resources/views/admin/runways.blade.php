@extends('opensimcharter::admin.layout')
@section('charter_admin')
<section class="os-panel"><h2>Runway screening</h2>
<p><a href="{{ route('admin.airports.index') }}">← Airports</a>
@if(strlen($airport)===4 && \App\Models\Airport::whereKey($airport)->exists())
 · <a href="{{ route('admin.airports.edit',$airport) }}">Edit {{ $airport }} airport</a>
@endif
</p>
<details class="mb-3">
<summary>Import runway CSV</summary>
<p>Use metres and one row per direction. Existing entries are preserved. New rows stay disabled until you confirm their surface and status.</p>
<code>airport_id,designator,length_m,width_m,tora_m,lda_m,lat,lon</code>
<p>The last two columns are optional. Use the same airport coordinates in decimal degrees for every direction. Reimporting refreshes directory coordinates and preserves airline airport settings.</p>
<form class="os-gates" method="post" enctype="multipart/form-data" action="{{ route('opensimcharter.manage.runways.import') }}">
@csrf
<label>Runway file <input type="file" name="runways" accept=".csv,text/csv" required></label>
<label><input type="checkbox" name="directory" value="1" checked> Include airports outside the airline network in the directory</label>
<button class="btn btn-primary">Import runway data</button>
</form>
</details>
<p>Enter one runway direction per row using your airline’s own simulator data. Repeat the airport and designator to update a row. Leave optional distances empty to use full length. Zero disables that operation.</p>
<form id="os-runway" class="os-gates" method="post" action="{{ route('opensimcharter.manage.runways.save') }}">
@csrf
<label>Airport ICAO <input name="airport_id" maxlength="4" value="{{ old('airport_id',strlen($airport)===4?$airport:'') }}" required></label>
<label>Direction <input name="designator" placeholder="09L" required></label>
@foreach(['length_m'=>'Length','width_m'=>'Width','tora_m'=>'Takeoff run (optional)','lda_m'=>'Landing distance (optional)'] as $name=>$label)
<label>{{ $label }} (m) <input name="{{ $name }}" type="number" min="0" @required(in_array($name,['length_m','width_m']))></label>
@endforeach
<label>Surface <select name="surface" required><option value="">Confirm surface</option><option>PAVED</option><option>UNPAVED</option></select></label>
<label>Status <select name="closed"><option value="0">Open</option><option value="1">Closed</option></select></label>
<button class="btn btn-primary">Save runway</button>
</form>
<form class="os-gates" method="get" action="{{ route('opensimcharter.manage.runways') }}">
<label>Filter by airport <input name="airport" maxlength="4" value="{{ $airport }}" placeholder="ICAO"></label>
<label><input type="checkbox" name="review" value="1" @checked(request()->boolean('review'))> Pending review only</label>
<button class="btn btn-primary">Search</button>
<a href="{{ route('opensimcharter.manage.runways') }}">Show all</a>
<span>{{ number_format($rows->total()) }} directions</span>
</form>
@php($configured=\App\Models\Airport::whereIn('id',$rows->pluck('airport_id'))->pluck('id')->flip())
<div class="os-scroll"><table class="table"><thead><tr><th>Airport</th><th>Runway</th><th>Dimensions</th><th>TORA / LDA</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row->airport_id }}</td><td>{{ $row->designator }}</td><td>{{ $row->length_m }} × {{ $row->width_m }} m</td><td>{{ $row->tora_m===null?'—':$row->tora_m.' m' }} / {{ $row->lda_m===null?'—':$row->lda_m.' m' }}</td><td>@if($row->surface==='UNKNOWN')Pending review · Disabled @else{{ $row->surface }} · {{ $row->closed?'Closed':'Open' }}@endif</td>
<td>@if($configured->has($row->airport_id))<button type="button" class="btn btn-secondary" data-runway="{{ json_encode((array)$row) }}">Edit</button>@else<a href="{{ route('admin.airports.create',['icao'=>$row->airport_id]) }}">Add airport to edit</a>@endif</td></tr>
@empty
<tr><td colspan="6">No runway directions found.</td></tr>
@endforelse
</tbody></table></div>
{{ $rows->links() }}
</section>
<script>
document.querySelectorAll('[data-runway]').forEach(button=>button.onclick=()=>{
    const row=JSON.parse(button.dataset.runway);
    const form=document.getElementById('os-runway');
    for(const key of ['airport_id','designator','length_m','width_m','tora_m','lda_m','surface','closed']){
        form.elements.namedItem(key).value=row[key]??'';
    }
    form.scrollIntoView({block:'center'});
    form.elements.namedItem('surface').focus();
});
</script>
@endsection
