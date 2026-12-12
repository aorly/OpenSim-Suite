@extends('admin.app')
@section('title', 'Fleet Registry')
@section('content')
@include('opensimhangar::style')
@php($selectedSubfleet = $subfleets->firstWhere('id', old('subfleet_id', request('subfleet'))) ?: $subfleets->first())
@php($firstTemplate = $templates->get(optional($selectedSubfleet)->id))
<main class="jfr content">
  <header class="jfr-hero"><div><span class="jfr-overline">Fleet management</span><h1>Fleet registry<span>.</span></h1><p>Add airframes with the next available registration. Keep aircraft profiles and reusable subfleet defaults alongside the core fleet.</p><div class="jfr-hero-links"><a href="{{ route('opensimhangar.admin.specs.index') }}">Aircraft library <i class="fa fa-arrow-right" aria-hidden="true"></i></a><a href="{{ route('admin.aircraft.index') }}">Core aircraft list <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div></div><div class="jfr-hero-tail"><small>Next suggested tail</small><strong>{{ $nextTail }}</strong><span>Reserved when you save</span></div></header>
  @if(session('success'))<div class="jfr-feedback" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="jfr-errors" role="alert"><strong>Please review these fields:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <div class="jfr-metrics"><div><span>Aircraft</span><strong>{{ number_format($total) }}</strong></div><div><span>Subfleets with defaults</span><strong>{{ $templates->count() }} <small>/ {{ $subfleets->count() }}</small></strong></div><div><span>Saved aircraft profiles</span><strong>{{ $profileCount }}</strong></div></div>
  <section class="jfr-photo-studio" aria-labelledby="jfr-photo-title">
    <div class="jfr-photo-copy">
      <h2 id="jfr-photo-title">Fleet photography</h2>
      <p>A subfleet image covers its aircraft. Choose a specific tail to give it a different image. JPG, PNG, or WebP · maximum 5 MB.</p>
      <div class="jfr-photo-tabs" role="tablist" aria-label="Photo target"><button type="button" role="tab" aria-selected="true" aria-controls="jfr-type-panel" id="jfr-type-tab" data-jfr-photo-tab="type">By subfleet</button><button type="button" role="tab" aria-selected="false" aria-controls="jfr-tail-panel" id="jfr-tail-tab" data-jfr-photo-tab="tail">By tail</button></div>
      <div id="jfr-type-panel" role="tabpanel" aria-labelledby="jfr-type-tab">
        <form method="POST" action="{{ route('opensimhangar.admin.photos.upload') }}" enctype="multipart/form-data" class="jfr-photo-form">@csrf<input type="hidden" name="target_type" value="subfleet"><label>Subfleet<select name="target_id" id="jfr-photo-subfleet" required>@foreach($subfleets as $subfleet)<option value="{{ $subfleet->id }}" data-photo="{{ optional($subfleetPhotos->get($subfleet->id))->path ? asset($subfleetPhotos->get($subfleet->id)->path) : '' }}" data-legacy="{{ is_file(public_path('image/subfleet/'.strtolower($subfleet->type).'.jpg')) ? asset('image/subfleet/'.strtolower($subfleet->type).'.jpg') : '' }}" @if(optional($selectedSubfleet)->id == $subfleet->id) selected @endif>{{ $subfleet->type }} · {{ $subfleet->name }}</option>@endforeach</select></label><label>Replacement image<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required data-jfr-photo-input></label><button type="submit" class="jfr-primary">Save subfleet photo</button></form>
        <form method="POST" action="{{ route('opensimhangar.admin.photos.remove') }}" class="jfr-photo-remove" id="jfr-photo-remove-subfleet" @if(!optional($subfleetPhotos->get(optional($selectedSubfleet)->id))->path) hidden @endif>@csrf @method('DELETE')<input type="hidden" name="target_type" value="subfleet"><input type="hidden" name="target_id" value="{{ optional($selectedSubfleet)->id }}"><button type="submit" onclick="return confirm('Remove this subfleet photo?')">Remove current photo</button></form>
      </div>
      <div id="jfr-tail-panel" role="tabpanel" aria-labelledby="jfr-tail-tab" hidden>
        <form method="POST" action="{{ route('opensimhangar.admin.photos.upload') }}" enctype="multipart/form-data" class="jfr-photo-form">@csrf<input type="hidden" name="target_type" value="aircraft"><label>Aircraft tail<select name="target_id" id="jfr-photo-tail" required>@foreach($photoTails as $plane)<option value="{{ $plane->id }}" data-photo="{{ optional($allTailPhotos->get($plane->id))->path ? asset($allTailPhotos->get($plane->id)->path) : '' }}" data-fallback="{{ optional($subfleetPhotos->get($plane->subfleet_id))->path ? asset($subfleetPhotos->get($plane->subfleet_id)->path) : '' }}" data-legacy="" @if(optional($edit)->id == $plane->id) selected @endif>{{ $plane->registration }}</option>@endforeach</select></label><label>Replacement image<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required data-jfr-photo-input></label><button type="submit" class="jfr-primary">Save tail photo</button></form>
        <form method="POST" action="{{ route('opensimhangar.admin.photos.remove') }}" class="jfr-photo-remove" id="jfr-photo-remove-tail">@csrf @method('DELETE')<input type="hidden" name="target_type" value="aircraft"><input type="hidden" name="target_id" value="{{ optional($edit)->id ?: optional($photoTails->first())->id }}"><button type="submit" onclick="return confirm('Remove this tail photo and use its subfleet image?')">Use subfleet image instead</button></form>
      </div>
    </div>
    <div class="jfr-photo-stage" id="jfr-photo-stage">@if(optional($subfleetPhotos->get(optional($selectedSubfleet)->id))->path)<img src="{{ asset($subfleetPhotos->get($selectedSubfleet->id)->path) }}" alt="{{ $selectedSubfleet->name }}" loading="lazy">@else<span>No type photo yet</span>@endif</div>
  </section>
  <details class="jfr-panel jfr-subfleet-builder" id="new-subfleet" @if(old('_form') === 'subfleet' || $subfleets->isEmpty()) open @endif>
    <summary><span><strong>Create a subfleet</strong><small>Set the aircraft type once, then reuse its profile for each new tail.</small></span><span class="jfr-subfleet-toggle">{{ $subfleets->count() }} in fleet <i class="fa fa-chevron-down" aria-hidden="true"></i></span></summary>
    <form method="POST" action="{{ route('opensimhangar.admin.subfleets.create') }}" class="jfr-subfleet-form">@csrf<input type="hidden" name="_form" value="subfleet">
      <label>Owning airline<select name="airline_id" required>
      @foreach($airlines as $airline)<option value="{{ $airline->id }}" @selected(old('airline_id')==$airline->id)>{{ $airline->name }}</option>@endforeach
      </select></label>
      <div class="jfr-subfleet-intro"><h2>Define the type, then the default aircraft.</h2><p>Choose a saved specification to fill known fields, or enter a new type. Review the values before saving; each aircraft can still have its own profile.</p></div>
      <div class="jfr-spec-picker"><label for="jfr-reference-spec">Prefill from aircraft library</label><select id="jfr-reference-spec" name="reference_icao"><option value="">Choose a saved aircraft type</option>@foreach($referenceSpecs as $spec)<option value="{{ $spec->icao }}" data-type="{{ $spec->icao }}" data-name="{{ $spec->name }}" data-simbrief="{{ $spec->simbrief_type }}" data-fuel="{{ $spec->fuel_type }}" data-manufacturer="{{ $spec->manufacturer }}" data-model="{{ $spec->model }}" data-seats="{{ $spec->seats }}" data-cargo="{{ $spec->cargo_capacity }}" data-fuel-capacity="{{ $spec->fuel_capacity }}" data-gross-weight="{{ $spec->gross_weight }}" data-block-cost="{{ $spec->cost_block_hour }}" data-delay-cost="{{ $spec->cost_delay_minute }}" @if(old('reference_icao') === $spec->icao) selected @endif>{{ $spec->icao }} · {{ $spec->name }}</option>@endforeach</select><small>{{ $referenceSpecs->count() }} available types · <a href="{{ route('opensimhangar.admin.specs.index') }}">Edit aircraft library</a></small></div>
      <div class="jfr-form-group"><h3>Type identity</h3><div class="jfr-field-grid jfr-type-grid">
        <label>ICAO aircraft type<span>Required · unique</span><input name="subfleet_type" data-spec-field="type" value="{{ old('subfleet_type') }}" maxlength="4" placeholder="A20N" pattern="[A-Za-z0-9]{2,4}" required></label>
        <label>Subfleet name<span>Required</span><input name="subfleet_name" data-spec-field="name" value="{{ old('subfleet_name') }}" maxlength="50" placeholder="Airbus A320neo" required></label>
        <label>SimBrief type<input name="subfleet_simbrief_type" data-spec-field="simbrief" value="{{ old('subfleet_simbrief_type') }}" maxlength="20" placeholder="Uses ICAO type when blank"></label>
      </div></div>
      <div class="jfr-form-group"><h3>Aircraft specification</h3><div class="jfr-field-grid jfr-spec-grid">
        <label>Fuel type<select name="subfleet_fuel_type" data-spec-field="fuel"><option value="">Choose fuel type</option><option value="1" @if(old('subfleet_fuel_type') === '1') selected @endif>Jet A</option><option value="0" @if(old('subfleet_fuel_type') === '0') selected @endif>100LL</option><option value="2" @if(old('subfleet_fuel_type') === '2') selected @endif>Mogas</option></select></label>
        <label>Manufacturer<input name="default_manufacturer" data-spec-field="manufacturer" value="{{ old('default_manufacturer') }}" maxlength="80" placeholder="Only if known"></label>
        <label>Model / variant<input name="default_model" data-spec-field="model" value="{{ old('default_model') }}" maxlength="80" placeholder="Only if known"></label>
        <label>Cabin seats<input name="default_seats" data-spec-field="seats" value="{{ old('default_seats') }}" type="number" min="0" max="1000"></label>
      </div><p id="jfr-spec-note" class="jfr-spec-note" aria-live="polite">Select a library type to fill saved values. Confirm cabin seating for your airline configuration.</p></div>
      <div class="jfr-form-group"><h3>Fleet defaults</h3><div class="jfr-field-grid jfr-base-grid">
        <label>Home base ICAO<input name="subfleet_hub_id" value="{{ old('subfleet_hub_id') }}" maxlength="5" placeholder="LPPT"></label>
        <label>Default station ICAO<input name="default_station" value="{{ old('default_station') }}" maxlength="5" placeholder="Uses home base when blank"></label>
        <label>Default aircraft name<input name="default_aircraft_name" value="{{ old('default_aircraft_name') }}" maxlength="50" placeholder="Uses subfleet name when blank"></label>
      </div></div>
      <details class="jfr-subfleet-advanced" id="jfr-operating-figures"><summary>Operating figures <span>Review before saving</span></summary><div class="jfr-field-grid">
        <label>Payload / cargo ceiling (kg)<input name="subfleet_cargo_capacity" data-spec-field="cargo" value="{{ old('subfleet_cargo_capacity') }}" type="number" min="0" step="0.01"></label>
        <label>Fuel capacity (kg)<input name="subfleet_fuel_capacity" data-spec-field="fuelCapacity" value="{{ old('subfleet_fuel_capacity') }}" type="number" min="0" step="0.01"></label>
        <label>Maximum takeoff weight (kg)<input name="subfleet_gross_weight" data-spec-field="grossWeight" value="{{ old('subfleet_gross_weight') }}" type="number" min="0" step="0.01"></label>
        <label>Block hour cost<input name="subfleet_cost_block_hour" data-spec-field="blockCost" value="{{ old('subfleet_cost_block_hour') }}" type="number" min="0" step="0.01"></label>
        <label>Delay minute cost<input name="subfleet_cost_delay_minute" data-spec-field="delayCost" value="{{ old('subfleet_cost_delay_minute') }}" type="number" min="0" step="0.01"></label>
      </div><p class="jfr-spec-note">Published aircraft figures are reference maxima; payload includes passengers and cargo. Suggested costs come from similar subfleets when available and affect PIREP finances. Confirm your operational values.</p></details>
      <div class="jfr-form-actions"><button type="submit" class="jfr-primary">Create subfleet <i class="fa fa-arrow-right" aria-hidden="true"></i></button><span>The new subfleet will be selected below.</span></div>
    </form>
  </details>
  <div class="jfr-layout">
    <section class="jfr-panel jfr-create" aria-labelledby="jfr-create-title">
      <div class="jfr-panel-head"><div><span class="jfr-overline">01 / Aircraft intake</span><h2 id="jfr-create-title">Add to the fleet</h2><p>Choose a subfleet to fill the form from its saved defaults. Leave the registration on automatic to use the next unused CS tail.</p></div></div>
      @if($subfleets->isEmpty())<p class="jfr-empty">Create your first subfleet above, then add an aircraft here.</p>@else
      <form method="POST" action="{{ route('opensimhangar.admin.create') }}" id="jfr-create-form">@csrf
        <div class="jfr-field-grid">
          <label class="jfr-wide">Subfleet<span>Required</span><select name="subfleet_id" id="jfr-subfleet" required>
            @foreach($subfleets as $subfleet)
              @php($template = $templates->get($subfleet->id))
              <option value="{{ $subfleet->id }}" @if(optional($selectedSubfleet)->id == $subfleet->id) selected @endif
                data-name="{{ optional($template)->aircraft_name ?: $subfleet->name }}"
                data-icao="{{ optional($template)->icao ?: substr($subfleet->type, 0, 4) }}"
                data-home="{{ optional($template)->home_airport_id }}"
                data-station="{{ optional($template)->station_airport_id }}"
                data-manufacturer="{{ optional($template)->manufacturer }}"
                data-model="{{ optional($template)->model }}"
                data-seats="{{ optional($template)->seats }}">{{ $subfleet->name }} · {{ $subfleet->type }}</option>
            @endforeach
          </select></label>
          <div class="jfr-wide jfr-registration"><div><strong>Registration</strong><small>Automatic sequencing checks existing and retired tails.</small></div><div class="jfr-registration-choice"><label><input type="radio" name="registration_mode" value="auto" @if(old('registration_mode','auto') === 'auto') checked @endif> Next automatic tail</label><label><input type="radio" name="registration_mode" value="manual" @if(old('registration_mode') === 'manual') checked @endif> Enter a tail</label></div><input id="jfr-registration" name="registration" value="{{ old('registration', $nextTail) }}" maxlength="10" pattern="[A-Za-z0-9][A-Za-z0-9\-]{1,9}" aria-label="Aircraft registration" @if(old('registration_mode','auto') === 'auto') readonly @endif><small>Manual tails accept letters, digits and hyphens.</small></div>
          <label>Aircraft name<span>Required</span><input name="name" data-prefill="name" value="{{ old('name', optional($firstTemplate)->aircraft_name ?: optional($selectedSubfleet)->name) }}" maxlength="50" required></label>
          <label>ICAO type<span>Required</span><input name="icao" data-prefill="icao" value="{{ old('icao', optional($firstTemplate)->icao ?: optional($selectedSubfleet)->type) }}" maxlength="4" required></label>
          <label>Home base ICAO<input name="hub_id" data-prefill="home" value="{{ old('hub_id', optional($firstTemplate)->home_airport_id) }}" maxlength="5" placeholder="LPPT"></label>
          <label>Current station ICAO<input name="airport_id" data-prefill="station" value="{{ old('airport_id', optional($firstTemplate)->station_airport_id) }}" maxlength="5" placeholder="LPPT"></label>
          <label>Manufacturer<input name="manufacturer" data-prefill="manufacturer" value="{{ old('manufacturer', optional($firstTemplate)->manufacturer) }}" maxlength="80" placeholder="Only if known"></label>
          <label>Model / variant<input name="model" data-prefill="model" value="{{ old('model', optional($firstTemplate)->model) }}" maxlength="80" placeholder="Only if known"></label>
          <label>Cabin seats<input name="seats" data-prefill="seats" value="{{ old('seats', optional($firstTemplate)->seats) }}" type="number" min="0" max="1000"></label>
          <label>Service entry<select name="status"><option value="S" @if(old('status','S') === 'S') selected @endif>Stored — prepare before dispatch</option><option value="A" @if(old('status') === 'A') selected @endif>Active — available when parked</option></select></label>
          <label>Serial number<input name="serial_number" value="{{ old('serial_number') }}" maxlength="80"></label>
          <label>Year built<input name="year_built" type="number" min="1903" max="{{ now()->year + 1 }}" value="{{ old('year_built') }}"></label>
          <label>SimBrief type<input name="simbrief_type" value="{{ old('simbrief_type') }}" maxlength="25" placeholder="Optional"></label>
          <label class="jfr-wide">Fleet notes<textarea name="notes" rows="3" maxlength="2000" placeholder="Optional information specific to this aircraft">{{ old('notes') }}</textarea></label>
        </div>
        <div class="jfr-form-actions"><button type="submit" class="jfr-primary">Add aircraft <i class="fa fa-arrow-right" aria-hidden="true"></i></button><button type="submit" formaction="{{ route('opensimhangar.admin.template') }}" class="jfr-secondary">Save as subfleet defaults</button></div>
      </form>@endif
    </section>
    <aside class="jfr-side">
      <section class="jfr-side-panel"><span class="jfr-overline">How registration works</span><h2>The next tail, reliably.</h2><ol><li>Find the highest existing tail with the configured prefix, including retired aircraft.</li><li>Show the next letter combination in this form.</li><li>Lock the sequence when saving and skip any tail already in use.</li></ol><p>Custom tails are checked against every core aircraft record. A registration is never recycled.</p></section>
      @if($edit)
      <section class="jfr-side-panel jfr-edit" id="aircraft-profile"><span class="jfr-overline">02 / Aircraft profile</span><h2>{{ $edit->registration }}</h2><p>Edit identity and reference data here. Station, status, bookings, and maintenance stay in their operational tools.</p>
        <a class="jfr-core-link" href="#jfr-photo-title">Manage {{ $edit->registration }} photo ↑</a>
        <form method="POST" action="{{ route('opensimhangar.admin.update', [$edit->id]) }}">@csrf
          <label>Name<input name="name" value="{{ old('name', $edit->name) }}" maxlength="50" required></label>
          <label>ICAO type<input name="icao" value="{{ old('icao', $edit->icao) }}" maxlength="4" required></label>
          <label>Home base ICAO<input name="hub_id" value="{{ old('hub_id', $edit->hub_id) }}" maxlength="5"></label>
          <label>Manufacturer<input name="manufacturer" value="{{ old('manufacturer', optional($editProfile)->manufacturer) }}" maxlength="80"></label>
          <label>Model / variant<input name="model" value="{{ old('model', optional($editProfile)->model) }}" maxlength="80"></label>
          <label>Cabin seats<input name="seats" value="{{ old('seats', optional($editProfile)->seats) }}" type="number" min="0" max="1000"></label>
          <label>Serial number<input name="serial_number" value="{{ old('serial_number', optional($editProfile)->serial_number) }}" maxlength="80"></label>
          <label>Year built<input name="year_built" value="{{ old('year_built', optional($editProfile)->year_built) }}" type="number" min="1903" max="{{ now()->year + 1 }}"></label>
          <label>Notes<textarea name="notes" rows="4" maxlength="2000">{{ old('notes', optional($editProfile)->notes) }}</textarea></label>
          <button type="submit" class="jfr-primary">Save profile</button>
        </form>
        <a class="jfr-core-link" href="{{ route('admin.aircraft.edit', [$edit->id]) }}">Core aircraft controls <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
      </section>
      @endif
    </aside>
  </div>
  <section class="jfr-panel jfr-inventory" aria-labelledby="jfr-inventory-title"><div class="jfr-panel-head"><div><span class="jfr-overline">03 / Fleet inventory</span><h2 id="jfr-inventory-title">Aircraft on record</h2><p>Core aircraft and their saved registry profiles, in one place.</p></div><form method="GET" action="{{ route('opensimhangar.admin.index') }}"><label><i class="fa fa-search" aria-hidden="true"></i><input name="q" value="{{ request('q') }}" placeholder="Search tail, type, station" aria-label="Search fleet"></label><button type="submit">Search</button></form></div>
    <div class="jfr-table-wrap"><table><thead><tr><th>Registration</th><th>Aircraft</th><th>Subfleet</th><th>Station</th><th>Status</th><th>Profile</th><th></th></tr></thead><tbody>@forelse($aircraft as $plane)
      @php($profile = $profiles->get($plane->id))
      <tr><td><strong>{{ $plane->registration }}</strong></td><td>{{ $plane->name }}<small>{{ $plane->icao }}</small></td><td>{{ optional($plane->subfleet)->name }}</td><td>{{ $plane->airport_id ?: '—' }}</td><td><span class="jfr-status {{ $plane->status === 'A' ? 'is-active' : '' }}">{{ $plane->status === 'A' ? 'Active' : ($plane->status === 'S' ? 'Stored' : 'Other') }}</span></td><td>{{ $profile && ($profile->manufacturer || $profile->serial_number || $profile->model) ? 'Enriched' : 'Core data' }}<small>{{ $aircraftPhotos->has($plane->id) ? 'Tail photo' : ($subfleetPhotos->has($plane->subfleet_id) ? 'Subfleet photo' : 'No photo') }}</small></td><td><a href="{{ route('opensimhangar.admin.index', ['aircraft'=>$plane->id]) }}#aircraft-profile">Manage <i class="fa fa-arrow-right" aria-hidden="true"></i></a></td></tr>
    @empty<tr><td colspan="7">No aircraft match this search.</td></tr>@endforelse</tbody></table></div><div class="jfr-pages">{{ $aircraft->links() }}</div>
  </section>
