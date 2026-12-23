<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

interface Passwords
{
    public function hash(string $password): string;

    public function valid(string $password, string $hash): bool;
}
