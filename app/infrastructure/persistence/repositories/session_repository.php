<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Interfaces\Repositories\Sessions;
use App\Domain\Exceptions\Failure;
use Illuminate\Support\Facades\DB;

final class SessionRepository implements Sessions
{
    public function create(int $userId, string $id, string $digest, int $expires): void
    {
        DB::table('auth_sessions')->insert([
            'user_id' => $userId,
            'id' => $id,
            'digest' => $digest,
            'expires_at' => $expires,
        ]);
    }

    public function active(int $userId, string $sessionId): bool
    {
        return DB::table('auth_sessions')
            ->where(['user_id' => $userId, 'id' => $sessionId])
            ->where('expires_at', '>', time())
            ->exists();
    }

    public function rotate(string $oldDigest, string $newDigest): ?array
    {
        $row = DB::selectOne(
            "UPDATE auth_sessions s SET digest=? FROM users u
 WHERE s.digest=? AND s.expires_at>? AND s.user_id=u.id AND u.status='ACTIVE' RETURNING s.user_id,s.id",
            [$newDigest, $oldDigest, time()],
        );

        return $row ? (array) $row : null;
    }

    public function revoke(int $userId, ?string $sessionId = null): void
    {
        DB::table('auth_sessions')
            ->where('user_id', $userId)
            ->when($sessionId, fn ($q) => $q->where('id', $sessionId))
            ->delete();
    }

    public function issueCode(int $userId, string $purpose, string $digest, int $expires): void
    {
        DB::table('one_time_codes')->upsert(
            [
                [
                    'user_id' => $userId,
                    'purpose' => $purpose,
                    'digest' => $digest,
                    'expires_at' => $expires,
                ],
            ],
            ['user_id', 'purpose'],
            ['digest', 'expires_at'],
        );
    }

    public function consumeCode(string $purpose, string $digest): int
    {
        $row = DB::selectOne(
            'DELETE FROM one_time_codes WHERE purpose=? AND digest=? AND expires_at>? RETURNING user_id',
            [$purpose, $digest, time()],
        );

        return $row->user_id ?? throw new Failure('invalid_code');
    }

    public function clearCodes(int $userId): void
    {
        DB::table('one_time_codes')->where('user_id', $userId)->delete();
    }
}