</main>
<script>
(function () {
  var reference = document.getElementById('jfr-reference-spec');
  var photoTab = 'type';
  var photoPreviewUrl = null;
  var photoTypeSelect = document.getElementById('jfr-photo-subfleet');
  var photoTailSelect = document.getElementById('jfr-photo-tail');
  function updatePhotoStage() {
    var stage = document.getElementById('jfr-photo-stage');
    var select = photoTab === 'type' ? photoTypeSelect : photoTailSelect;
    if (!stage || !select || !select.selectedOptions.length) return;
    var option = select.selectedOptions[0];
    var image = photoPreviewUrl || option.dataset.photo || (photoTab === 'tail' ? option.dataset.fallback : '') || option.dataset.legacy;
    stage.replaceChildren();
    if (image) { var preview = document.createElement('img'); preview.src = image; preview.alt = option.textContent; stage.appendChild(preview); }
    else { var empty = document.createElement('span'); empty.textContent = photoTab === 'tail' ? 'No photo for this tail or subfleet' : 'No type photo yet'; stage.appendChild(empty); }
    var remove = document.getElementById(photoTab === 'type' ? 'jfr-photo-remove-subfleet' : 'jfr-photo-remove-tail');
    if (remove) { remove.hidden = !option.dataset.photo; remove.querySelector('input[name="target_id"]').value = option.value; }
  }
  document.querySelectorAll('[data-jfr-photo-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      photoTab = tab.dataset.jfrPhotoTab;
      document.querySelectorAll('[data-jfr-photo-tab]').forEach(function (item) { item.setAttribute('aria-selected', item === tab ? 'true' : 'false'); });
      document.getElementById('jfr-type-panel').hidden = photoTab !== 'type';
      document.getElementById('jfr-tail-panel').hidden = photoTab !== 'tail';
      if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl);
      photoPreviewUrl = null;
      updatePhotoStage();
    });
  });
  [photoTypeSelect, photoTailSelect].forEach(function (select) { if (select) select.addEventListener('change', function () { if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl); photoPreviewUrl = null; updatePhotoStage(); }); });
  document.querySelectorAll('[data-jfr-photo-input]').forEach(function (input) { input.addEventListener('change', function () {
    if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl);
    photoPreviewUrl = input.files && input.files[0] ? URL.createObjectURL(input.files[0]) : null;
    updatePhotoStage();
  }); });
  @if($edit) document.getElementById('jfr-tail-tab').click(); @else updatePhotoStage(); @endif
  if (reference) reference.addEventListener('change', function () {
    var values = reference.options[reference.selectedIndex].dataset;
    if (!reference.value) return;
    document.querySelectorAll('.jfr-subfleet-form [data-spec-field]').forEach(function (field) {
      field.value = values[field.dataset.specField] || '';
    });
    var operating = document.getElementById('jfr-operating-figures');
    if (operating) operating.open = !!(values.cargo || values.fuelCapacity || values.grossWeight || values.blockCost || values.delayCost);
    var note = document.getElementById('jfr-spec-note');
    if (note) note.textContent = values.seats ? 'Reference seating filled. Confirm the actual cabin layout before saving.' : 'This type has no saved seat count. Add the actual cabin layout before saving.';
  });
  var select = document.getElementById('jfr-subfleet');
  var tail = document.getElementById('jfr-registration');
  if (!select || !tail) return;
  select.addEventListener('change', function () {
    var source = select.options[select.selectedIndex].dataset;
    document.querySelectorAll('#jfr-create-form [data-prefill]').forEach(function (field) {
      field.value = source[field.dataset.prefill] || '';
    });
  });
  document.querySelectorAll('input[name="registration_mode"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      var manual = document.querySelector('input[name="registration_mode"]:checked').value === 'manual';
      tail.readOnly = !manual;
      tail.required = manual;
      if (!manual) tail.value = @json($nextTail);
      else { tail.value = ''; tail.focus(); }
    });
  });
})();
</script>
@endsection
