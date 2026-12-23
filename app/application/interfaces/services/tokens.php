<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

interface Tokens
{
    public function sign(int $userId, string $sessionId): string;

    public function verify(string $access): array;
}
