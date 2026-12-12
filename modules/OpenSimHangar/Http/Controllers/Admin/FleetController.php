<?php

namespace Modules\OpenSimHangar\Http\Controllers\Admin;

use App\Contracts\Controller;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Subfleet;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Modules\OpenSimHangar\Services\FleetRegistryService;
use Modules\OpenSimHangar\Services\AircraftReference;

class FleetController extends Controller
{
    private function subfleets()
    {
        return Subfleet::with('airline')->whereHas('airline')->orderBy('type')->get();
    }

    public function index(Request $request, FleetRegistryService $registry)
    {
        $request->validate(['q' => 'nullable|string|max:60', 'aircraft' => 'nullable|integer']);
        $subfleets = $this->subfleets();
        $ids = $subfleets->pluck('id');
        $query = Aircraft::with(['subfleet', 'airport'])->whereIn('subfleet_id', $ids);
        if ($request->filled('q')) {
            $term = '%'.trim($request->query('q')).'%';
            $query->where(function ($aircraft) use ($term) {
                $aircraft->where('registration', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('icao', 'like', $term)
                    ->orWhere('airport_id', 'like', $term);
            });
        }
        $aircraft = $query->orderBy('registration')->paginate(18)->withQueryString();
        $profiles = DB::table('jetsgo_fleet_profiles')->whereIn('aircraft_id', $aircraft->pluck('id'))->get()->keyBy('aircraft_id');
        $templates = DB::table('jetsgo_fleet_templates')->whereIn('subfleet_id', $ids)->get()->keyBy('subfleet_id');
        $subfleetPhotos = DB::table('jetsgo_fleet_photos')->where('target_type', 'subfleet')->whereIn('target_id', $ids)->get()->keyBy('target_id');
        $aircraftPhotos = DB::table('jetsgo_fleet_photos')->where('target_type', 'aircraft')->whereIn('target_id', $aircraft->pluck('id'))->get()->keyBy('target_id');
        $photoTails = Aircraft::whereIn('subfleet_id', $ids)->orderBy('registration')->get(['id', 'registration', 'subfleet_id']);
        $allTailPhotos = DB::table('jetsgo_fleet_photos')->where('target_type', 'aircraft')->whereIn('target_id', $photoTails->pluck('id'))->get()->keyBy('target_id');
        $edit = $request->filled('aircraft')
            ? Aircraft::whereIn('subfleet_id', $ids)->findOrFail($request->query('aircraft')) : null;
        $editProfile = $edit ? DB::table('jetsgo_fleet_profiles')->where('aircraft_id', $edit->id)->first() : null;
        $editPhoto = $edit ? DB::table('jetsgo_fleet_photos')->where('target_type', 'aircraft')->where('target_id', $edit->id)->first() : null;
        $nextTail = $registry->nextTail();
        $airlines = Airline::where('active',true)->orderBy('name')->get();
        $total = Aircraft::whereIn('subfleet_id', $ids)->count();
        $profileCount = DB::table('jetsgo_fleet_profiles')->whereIn('aircraft_id', Aircraft::whereIn('subfleet_id', $ids)->select('id'))->count();
        $referenceSpecs = DB::table('jetsgo_fleet_subfleet_specs')
            ->whereNull('hidden_at')
            ->whereNotIn('icao', Subfleet::select('type'))
            ->orderBy('name')->get();
        $aircraftTypes = AircraftReference::all();
        $rateSources = $subfleets->filter(function ($subfleet) use ($aircraftTypes) {
            return isset($aircraftTypes[substr(strtoupper($subfleet->type), 0, 4)])
                && ($subfleet->cost_block_hour > 0 || $subfleet->cost_delay_minute > 0);
        });
        foreach ($referenceSpecs as $spec) {
            if (!isset($aircraftTypes[$spec->icao]) || $spec->source === 'manual') {
                continue;
            }
            $targetSeats = $aircraftTypes[$spec->icao][3];
            $closest = $rateSources->sortBy(function ($subfleet) use ($aircraftTypes, $targetSeats, $spec) {
                $type = substr(strtoupper($subfleet->type), 0, 4);
                $candidate = $aircraftTypes[$type];
                $difference = abs($candidate[3] - $targetSeats) / max(1, $targetSeats);
                return $difference + ($candidate[0] === $spec->manufacturer ? 0 : 0.2);
            })->first();
            if (!$closest) {
                continue;
            }
            $sourceType = substr(strtoupper($closest->type), 0, 4);
            $sourceSeats = $aircraftTypes[$sourceType][3];
            if (abs($sourceSeats - $targetSeats) / max(1, $targetSeats) > 0.25) {
                continue;
            }
            if ($spec->cost_block_hour === null && $closest->cost_block_hour > 0) {
                $spec->cost_block_hour = $closest->cost_block_hour;
            }
            if ($spec->cost_delay_minute === null && $closest->cost_delay_minute > 0) {
                $spec->cost_delay_minute = $closest->cost_delay_minute;
            }
        }
        return view('opensimhangar::admin.index', compact('aircraft', 'profiles', 'templates', 'subfleets', 'subfleetPhotos', 'aircraftPhotos', 'photoTails', 'allTailPhotos', 'edit', 'editProfile', 'editPhoto', 'nextTail', 'airlines', 'total', 'profileCount', 'referenceSpecs'));
    }

    private function photoTarget(string $type, int $id)
    {
        abort_unless(in_array($type, ['subfleet', 'aircraft'], true), 404);
        $subfleet = $type === 'subfleet'
            ? Subfleet::findOrFail($id)
            : Aircraft::findOrFail($id)->subfleet;
        abort_unless($subfleet && $subfleet->airline, 404);
        return $subfleet;
    }

    public function uploadPhoto(Request $request, FleetRegistryService $registry)
    {
        $values = $request->validate([
            'target_type' => 'required|in:subfleet,aircraft',
            'target_id' => 'required|integer|min:1',
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $type = $values['target_type'];
        $id = (int) $values['target_id'];
        $this->photoTarget($type, $id);
        $directory = public_path('image/opensim-hangar');
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw ValidationException::withMessages(['photo' => 'The photo directory is unavailable.']);
        }
        $extension = strtolower($request->file('photo')->extension());
        $filename = $type.'-'.$id.'-'.Str::random(18).'.'.$extension;
        $request->file('photo')->move($directory, $filename);
        $path = 'image/opensim-hangar/'.$filename;
        $previous = DB::table('jetsgo_fleet_photos')->where('target_type', $type)->where('target_id', $id)->first();
        try {
            DB::table('jetsgo_fleet_photos')->updateOrInsert(
                ['target_type' => $type, 'target_id' => $id],
                ['path' => $path, 'updated_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => $previous->created_at ?? now()]
            );
        } catch (\Throwable $exception) {
            @unlink(public_path($path));
            throw $exception;
        }
        if ($previous && preg_match('~^image/opensim-hangar/(aircraft|subfleet)-[0-9]+-[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~D', $previous->path)) {
            @unlink(public_path($previous->path));
        }
        return redirect()->route('opensimhangar.admin.index', $type === 'aircraft' ? ['aircraft' => $id] : ['subfleet' => $id])
            ->with('success', 'Fleet photo updated.');
    }

    public function removePhoto(Request $request, FleetRegistryService $registry)
    {
        $values = $request->validate(['target_type' => 'required|in:subfleet,aircraft', 'target_id' => 'required|integer|min:1']);
        $type = $values['target_type'];
        $id = (int) $values['target_id'];
        $this->photoTarget($type, $id);
        $previous = DB::table('jetsgo_fleet_photos')->where('target_type', $type)->where('target_id', $id)->first();
        DB::table('jetsgo_fleet_photos')->where('target_type', $type)->where('target_id', $id)->delete();
        if ($previous && preg_match('~^image/opensim-hangar/(aircraft|subfleet)-[0-9]+-[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~D', $previous->path)) {
            @unlink(public_path($previous->path));
        }
        return redirect()->route('opensimhangar.admin.index', $type === 'aircraft' ? ['aircraft' => $id] : ['subfleet' => $id])
            ->with('success', 'Fleet photo removed.');
    }

    public function specifications(Request $request, FleetRegistryService $registry)
    {
        $request->validate(['q' => 'nullable|string|max:60', 'edit' => 'nullable|regex:/^[A-Za-z0-9]{2,4}$/D']);
        $query = DB::table('jetsgo_fleet_subfleet_specs');
        if ($request->filled('q')) {
            $term = '%'.trim($request->query('q')).'%';
            $query->where(function ($filter) use ($term) {
                $filter->where('icao', 'like', $term)->orWhere('name', 'like', $term)
                    ->orWhere('manufacturer', 'like', $term)->orWhere('model', 'like', $term);
            });
        }
        $specifications = $query->orderBy('icao')->paginate(24)->withQueryString();
        $editSpec = $request->filled('edit')
            ? DB::table('jetsgo_fleet_subfleet_specs')->where('icao', strtoupper($request->query('edit')))->first() : null;
        if ($request->filled('edit') && !$editSpec) {
            abort(404);
        }
        $totalSpecs = DB::table('jetsgo_fleet_subfleet_specs')->count();
        $visibleSpecs = DB::table('jetsgo_fleet_subfleet_specs')->whereNull('hidden_at')->count();
        $usedTypes = Subfleet::pluck('type')->map(function ($type) { return strtoupper($type); })->flip();
        return view('opensimhangar::admin.specifications', compact('specifications', 'editSpec', 'totalSpecs', 'visibleSpecs', 'usedTypes'));
    }

    public function storeSpecification(Request $request, FleetRegistryService $registry)
    {
        $request->merge(['icao' => strtoupper(trim((string) $request->input('icao')))]);
        $values = $request->validate(array_merge($this->specificationRules(), [
            'icao' => ['required', 'regex:/^[A-Z0-9]{2,4}$/D', Rule::unique('jetsgo_fleet_subfleet_specs', 'icao')],
        ]));
        try {
            DB::table('jetsgo_fleet_subfleet_specs')->insert(array_merge($this->specificationValues($values), [
                'icao' => $values['icao'], 'source' => 'manual', 'updated_by' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ]));
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw ValidationException::withMessages(['icao' => 'This ICAO type already exists in the aircraft library.']);
            }
            throw $exception;
        }
        return redirect()->route('opensimhangar.admin.specs.index', ['edit' => $values['icao']])
            ->with('success', $values['icao'].' was added to the aircraft library.');
    }

    public function updateSpecification(Request $request, string $icao, FleetRegistryService $registry)
    {
        $icao = strtoupper($icao);
        abort_unless(DB::table('jetsgo_fleet_subfleet_specs')->where('icao', $icao)->exists(), 404);
        $values = $request->validate($this->specificationRules());
        DB::table('jetsgo_fleet_subfleet_specs')->where('icao', $icao)->update(array_merge($this->specificationValues($values), [
            'source' => 'manual', 'updated_by' => $request->user()->id, 'updated_at' => now(),
        ]));
        return redirect()->route('opensimhangar.admin.specs.index', ['edit' => $icao])
            ->with('success', $icao.' specification saved. New subfleets can use these values.');
    }

    public function toggleSpecification(Request $request, string $icao, FleetRegistryService $registry)
    {
        $icao = strtoupper($icao);
        $spec = DB::table('jetsgo_fleet_subfleet_specs')->where('icao', $icao)->first();
        abort_unless($spec, 404);
        $hidden = $spec->hidden_at === null;
        DB::table('jetsgo_fleet_subfleet_specs')->where('icao', $icao)->update([
            'hidden_at' => $hidden ? now() : null,
            'updated_by' => $request->user()->id,
            'updated_at' => now(),
        ]);
        return redirect()->route('opensimhangar.admin.specs.index', ['edit' => $icao])
            ->with('success', $icao.($hidden ? ' is hidden from the prefill picker.' : ' is available in the prefill picker.'));
    }

    private function specificationRules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'simbrief_type' => 'nullable|string|max:20',
            'manufacturer' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:80',
            'seats' => 'nullable|integer|min:0|max:1000',
            'fuel_type' => 'nullable|integer|in:0,1,2',
            'cargo_capacity' => 'nullable|numeric|min:0|max:999999.99',
            'fuel_capacity' => 'nullable|numeric|min:0|max:999999.99',
            'gross_weight' => 'nullable|numeric|min:0|max:999999.99',
            'cost_block_hour' => 'nullable|numeric|min:0|max:999999.99',
            'cost_delay_minute' => 'nullable|numeric|min:0|max:999999.99',
        ];
    }

