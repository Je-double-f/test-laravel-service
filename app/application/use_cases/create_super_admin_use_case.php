<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Credentials;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Passwords;
use App\Domain\Enums\Role;
use App\Domain\Enums\Status;

final readonly class CreateSuperAdminUseCase
{
    public function __construct(private Users $users, private Passwords $passwords) {}

    public function execute(Credentials $input): array
    {
        return $this->users
            ->create(
                $input->email,
                $this->passwords->hash($input->password),
                Role::Super,
                Status::Active,
            )
            ->profile();
    }
}
