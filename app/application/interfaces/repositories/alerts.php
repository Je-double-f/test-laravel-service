<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories;

interface Alerts
{
    public function cancelFor(int $userId): void;

    public function claim(): array;

    public function acknowledge(int $id, string $lease, bool $permanentFailure): void;
}