    private function specificationValues(array $values): array
    {
        $fields = ['name', 'simbrief_type', 'manufacturer', 'model', 'seats', 'fuel_type',
            'cargo_capacity', 'fuel_capacity', 'gross_weight', 'cost_block_hour', 'cost_delay_minute'];
        $record = [];
        foreach ($fields as $field) {
            $record[$field] = $values[$field] ?? null;
        }
        return $record;
    }

    public function createSubfleet(Request $request, FleetRegistryService $registry)
    {
        $request->merge(['subfleet_type' => strtoupper(trim((string) $request->input('subfleet_type')))]);
        $values = $request->validate([
            'airline_id'=>'required|integer|exists:airlines,id',
            'subfleet_type' => ['required', 'string', 'max:4', 'regex:/^[A-Z0-9]{2,4}$/D', Rule::unique('subfleets', 'type')->whereNull('deleted_at')],
            'subfleet_name' => 'required|string|max:50',
            'subfleet_simbrief_type' => 'nullable|string|max:20',
            'subfleet_hub_id' => 'nullable|string|max:5|exists:airports,id',
            'subfleet_fuel_type' => 'nullable|integer|in:0,1,2',
            'subfleet_cargo_capacity' => 'nullable|numeric|min:0|max:999999.99',
            'subfleet_fuel_capacity' => 'nullable|numeric|min:0|max:999999.99',
            'subfleet_gross_weight' => 'nullable|numeric|min:0|max:999999.99',
            'subfleet_cost_block_hour' => 'nullable|numeric|min:0|max:999999.99',
            'subfleet_cost_delay_minute' => 'nullable|numeric|min:0|max:999999.99',
            'default_aircraft_name' => 'nullable|string|max:50',
            'default_station' => 'nullable|string|max:5|exists:airports,id',
            'default_manufacturer' => 'nullable|string|max:80',
            'default_model' => 'nullable|string|max:80',
            'default_seats' => 'nullable|integer|min:0|max:1000',
        ]);
        $airline = Airline::where('active',true)->findOrFail($values['airline_id']);
        $subfleet = DB::transaction(function () use ($values, $airline, $registry, $request) {
            $subfleet = Subfleet::create([
                'airline_id' => $airline->id,
                'type' => $values['subfleet_type'],
                'name' => $values['subfleet_name'],
                'simbrief_type' => ($values['subfleet_simbrief_type'] ?? null) ?: $values['subfleet_type'],
                'hub_id' => $values['subfleet_hub_id'] ?? null,
                'fuel_type' => $values['subfleet_fuel_type'] ?? null,
                'cargo_capacity' => $values['subfleet_cargo_capacity'] ?? null,
                'fuel_capacity' => $values['subfleet_fuel_capacity'] ?? null,
                'gross_weight' => $values['subfleet_gross_weight'] ?? null,
                'cost_block_hour' => $values['subfleet_cost_block_hour'] ?? 0,
                'cost_delay_minute' => $values['subfleet_cost_delay_minute'] ?? 0,
            ]);
            $registry->saveTemplate([
                'subfleet_id' => $subfleet->id,
                'name' => ($values['default_aircraft_name'] ?? null) ?: $subfleet->name,
                'icao' => $subfleet->type,
                'hub_id' => $subfleet->hub_id,
                'airport_id' => $values['default_station'] ?? $subfleet->hub_id,
                'manufacturer' => $values['default_manufacturer'] ?? null,
                'model' => $values['default_model'] ?? null,
                'seats' => $values['default_seats'] ?? null,
            ], $request->user()->id);
            $registry->saveSubfleetSpec($subfleet, $values, $request->user()->id);
            return $subfleet;
        });
        return redirect()->route('opensimhangar.admin.index', ['subfleet' => $subfleet->id])
            ->with('success', $subfleet->name.' is ready. Its defaults are selected for your first aircraft.');
    }

