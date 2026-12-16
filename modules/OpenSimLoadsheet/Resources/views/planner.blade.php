@if($bids->isNotEmpty())
<details class="oc-card" @if(session('load_result') || $errors->any()) open @endif><summary>Manual weight calculator</summary>
<p>Saved calculations are for comparison only. Simulation estimates use type reference weights. Check the aircraft configuration in your flight plan.</p>
<form method="post" action="{{ route('loadsheet.store') }}">
@csrf
<label>Booking
<select name="bid" class="form-control">
@foreach($bids as $bid)
@php($pair = $gates?->get($bid->flight_id))
<option value="{{ $bid->id }}" @selected(old('bid',$selected)==$bid->id)>{{ $bid->flight->flight_number }} · {{ $bid->flight->dpt_airport_id }} {{ $pair?->dpt_gate_text }} → {{ $bid->flight->arr_airport_id }} {{ $pair?->arr_gate_text }} · {{ $bid->aircraft?->registration ?? 'No aircraft' }}</option>
@endforeach
</select></label>
@if(\Illuminate\Support\Facades\Route::has('standplan.index'))<a href="{{ route('standplan.index') }}">Gate assignments</a>@endif
<div class="row">
@foreach(['pax_count'=>'Passengers','pax_weight_kg'=>'kg per passenger','bag_count'=>'Bags','bag_weight_kg'=>'kg per bag','cargo_kg'=>'Cargo (kg)','fuel_kg'=>'Fuel (kg)'] as $name=>$label)
<label class="col-md-4">{{ $label }}
<input class="form-control" type="number" min="{{ $name==='pax_weight_kg'?1:0 }}" required name="{{ $name }}" value="{{ old($name,['pax_count'=>$assigned?$sample['tpaxfig']:0,'bag_count'=>$assigned?$sample['tpaxfig']:0,'cargo_kg'=>$assigned?$sample['kg']:0,'pax_weight_kg'=>$sample['paxKg'],'bag_weight_kg'=>$sample['bagKg']][$name] ?? 0) }}"></label>
@endforeach
</div>
<button name="action" value="calculate" class="btn btn-primary">Calculate</button>
<button name="action" value="save" class="btn btn-secondary">Save manifest</button>
</form>
@if($result = session('load_result'))
@php($load = $result['manifest'])
<p>Payload {{ number_format($load->payload_kg) }} kg
@if($load->tow_kg !== null)
 · Estimated zero fuel {{ number_format($load->zfw_kg) }} kg · Estimated takeoff {{ number_format($load->tow_kg) }} kg
@endif
</p>
@foreach($result['warnings'] as $warning)<p role="alert">{{ $warning }}</p>@endforeach
@endif
</details>
@endif
@if($history->isNotEmpty())
<details class="oc-card"><summary>Recent manifests · {{ $history->count() }}</summary>
@forelse($history as $item)
<p>{{ $item->created_at }} · Flight {{ $item->flight_id }} · {{ $item->pax_count }} passengers · {{ $item->payload_kg }} kg payload · {{ $item->fuel_kg }} kg fuel</p>
@if($item->notes)
<details class="mb-3"><summary>Manifest notes and simulated cargo</summary>
@foreach(explode("\n",$item->notes) as $line)<div>{{ $line }}</div>@endforeach
</details>
@endif
@empty
<p>No saved manifests.</p>
@endforelse
</details>
@endif
