<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Services\Tokens;
use App\Domain\Exceptions\Failure;

final readonly class SessionIssuer
{
    public function __construct(private Sessions $sessions, private Tokens $tokens) {}

    public function start(int $userId): array
    {
        $id = bin2hex(random_bytes(16));
        $refresh = bin2hex(random_bytes(32));
        $this->sessions->create($userId, $id, hash('sha256', $refresh), time() + 30 * 86400);

        return $this->pair($userId, $id, $refresh);
    }

    public function renew(string $old): array
    {
        $new = bin2hex(random_bytes(32));
        $row =
            $this->sessions->rotate(hash('sha256', $old), hash('sha256', $new)) ??
            throw new Failure('invalid_token');

        return $this->pair($row['user_id'], $row['id'], $new);
    }

    private function pair(int $userId, string $id, string $refresh): array
    {
        return [
            'access_token' => $this->tokens->sign($userId, $id),
            'token_type' => 'Bearer',
            'expires_in' => 900,
            'refresh_token' => $refresh,
        ];
    }
}
