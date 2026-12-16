<?php

namespace Modules\OpenSimCore\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PilotToolsStorage
{
    private static array $savedKeys = [];
    public static function ensure(): void
    {
        if (!Schema::hasTable('jetsgo_shortlist')) {
            try { Schema::create('jetsgo_shortlist', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('kind', 20);
                $table->string('record_id', 100);
                $table->timestamps();
                $table->unique(['user_id', 'kind', 'record_id'], 'jetsgo_shortlist_user_record');
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_shortlist')) { throw $e; } }
        }
        if (!Schema::hasTable('jetsgo_notice_reads')) {
            try { Schema::create('jetsgo_notice_reads', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('notice_key', 64);
                $table->timestamp('read_at');
                $table->unique(['user_id', 'notice_key'], 'jetsgo_notice_user_key');
            }); } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable('jetsgo_notice_reads')) { throw $e; } }
        }
    }

    public static function saved(int $userId, string $kind, string $id): bool
    {
        if (!array_key_exists($userId, self::$savedKeys)) {
            self::$savedKeys[$userId] = [];
            if (Schema::hasTable('jetsgo_shortlist')) {
                foreach (DB::table('jetsgo_shortlist')->where('user_id', $userId)->get(['kind', 'record_id']) as $entry) {
                    self::$savedKeys[$userId][$entry->kind.':'.$entry->record_id] = true;
                }
            }
        }
        return isset(self::$savedKeys[$userId][$kind.':'.$id]);
    }
}
