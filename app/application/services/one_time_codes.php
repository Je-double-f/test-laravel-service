<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Application\Interfaces\Repositories\Sessions;

final readonly class OneTimeCodes
{
    public function __construct(private Sessions $sessions) {}

    public function issue(int $id, string $purpose): string
    {
        $code = bin2hex(random_bytes(16));
        $this->sessions->issueCode($id, $purpose, hash('sha256', $code), time() + 300);

        return $code;
    }

    public function consume(string $purpose, string $code): int
    {
        return $this->sessions->consumeCode($purpose, hash('sha256', $code));
    }
}
