<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Dto\LogFilter;
use App\Application\Interfaces\Repositories\Logs;
use App\Domain\Entities\Event;
use App\Domain\Enums\Level;
use App\Domain\Exceptions\Failure;
use Illuminate\Support\Facades\DB;

final class LogRepository implements Logs
{
    public function record(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $now = time();
            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO events(fingerprint,severity,source,code,trace,window_start)
                VALUES (?,?,?,?,?,?)
                ON CONFLICT (fingerprint) DO UPDATE SET
                 last_seen_at=greatest(events.last_seen_at,now()),
                 occurrences_count=events.occurrences_count+1,
                 window_start=CASE WHEN events.window_start+300<=excluded.window_start
                                 THEN excluded.window_start ELSE events.window_start END,
                 hits=CASE WHEN events.window_start+300<=excluded.window_start
                            THEN 1 ELSE events.hits+1 END
                RETURNING id,window_start,hits
                SQL,
                [
                    $event->key(),
                    $event->level->value,
                    $event->source,
                    $event->code,
                    json_encode($event->trace, JSON_THROW_ON_ERROR),
                    $now,
                ],
            );
            DB::statement(
                "INSERT INTO event_counts(event_id,minute) VALUES (?,date_trunc('minute',now()))
 ON CONFLICT(event_id,minute) DO UPDATE SET amount=event_counts.amount+1",
                [$row->id],
            );
            if (!$event->notify()) {
                return;
            }
            $first = $row->hits === 1;
            DB::statement(
                <<<'SQL'
                INSERT INTO deliveries(event_id,user_id,chat_id,window_start,kind,amount,due_at)
                SELECT ?,id,telegram_id,?,?,?,? FROM users WHERE status='ACTIVE' AND telegram_id IS NOT NULL
                ON CONFLICT(event_id,user_id,window_start,kind) DO UPDATE SET amount=excluded.amount
                SQL,
                [
                    $row->id,
                    $row->window_start,
                    $first ? 'first' : 'summary',
                    $row->hits,
                    $row->window_start + ($first ? 0 : 300),
                ],
            );
        }, 3);
    }

    private function view(object $item, bool $details = false): array
    {
        $data = (array) $item;
        $data['level'] = Level::from($item->severity)->name;
        unset(
            $data['severity'],
            $data['fingerprint'],
            $data['window_start'],
            $data['hits'],
            $data['trace'],
        );
        if ($details) {
            $data['trace'] = json_decode($item->trace, true, flags: JSON_THROW_ON_ERROR);
        }

        return $data;
    }

    public function page(LogFilter $filter): array
    {
        $query = DB::table('events')->select([
            'id',
            'severity',
            'source',
            'code',
            'first_seen_at',
            'last_seen_at',
            'occurrences_count',
        ]);
        if ($filter->errors) {
            $query->where('severity', '>=', Level::ERROR->value);
        }
        if ($filter->level) {
            $query->where('severity', $filter->level->value);
        }
        if ($filter->source) {
            $query->where('source', $filter->source);
        }

        return $query
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->forPage($filter->page, $filter->size)
            ->get()
            ->map(fn ($e) => $this->view($e))
            ->all();
    }

    public function details(int $id): array
    {
        return $this->view(DB::table('events')->find($id) ?? throw new Failure('not_found'), true);
    }

    public function stats(int $hours): array
    {
        $counts = array_fill_keys(Level::names(), 0);
        $unique = 0;
        $outages = 0;
        $rows = DB::select(
            <<<'SQL'
            SELECT severity, sum(amount)::bigint AS n, count(DISTINCT e.id)::int AS unique_count,
            coalesce(sum(amount) FILTER (WHERE code='backend_unavailable'),0)::bigint AS outages
            FROM event_counts c JOIN events e ON c.event_id=e.id
            WHERE minute>date_trunc('minute',now()) - make_interval(hours=>cast(? as integer))
            GROUP BY severity
            SQL,
            [$hours],
        );
        foreach ($rows as $r) {
            $counts[Level::from($r->severity)->name] = $r->n;
            if ($r->severity >= 400) {
                $unique += $r->unique_count;
            }
            $outages += $r->outages;
        }

        return [
            'hours' => $hours,
            'total' => array_sum($counts),
            'levels' => $counts,
            'unique_errors' => $unique,
            'outages' => $outages,
        ];
    }

    public function purge(array $retention): void
    {
        DB::transaction(function () use ($retention) {
            foreach ($retention as $level => $days) {
                $cutoff = now()->subDays($days)->startOfMinute();
                DB::delete(
                    'DELETE FROM event_counts c USING events e WHERE c.event_id=e.id AND e.severity=? AND c.minute<?',
                    [$level, $cutoff],
                );
                DB::table('events')
                    ->where('severity', $level)
                    ->where('last_seen_at', '<', $cutoff)
                    ->delete();
            }
            DB::statement('UPDATE events e SET occurrences_count=c.n,first_seen_at=greatest(e.first_seen_at,c.t) FROM
 (SELECT event_id,sum(amount)::bigint n,min(minute) t FROM event_counts GROUP BY event_id) c WHERE e.id=c.event_id AND c.n<e.occurrences_count');
            foreach (['auth_sessions', 'one_time_codes'] as $table) {
                DB::table($table)->where('expires_at', '<=', time())->delete();
            }
            DB::table('deliveries')
                ->where('due_at', '<', time() - 86400 * 7)
                ->whereNotNull('outcome')
                ->delete();
        });
    }
}