    public function create(Request $request, FleetRegistryService $registry)
    {
        $request->merge(['registration' => strtoupper((string) $request->input('registration'))]);
        $values = $request->validate($this->rules());
        $this->requireSubfleet((int) $values['subfleet_id']);
        try {
            $aircraft = $registry->createAircraft($values, $request->user()->id);
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw ValidationException::withMessages(['registration' => 'That registration or another unique aircraft identifier is already in use. Refresh the form and try again.']);
            }
            throw $exception;
        }
        return redirect()->route('opensimhangar.admin.index', ['aircraft' => $aircraft->id])
            ->with('success', $aircraft->registration.' joined the fleet. Its profile is ready to edit.');
    }

    public function update(Request $request, int $id, FleetRegistryService $registry)
    {
        $aircraft = Aircraft::whereHas('subfleet.airline')->findOrFail($id);
        $values = $request->validate([
            'name' => 'required|string|max:50',
            'icao' => 'required|alpha_num|min:3|max:4',
            'hub_id' => 'nullable|string|max:5|exists:airports,id',
            'serial_number' => 'nullable|string|max:80',
            'year_built' => 'nullable|integer|min:1903|max:'.(now()->year + 1),
            'manufacturer' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:80',
            'seats' => 'nullable|integer|min:0|max:1000',
            'notes' => 'nullable|string|max:2000',
        ]);
        DB::transaction(function () use ($aircraft, $values, $request) {
            $aircraft->update([
                'name' => $values['name'],
                'icao' => strtoupper($values['icao']),
                'hub_id' => $values['hub_id'] ?? null,
            ]);
            DB::table('jetsgo_fleet_profiles')->updateOrInsert(
                ['aircraft_id' => $aircraft->id],
                [
                    'serial_number' => $values['serial_number'] ?? null,
                    'year_built' => $values['year_built'] ?? null,
                    'manufacturer' => $values['manufacturer'] ?? null,
                    'model' => $values['model'] ?? null,
                    'seats' => $values['seats'] ?? null,
                    'notes' => $values['notes'] ?? null,
                    'updated_by' => $request->user()->id,
                    'updated_at' => now(),
                ]
            );
        });
        return redirect()->route('opensimhangar.admin.index', ['aircraft' => $aircraft->id])
            ->with('success', $aircraft->registration.' profile updated.');
    }

    public function template(Request $request, FleetRegistryService $registry)
    {
        $values = $request->validate([
            'subfleet_id' => 'required|integer|exists:subfleets,id',
            'name' => 'required|string|max:50',
            'icao' => 'required|alpha_num|min:3|max:4',
            'hub_id' => 'nullable|string|max:5|exists:airports,id',
            'airport_id' => 'nullable|string|max:5|exists:airports,id',
            'manufacturer' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:80',
            'seats' => 'nullable|integer|min:0|max:1000',
        ]);
        $this->requireSubfleet((int) $values['subfleet_id']);
        $registry->saveTemplate($values, $request->user()->id);
        return redirect()->route('opensimhangar.admin.index')
            ->with('success', 'Subfleet defaults saved. New aircraft can now start from this profile.');
    }

    private function requireSubfleet(int $id): void
    {
        if (!Subfleet::whereKey($id)->whereHas('airline')->exists()) {
            throw ValidationException::withMessages(['subfleet_id' => 'Choose an airline subfleet.']);
        }
    }

    private function rules(): array
    {
        return [
            'subfleet_id' => 'required|integer|exists:subfleets,id',
            'registration_mode' => 'required|in:auto,manual',
            'registration' => 'required_if:registration_mode,manual|nullable|regex:/^[A-Z0-9][A-Z0-9-]{1,9}$/D',
            'name' => 'required|string|max:50',
            'icao' => 'required|alpha_num|min:3|max:4',
            'hub_id' => 'nullable|string|max:5|exists:airports,id',
            'airport_id' => 'nullable|string|max:5|exists:airports,id',
            'status' => 'required|in:A,S',
            'simbrief_type' => 'nullable|string|max:25',
            'serial_number' => 'nullable|string|max:80',
            'year_built' => 'nullable|integer|min:1903|max:'.(now()->year + 1),
            'manufacturer' => 'nullable|string|max:80',
            'model' => 'nullable|string|max:80',
            'seats' => 'nullable|integer|min:0|max:1000',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
