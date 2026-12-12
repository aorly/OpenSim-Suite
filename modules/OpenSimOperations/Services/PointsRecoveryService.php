<?php

namespace Modules\OpenSimOperations\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PointsRecoveryService
{
    public function ensure(): void
    {
        foreach (['jetsgo_points_outbox', 'jetsgo_points_dirty'] as $table) {
            if (Schema::hasTable($table)) continue;
            if (DB::transactionLevel() > 0) throw new \LogicException('Install points recovery before beginning the source transaction.');
            try {
                Schema::create($table, function (Blueprint $t) use ($table) {
                    if ($table === 'jetsgo_points_outbox') {
                        $t->uuid('id')->primary(); $t->unsignedBigInteger('user_id')->index();
                        $t->string('kind', 20); $t->text('payload'); $t->dateTime('processed_at')->nullable()->index();
                    } else {
                        $t->unsignedBigInteger('user_id')->primary(); $t->unsignedBigInteger('generation')->default(0);
                        $t->unsignedBigInteger('processed_generation')->default(0); $t->unsignedInteger('attempts')->default(0);
                        $t->dateTime('next_retry_at')->nullable()->index(); $t->string('last_error', 240)->nullable();
                    }
                    $t->timestamps();
                });
            } catch (\Illuminate\Database\QueryException $e) { if (!Schema::hasTable($table)) throw $e; }
        }
    }

    public function markDirty(int $userId): void
    {
        if (!$userId) return;
        DB::table('jetsgo_points_dirty')->insertOrIgnore(['user_id' => $userId, 'generation' => 0,
            'processed_generation' => 0, 'attempts' => 0, 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
        DB::table('jetsgo_points_dirty')->where('user_id', $userId)->update([
            'generation' => DB::raw('generation + 1'), 'next_retry_at' => now('UTC'), 'updated_at' => now('UTC'),
        ]);
    }

    public function spend(int $userId, array $payload): string
    {
        if (DB::transactionLevel() < 1) throw new \LogicException('A points spend must belong to its source transaction.');
        $id = (string) Str::uuid();
        DB::table('jetsgo_points_outbox')->insert(['id' => $id, 'user_id' => $userId, 'kind' => 'spend',
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
        $this->markDirty($userId);
        return $id;
    }

    public function process(int $userId, bool $force = false): bool
    {
        try {
            return DB::transaction(function () use ($userId, $force) {
                $dirty = DB::table('jetsgo_points_dirty')->where('user_id', $userId)->lockForUpdate()->first();
                if (!$dirty || $dirty->generation <= $dirty->processed_generation) return true;
                if (!$force && $dirty->next_retry_at && \Carbon\Carbon::parse($dirty->next_retry_at, 'UTC')->isFuture()) return true;
                $events = DB::table('jetsgo_points_outbox')->where('user_id', $userId)->whereNull('processed_at')->orderBy('created_at')->get();
                foreach ($events as $event) {
                    $payload = json_decode($event->payload, true, 512, JSON_THROW_ON_ERROR);
                    if ($event->kind !== 'spend') throw new \RuntimeException('Unknown points recovery event.');
                    // The outbox UUID becomes the spend UUID, making replay idempotent.
                    DB::table('jetsgo_point_spends')->insertOrIgnore($payload + [
                        'id' => $event->id, 'user_id' => $userId, 'created_at' => $event->created_at, 'updated_at' => now('UTC'),
                    ]);
                    if (!DB::table('jetsgo_point_spends')->where('id', $event->id)->exists()) throw new \RuntimeException('Spend event could not be materialized.');
                }
                app(PilotPointsService::class)->syncUser($userId);
                DB::table('jetsgo_points_outbox')->whereIn('id', $events->pluck('id'))->update(['processed_at' => now('UTC'), 'updated_at' => now('UTC')]);
                DB::table('jetsgo_points_dirty')->where('user_id', $userId)->update([
                    'processed_generation' => $dirty->generation, 'attempts' => 0, 'last_error' => null,
                    'next_retry_at' => null, 'updated_at' => now('UTC'),
                ]);
                return true;
            }, 3);
        } catch (\Throwable $error) {
            Log::error('Points recovery pending retry', ['user_id' => $userId, 'exception' => $error]);
            // The source event was already committed. Retain it and back off rather than losing it.
            DB::transaction(function () use ($userId) {
                $row = DB::table('jetsgo_points_dirty')->where('user_id', $userId)->lockForUpdate()->first();
                if (!$row || $row->generation <= $row->processed_generation) return;
                $attempts = (int) $row->attempts + 1;
                DB::table('jetsgo_points_dirty')->where('user_id', $userId)->update([
                    'attempts' => $attempts, 'last_error' => 'Points reconciliation failed. Review application logs.',
                    'next_retry_at' => now('UTC')->addMinutes(min(360, 5 * (2 ** min($attempts - 1, 6)))), 'updated_at' => now('UTC'),
                ]);
            });
            return false;
        }
    }

    public function retryDue(): bool
    {
        $ok = true;
        $users = DB::table('jetsgo_points_dirty')->whereColumn('generation', '>', 'processed_generation')
            ->where(fn ($q) => $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now('UTC')))
            ->orderBy('updated_at')->limit(100)->pluck('user_id');
        foreach ($users as $id) if (!$this->process((int) $id)) $ok = false;
        return $ok;
    }

    public function exceptions()
    {
        if (!Schema::hasTable('jetsgo_points_dirty')) return collect();
        return DB::table('jetsgo_points_dirty')->whereColumn('generation', '>', 'processed_generation')
            ->orderByDesc('attempts')->orderBy('updated_at')->limit(100)->get();
    }
}
