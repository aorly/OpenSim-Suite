@extends('admin.app')
@section('title', 'Aircraft Library')
@section('content')
@include('opensimhangar::style')
<main class="jfr jfr-library content">
  <header class="jfr-library-header">
    <a href="{{ route('opensimhangar.admin.index') }}" class="jfr-library-back"><i class="fa fa-arrow-left" aria-hidden="true"></i> Fleet registry</a>
    <div class="jfr-library-title"><div><h1>Aircraft library</h1><p>Edit the saved specifications used to prefill new subfleets. Changes here affect future forms, not aircraft already in the fleet.</p></div><div class="jfr-library-total"><strong>{{ $visibleSpecs }}</strong><span>available of {{ $totalSpecs }} saved</span></div></div>
  </header>
  @if(session('success'))<div class="jfr-feedback" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="jfr-errors" role="alert"><strong>Please review these fields:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <div class="jfr-library-layout">
    <section class="jfr-panel jfr-library-editor" aria-labelledby="jfr-library-editor-title">
      <div class="jfr-panel-head"><div><h2 id="jfr-library-editor-title">{{ $editSpec ? 'Edit '.$editSpec->icao : 'Add an aircraft type' }}</h2><p>{{ $editSpec ? 'Update the reusable values for this ICAO type.' : 'Create a saved specification for a type that is not in the library yet.' }}</p></div>@if($editSpec)<a class="jfr-library-new" href="{{ route('opensimhangar.admin.specs.index') }}">New type <i class="fa fa-plus" aria-hidden="true"></i></a>@endif</div>
      <form method="POST" action="{{ $editSpec ? route('opensimhangar.admin.specs.update', ['icao' => $editSpec->icao]) : route('opensimhangar.admin.specs.store') }}">@csrf
        <div class="jfr-field-grid">
          @if($editSpec)<div class="jfr-library-code"><span>ICAO type</span><strong>{{ $editSpec->icao }}</strong><small>Code stays fixed so existing references remain valid.</small></div>@else<label>ICAO type<span>Required</span><input name="icao" value="{{ old('icao') }}" maxlength="4" pattern="[A-Za-z0-9]{2,4}" placeholder="A20N" required></label>@endif
          <label>Aircraft name<span>Required</span><input name="name" value="{{ old('name', optional($editSpec)->name) }}" maxlength="50" required></label>
          <label>SimBrief type<input name="simbrief_type" value="{{ old('simbrief_type', optional($editSpec)->simbrief_type) }}" maxlength="20"></label>
          <label>Manufacturer<input name="manufacturer" value="{{ old('manufacturer', optional($editSpec)->manufacturer) }}" maxlength="80"></label>
          <label>Model / variant<input name="model" value="{{ old('model', optional($editSpec)->model) }}" maxlength="80"></label>
          <label>Cabin seats<input name="seats" value="{{ old('seats', optional($editSpec)->seats) }}" type="number" min="0" max="1000"></label>
          <label>Fuel type<select name="fuel_type"><option value="">Unknown</option><option value="1" @if((string) old('fuel_type', optional($editSpec)->fuel_type) === '1') selected @endif>Jet A</option><option value="0" @if((string) old('fuel_type', optional($editSpec)->fuel_type) === '0') selected @endif>100LL</option><option value="2" @if((string) old('fuel_type', optional($editSpec)->fuel_type) === '2') selected @endif>Mogas</option></select></label>
        </div>
        <details class="jfr-subfleet-advanced" @if($errors->any()) open @endif><summary>Operating figures <span>Leave unknown values blank</span></summary><div class="jfr-field-grid">
          <label>Cargo capacity<input name="cargo_capacity" value="{{ old('cargo_capacity', optional($editSpec)->cargo_capacity) }}" type="number" min="0" max="999999.99" step="0.01"></label>
          <label>Fuel capacity<input name="fuel_capacity" value="{{ old('fuel_capacity', optional($editSpec)->fuel_capacity) }}" type="number" min="0" max="999999.99" step="0.01"></label>
          <label>Gross weight<input name="gross_weight" value="{{ old('gross_weight', optional($editSpec)->gross_weight) }}" type="number" min="0" max="999999.99" step="0.01"></label>
          <label>Block hour cost<input name="cost_block_hour" value="{{ old('cost_block_hour', optional($editSpec)->cost_block_hour) }}" type="number" min="0" max="999999.99" step="0.01"></label>
          <label>Delay minute cost<input name="cost_delay_minute" value="{{ old('cost_delay_minute', optional($editSpec)->cost_delay_minute) }}" type="number" min="0" max="999999.99" step="0.01"></label>
        </div></details>
        <div class="jfr-form-actions"><button class="jfr-primary" type="submit">{{ $editSpec ? 'Save specification' : 'Add to library' }}</button></div>
      </form>
      @if($editSpec)<p class="jfr-library-source">Originally {{ $editSpec->source === 'simbrief' ? 'imported from SimBrief' : ($editSpec->source === 'fleet' ? 'saved from the fleet' : 'entered by an admin') }}. Last updated {{ $editSpec->updated_at }}.@if($editSpec->icao === 'A339') The 287 seats are an Airbus typical three-class reference; set your airline’s actual cabin capacity before creating an aircraft. @endif</p>@endif
    </section>
    <section class="jfr-panel jfr-library-list" aria-labelledby="jfr-library-list-title">
      <div class="jfr-panel-head"><div><h2 id="jfr-library-list-title">Saved types</h2><p>Select a row to revise its prefill values.</p></div><form method="GET" action="{{ route('opensimhangar.admin.specs.index') }}" class="jfr-library-search"><input name="q" value="{{ request('q') }}" placeholder="Search type or model" aria-label="Search aircraft library"><button type="submit">Search</button></form></div>
      <div class="jfr-table-wrap"><table><thead><tr><th>ICAO</th><th>Aircraft</th><th>Source</th><th>Prefill</th><th>Visibility</th><th></th></tr></thead><tbody>
      @forelse($specifications as $spec)<tr>
        <td><strong>{{ $spec->icao }}</strong></td><td>{{ $spec->name }}<small>{{ $spec->manufacturer ? $spec->manufacturer.' · ' : '' }}{{ $spec->model ?: 'Model not recorded' }}</small></td><td>{{ $spec->source === 'simbrief' ? 'SimBrief' : ($spec->source === 'fleet' ? 'Fleet' : 'Admin') }}</td><td>{{ $usedTypes->has($spec->icao) ? 'Type in use' : 'Available type' }}</td><td><span class="jfr-status {{ $spec->hidden_at === null ? 'is-active' : '' }}">{{ $spec->hidden_at === null ? 'Visible' : 'Hidden' }}</span></td>
        <td class="jfr-library-actions"><a href="{{ route('opensimhangar.admin.specs.index', ['edit' => $spec->icao, 'q' => request('q')]) }}">Edit</a><form method="POST" action="{{ route('opensimhangar.admin.specs.visibility', ['icao' => $spec->icao]) }}">@csrf<button type="submit">{{ $spec->hidden_at === null ? 'Hide' : 'Show' }}</button></form></td>
      </tr>@empty<tr><td colspan="6">No saved aircraft types match this search.</td></tr>@endforelse
      </tbody></table></div><div class="jfr-pages">{{ $specifications->links() }}</div>
    </section>
  </div>
</main>
@endsection
