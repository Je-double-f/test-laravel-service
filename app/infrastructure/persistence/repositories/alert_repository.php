<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Interfaces\Repositories\Alerts;
use App\Domain\Enums\Level;
use App\Domain\Exceptions\Failure;
use Illuminate\Support\Facades\DB;

final class AlertRepository implements Alerts
{
    public function cancelFor(int $userId): void
    {
        DB::table('deliveries')
            ->where('user_id', $userId)
            ->whereNull('outcome')
            ->update(['outcome' => 'cancelled']);
    }

    public function claim(): array
    {
        return DB::transaction(function () {
            $now = time();
            $rows = DB::select(
                <<<'SQL'
                SELECT d.id,d.event_id,d.chat_id,d.kind,d.amount,e.severity,e.source,e.code,e.last_seen_at
                FROM deliveries d JOIN users u ON u.id=d.user_id JOIN events e ON d.event_id=e.id
                WHERE d.outcome IS NULL AND d.due_at<=? AND d.leased_until<=?
                AND u.status='ACTIVE' AND u.telegram_id=d.chat_id
                ORDER BY d.due_at,d.id LIMIT 5 FOR UPDATE OF d SKIP LOCKED
                SQL
                ,
                [$now, $now],
            );
            $result = [];
            foreach ($rows as $row) {
                $lease = bin2hex(random_bytes(16));
                DB::table('deliveries')
                    ->where('id', $row->id)
                    ->update(['lease' => $lease, 'leased_until' => $now + 120]);
                $row->lease = $lease;
                $row->level = Level::from($row->severity)->name;
                unset($row->severity);
                $result[] = (array) $row;
            }

            return $result;
        });
    }

    public function acknowledge(int $id, string $lease, bool $permanentFailure): void
    {
        $changed = DB::table('deliveries')
            ->where(['id' => $id, 'lease' => $lease])
            ->whereNull('outcome')
            ->update(['outcome' => $permanentFailure ? 'failed' : 'sent']);
        if (!$changed) {
            throw new Failure('stale_lease');
        }
    }
}
