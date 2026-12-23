<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Interfaces\Services\Tokens;
use App\Domain\Exceptions\Failure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class JwtProvider implements Tokens
{
    private function secret(): string
    {
        $key = (string) config('monitor.jwt');
        if (strlen($key) < 32) {
            throw new \LogicException('JWT_SECRET is missing or too short');
        }

        return $key;
    }

    public function sign(int $userId, string $sessionId): string
    {
        $now = time();

        return JWT::encode(
            [
                'iss' => 'monitor',
                'aud' => 'monitor-api',
                'sub' => (string) $userId,
                'sid' => $sessionId,
                'iat' => $now,
                'nbf' => $now,
                'exp' => $now + 900,
                'jti' => bin2hex(random_bytes(16)),
            ],
            $this->secret(),
            'HS256',
        );
    }

    public function verify(string $access): array
    {
        $key = new Key($this->secret(), 'HS256');

        try {
            $claims = JWT::decode($access, $key);
        } catch (\Throwable) {
            throw new Failure('invalid_token');
        }
        if (
            ($claims->iss ?? null) !== 'monitor' ||
            ($claims->aud ?? null) !== 'monitor-api' ||
            !isset($claims->exp, $claims->sub, $claims->sid) ||
            !ctype_digit((string) $claims->sub) ||
            !is_string($claims->sid)
        ) {
            throw new Failure('invalid_token');
        }

        return [(int) $claims->sub, $claims->sid];
    }
}
