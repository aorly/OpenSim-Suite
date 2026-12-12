<?php

namespace Modules\OpenSimHangar\Services;

use App\Models\Aircraft;
use App\Models\Subfleet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class FleetRegistryService
{
    public function prefix(): string
    {
        $prefix = strtoupper((string)config('opensimhangar.prefix', 'OS'));
        return preg_match('/^[A-Z0-9]{1,2}$/D', $prefix) ? $prefix : 'OS';
    }

    public function referenceMtowKg(string $icao): ?float
    {
        $kg = AircraftReference::operatingFigures()[strtoupper(trim($icao))][2] ?? null;
        return is_numeric($kg) && $kg > 0 ? (float) $kg : null;
    }

    public function seats(int $aircraft): ?int
    {
        return DB::table('jetsgo_fleet_profiles')->where('aircraft_id', $aircraft)->value('seats');
    }

    public function ensure(): void
    {
        if (!Schema::hasTable('jetsgo_fleet_templates')) {
            Schema::create('jetsgo_fleet_templates', function (Blueprint $table) {
                $table->unsignedBigInteger('subfleet_id')->primary();
                $table->string('aircraft_name', 50);
                $table->string('icao', 4)->nullable();
                $table->string('home_airport_id', 5)->nullable();
                $table->string('station_airport_id', 5)->nullable();
                $table->string('manufacturer', 80)->nullable();
                $table->string('model', 80)->nullable();
                $table->unsignedSmallInteger('seats')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_fleet_profiles')) {
            Schema::create('jetsgo_fleet_profiles', function (Blueprint $table) {
                $table->unsignedBigInteger('aircraft_id')->primary();
                $table->string('serial_number', 80)->nullable();
                $table->unsignedSmallInteger('year_built')->nullable();
                $table->string('manufacturer', 80)->nullable();
                $table->string('model', 80)->nullable();
                $table->unsignedSmallInteger('seats')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_fleet_photos')) {
            Schema::create('jetsgo_fleet_photos', function (Blueprint $table) {
                $table->id();
                $table->string('target_type', 12);
                $table->unsignedBigInteger('target_id');
                $table->string('path', 255);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->unique(['target_type', 'target_id']);
            });
        }
        if (!Schema::hasTable('jetsgo_fleet_sequences')) {
            Schema::create('jetsgo_fleet_sequences', function (Blueprint $table) {
                $table->string('prefix', 2)->primary();
                $table->integer('last_index')->default(-1);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_fleet_subfleet_specs')) {
            Schema::create('jetsgo_fleet_subfleet_specs', function (Blueprint $table) {
                $table->string('icao', 4)->primary();
                $table->string('name', 50);
                $table->string('simbrief_type', 20)->nullable();
                $table->unsignedTinyInteger('fuel_type')->nullable();
                $table->decimal('cargo_capacity', 12, 2)->nullable();
                $table->decimal('fuel_capacity', 12, 2)->nullable();
                $table->decimal('gross_weight', 12, 2)->nullable();
                $table->decimal('cost_block_hour', 12, 2)->nullable();
                $table->decimal('cost_delay_minute', 12, 2)->nullable();
                $table->string('manufacturer', 80)->nullable();
                $table->string('model', 80)->nullable();
                $table->unsignedSmallInteger('seats')->nullable();
                $table->string('source', 20);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamp('hidden_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasColumn('jetsgo_fleet_subfleet_specs', 'hidden_at')) {
            Schema::table('jetsgo_fleet_subfleet_specs', function (Blueprint $table) {
                $table->timestamp('hidden_at')->nullable();
            });
        }
        DB::table('jetsgo_fleet_sequences')->insertOrIgnore([
            'prefix' => $this->prefix(), 'last_index' => -1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function syncExisting(): void
    {
        $subfleets = Subfleet::whereHas('airline')->get();
        $ids = $subfleets->pluck('id');
        $aircraft = Aircraft::withTrashed()->whereIn('subfleet_id', $ids)->orderByDesc('id')->get();
        foreach ($subfleets as $subfleet) {
            $latest = $aircraft->firstWhere('subfleet_id', $subfleet->id);
            DB::table('jetsgo_fleet_templates')->insertOrIgnore([
                'subfleet_id' => $subfleet->id,
                'aircraft_name' => $latest ? $latest->name : $subfleet->name,
                'icao' => $latest ? $latest->icao : substr($subfleet->type, 0, 4),
                'home_airport_id' => $latest ? $latest->hub_id : $subfleet->hub_id,
                'station_airport_id' => $latest ? $latest->airport_id : $subfleet->hub_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $template = DB::table('jetsgo_fleet_templates')->where('subfleet_id', $subfleet->id)->first();
            if (preg_match('/^[A-Z0-9]{2,4}$/D', strtoupper($subfleet->type))) {
                DB::table('jetsgo_fleet_subfleet_specs')->insertOrIgnore([
                    'icao' => strtoupper($subfleet->type),
                    'name' => $subfleet->name,
                    'simbrief_type' => $subfleet->simbrief_type,
                    'fuel_type' => $subfleet->fuel_type,
                    'cargo_capacity' => $subfleet->cargo_capacity,
                    'fuel_capacity' => $subfleet->fuel_capacity,
                    'gross_weight' => $subfleet->gross_weight,
                    'cost_block_hour' => $subfleet->cost_block_hour,
                    'cost_delay_minute' => $subfleet->cost_delay_minute,
                    'manufacturer' => $template->manufacturer ?? null,
                    'model' => $template->model ?? null,
                    'seats' => $template->seats ?? null,
                    'source' => 'fleet',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        if (Schema::hasTable('simbrief_aircraft') && !DB::table('jetsgo_fleet_subfleet_specs')->where('source', 'simbrief')->exists()) {
            $known = DB::table('simbrief_aircraft')->select('icao', 'name')->orderBy('icao')->get();
            foreach ($known as $item) {
                $icao = strtoupper(trim((string) $item->icao));
                if (!preg_match('/^[A-Z0-9]{2,4}$/D', $icao)) {
                    continue;
                }
                DB::table('jetsgo_fleet_subfleet_specs')->insertOrIgnore([
                    'icao' => $icao,
                    'name' => substr((string) $item->name, 0, 50),
                    'simbrief_type' => $icao,
                    'source' => 'simbrief',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        // Fill gaps in imported types and existing fleet specifications. Admin
        // edits and actual subfleet values always take precedence.
        $references = AircraftReference::all();
        $operatingFigures = AircraftReference::operatingFigures();
        $savedSpecs = DB::table('jetsgo_fleet_subfleet_specs')->whereIn('icao', array_keys($references))->get()->keyBy('icao');
        foreach ($references as $icao => [$manufacturer, $model, $fuelType, $seats]) {
            $spec = $savedSpecs->get($icao);
            if (!$spec || $spec->source === 'manual') {
                continue;
            }
            $reference = compact('manufacturer', 'model', 'seats');
            $reference['fuel_type'] = $fuelType;
            if (isset($operatingFigures[$icao])) {
                [$reference['cargo_capacity'], $reference['fuel_capacity'], $reference['gross_weight']] = $operatingFigures[$icao];
            }
            $missing = [];
            foreach ($reference as $field => $value) {
                if ($spec->$field === null && $value !== null) {
                    $missing[$field] = $value;
                }
            }
            if ($missing) {
                $missing['updated_at'] = now();
                DB::table('jetsgo_fleet_subfleet_specs')->where('icao', $icao)->update($missing);
            }
        }
        foreach ($aircraft->chunk(250) as $batch) {
            DB::table('jetsgo_fleet_profiles')->insertOrIgnore($batch->map(function ($item) {
                return ['aircraft_id' => $item->id, 'created_at' => now(), 'updated_at' => now()];
            })->all());
        }
    }

    public function nextTail(): string
    {
        $stored = (int) DB::table('jetsgo_fleet_sequences')->where('prefix', $this->prefix())->value('last_index');
        $used = $this->highestUsedIndex();
        return max((int)$stored, $used) >= 17575 ? '' : $this->tail(max((int)$stored, $used) + 1);
    }

    public function createAircraft(array $values, int $adminId): Aircraft
    {
        return DB::transaction(function () use ($values, $adminId) {
            DB::table('jetsgo_fleet_sequences')->insertOrIgnore([
                'prefix'=>$this->prefix(), 'last_index'=>-1, 'created_at'=>now(), 'updated_at'=>now(),
            ]);
            $sequence = DB::table('jetsgo_fleet_sequences')->where('prefix', $this->prefix())->lockForUpdate()->first();
            $index = max((int) $sequence->last_index, $this->highestUsedIndex());
            if ($values['registration_mode'] === 'manual') {
                $registration = strtoupper($values['registration']);
                $manualIndex = $this->tailIndex($registration);
                if (Aircraft::withTrashed()->where('registration', $registration)->exists()) {
                    throw ValidationException::withMessages(['registration' => 'This registration is invalid or already used.']);
                }
                if ($manualIndex !== null) $index = max($index, $manualIndex);
            } else {
                do {
                    $registration = $this->tail(++$index);
                } while (Aircraft::withTrashed()->where('registration', $registration)->exists());
            }

            $mtowKg = AircraftReference::mtowForSubfleet(Subfleet::find($values['subfleet_id']));
            $aircraft = Aircraft::create([
                'subfleet_id' => $values['subfleet_id'],
                'mtow' => $mtowKg !== null
                    ? \App\Support\Units\Mass::make($mtowKg, 'kg') : null,
                'registration' => $registration,
                'name' => $values['name'],
                'icao' => $values['icao'] ?? null,
                'hub_id' => $values['hub_id'] ?? null,
                'airport_id' => $values['airport_id'] ?? null,
                'status' => $values['status'],
                'state' => 0,
                'simbrief_type' => $values['simbrief_type'] ?? null,
            ]);
            DB::table('jetsgo_fleet_sequences')->where('prefix', $this->prefix())->update([
                'last_index' => $index, 'updated_at' => now(),
            ]);
            DB::table('jetsgo_fleet_profiles')->insert([
                'aircraft_id' => $aircraft->id,
                'serial_number' => $values['serial_number'] ?? null,
                'year_built' => $values['year_built'] ?? null,
                'manufacturer' => $values['manufacturer'] ?? null,
                'model' => $values['model'] ?? null,
                'seats' => $values['seats'] ?? null,
                'notes' => $values['notes'] ?? null,
                'updated_by' => $adminId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->saveTemplate($values, $adminId);
            return $aircraft;
        });
    }

    public function saveTemplate(array $values, int $adminId): void
    {
        DB::table('jetsgo_fleet_templates')->updateOrInsert(
            ['subfleet_id' => $values['subfleet_id']],
            [
                'aircraft_name' => $values['name'],
                'icao' => $values['icao'] ?? null,
                'home_airport_id' => $values['hub_id'] ?? null,
                'station_airport_id' => $values['airport_id'] ?? null,
                'manufacturer' => $values['manufacturer'] ?? null,
                'model' => $values['model'] ?? null,
                'seats' => $values['seats'] ?? null,
                'updated_by' => $adminId,
                'updated_at' => now(),
            ]
        );
    }

    public function saveSubfleetSpec(Subfleet $subfleet, array $values, int $adminId): void
    {
        DB::table('jetsgo_fleet_subfleet_specs')->updateOrInsert(
            ['icao' => strtoupper($subfleet->type)],
            [
                'name' => $subfleet->name,
                'simbrief_type' => $subfleet->simbrief_type,
                'fuel_type' => $subfleet->fuel_type,
                'cargo_capacity' => $subfleet->cargo_capacity,
                'fuel_capacity' => $subfleet->fuel_capacity,
                'gross_weight' => $subfleet->gross_weight,
                'cost_block_hour' => $subfleet->cost_block_hour,
                'cost_delay_minute' => $subfleet->cost_delay_minute,
                'manufacturer' => $values['default_manufacturer'] ?? null,
                'model' => $values['default_model'] ?? null,
                'seats' => $values['default_seats'] ?? null,
                'source' => 'fleet',
                'updated_by' => $adminId,
                'hidden_at' => null,
                'updated_at' => now(),
            ]
        );
    }

    private function highestUsedIndex(): int
    {
        return Aircraft::withTrashed()->where('registration', 'like', $this->prefix().'-%')
            ->pluck('registration')->reduce(function ($highest, $registration) {
                $index = $this->tailIndex(strtoupper((string) $registration));
                return $index === null ? $highest : max($highest, $index);
            }, -1);
    }

    private function tailIndex(string $registration): ?int
    {
        if (!preg_match('/^'.$this->prefix().'-([A-Z]{3})$/D', $registration, $matches)) {
            return null;
        }
        $suffix = $matches[1];
        return (ord($suffix[0]) - 65) * 676 + (ord($suffix[1]) - 65) * 26 + ord($suffix[2]) - 65;
    }

    private function tail(int $index): string
    {
        if ($index > 17575) {
            throw ValidationException::withMessages(['registration' => 'Automatic registration range exhausted. Enter a manual tail.']);
        }
        return $this->prefix().'-'.chr(65 + intdiv($index, 676))
            .chr(65 + intdiv($index % 676, 26))
            .chr(65 + $index % 26);
    }
}
