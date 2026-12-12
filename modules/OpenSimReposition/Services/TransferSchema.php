<?php

namespace Modules\OpenSimReposition\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransferSchema
{
    public const DEFAULTS = ['enabled' => true, 'pricing_mode' => 'auto', 'fixed_amount_minor' => 0, 'service_fee_minor' => 0];

    public function ready(): bool
    {
        return Schema::hasTable('jetsgo_aircraft_transfers')
            && Schema::hasTable('jetsgo_transfer_quotes')
            && Schema::hasTable('jetsgo_transfer_settings');
    }

    // Called by the module migration or the explicit, admin-only installation action.
    // DDL must never run inside a transfer/payment transaction.
    public function install(): void
    {
        if (!Schema::hasTable('jetsgo_transfer_settings')) {
            Schema::create('jetsgo_transfer_settings', function (Blueprint $table) {
                $table->string('key', 40)->primary();
                $table->text('value');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_transfer_quotes')) {
            Schema::create('jetsgo_transfer_quotes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('aircraft_id')->index();
                $table->string('origin', 12);
                $table->string('destination', 12);
                $table->string('aircraft_version', 40);
                $table->unsignedBigInteger('amount_minor');
                $table->string('currency', 3);
                $table->text('pricing');
                $table->string('settings_fingerprint', 64);
                $table->dateTime('expires_at')->index();
                $table->unsignedBigInteger('transfer_id')->nullable()->unique();
                $table->dateTime('consumed_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('jetsgo_aircraft_transfers')) {
            Schema::create('jetsgo_aircraft_transfers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('quote_id')->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('aircraft_id')->index();
                $table->unsignedBigInteger('airline_id')->index();
                $table->string('registration', 40);
                $table->string('origin', 12);
                $table->string('destination', 12);
                $table->decimal('distance_nm', 12, 2);
                $table->unsignedBigInteger('amount_minor');
                $table->string('currency', 3);
                $table->text('pricing');
                $table->string('debit_id', 64)->nullable()->unique();
                $table->string('credit_id', 64)->nullable()->unique();
                $table->uuid('points_event_id')->unique();
                $table->dateTime('points_recorded_at')->nullable();
                $table->dateTime('points_synced_at')->nullable()->index();
                $table->dateTime('completed_at');
                $table->timestamps();
            });
        }
        DB::table('jetsgo_transfer_settings')->insertOrIgnore([
            'key' => 'policy', 'value' => json_encode(self::DEFAULTS, JSON_THROW_ON_ERROR),
            'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);
    }

    public function settings(): array
    {
        $stored = DB::table('jetsgo_transfer_settings')->where('key', 'policy')->value('value');
        return array_replace(self::DEFAULTS, json_decode($stored ?: '{}', true, 512, JSON_THROW_ON_ERROR));
    }
}
