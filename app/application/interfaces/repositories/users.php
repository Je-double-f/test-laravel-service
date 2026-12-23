<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories;

use App\Domain\Entities\User;
use App\Domain\Enums\Role;
use App\Domain\Enums\Status;

interface Users
{
    public function create(string $email, string $hash, Role $role, Status $status): User;

    public function byEmail(string $email, bool $lock = false): ?User;

    public function byId(int $id, bool $lock = false): User;

    public function byTelegram(int $id): User;

    public function page(int $page): array;

    public function changeStatus(int $id, Status $status): void;

    public function changeRole(int $id, Role $role): void;

    public function bind(int $id, ?int $telegramId): void;

    public function changePassword(int $id, string $hash): void;

    public function recipients(): array;
}
