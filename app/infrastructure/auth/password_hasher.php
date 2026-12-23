<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Interfaces\Services\Passwords;

final class PasswordHasher implements Passwords
{
    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    public function valid(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
