<?php

namespace Modules\OpenSimCore\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfileVisibilityService
{
    public const DEFAULTS = ['show_flights' => true, 'show_networks' => true, 'show_points' => true];

    public function forUser(int $userId): array
    {
        if (!Schema::hasTable('jetsgo_profile_visibility')) return self::DEFAULTS;
        $row = DB::table('jetsgo_profile_visibility')->where('user_id', $userId)->first();
        if (!$row) return self::DEFAULTS;
        return [
            'show_flights' => (bool) $row->show_flights,
            'show_networks' => (bool) $row->show_networks,
            'show_points' => (bool) $row->show_points,
        ];
    }

    public function save(int $userId, array $preferences): void
    {
        if (!Schema::hasTable('jetsgo_profile_visibility')) {
            Schema::create('jetsgo_profile_visibility', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->primary();
                $table->boolean('show_flights')->default(true);
                $table->boolean('show_networks')->default(true);
                $table->boolean('show_points')->default(true);
                $table->timestamps();
            });
        }
        DB::table('jetsgo_profile_visibility')->updateOrInsert(['user_id' => $userId], [
            'show_flights' => (bool) ($preferences['show_flights'] ?? false),
            'show_networks' => (bool) ($preferences['show_networks'] ?? false),
            'show_points' => (bool) ($preferences['show_points'] ?? false),
            'updated_at' => now(),
        ]);
    }
}
