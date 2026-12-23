<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories;

interface Sessions
{
    public function create(int $userId, string $id, string $digest, int $expires): void;

    public function active(int $userId, string $sessionId): bool;

    public function rotate(string $oldDigest, string $newDigest): ?array;

    public function revoke(int $userId, ?string $sessionId = null): void;

    public function issueCode(int $userId, string $purpose, string $digest, int $expires): void;

    public function consumeCode(string $purpose, string $digest): int;

    public function clearCodes(int $userId): void;
}
