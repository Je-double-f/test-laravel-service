<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\Role;
use App\Domain\Enums\Status;
use App\Domain\Exceptions\Failure;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $email,
        public Role $role,
        public Status $status,
        public ?int $telegramId,
        private string $passwordHash,
    ) {}

    public function hash(): string
    {
        return $this->passwordHash;
    }

    public function requireActive(): void
    {
        if ($this->status !== Status::Active) {
            throw new Failure('account_inactive');
        }
    }

    public function requireSuper(): void
    {
        $this->requireActive();
        if ($this->role !== Role::Super) {
            throw new Failure('forbidden');
        }
    }

    public function checkChangeBy(self $actor): void
    {
        $actor->requireSuper();
        if ($this->role === Role::Super) {
            throw new Failure('protected_account');
        }
    }

    public function profile(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'role' => $this->role->value,
            'status' => $this->status->value,
            'telegram_linked' => $this->telegramId !== null,
        ];
    }
}
