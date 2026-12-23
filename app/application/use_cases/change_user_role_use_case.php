<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Transaction;
use App\Domain\Enums\Role;
use App\Domain\Exceptions\Failure;

final readonly class ChangeUserRoleUseCase
{
    public function __construct(
        private Users $users,
        private Sessions $sessions,
        private Transaction $transaction,
    ) {}

    public function execute(Actor $actor, int $id, Role $role): array
    {
        return $this->transaction->run(function () use ($actor, $id, $role) {
            $this->users->byId($actor->user->id, true)->requireSuper();
            if ($actor->user->id === $id) {
                throw new Failure('protected_account');
            }
            $target = $this->users->byId($id, true);
            $target->requireActive();
            $this->users->changeRole($id, $role);
            $this->sessions->revoke($id);
            $this->sessions->clearCodes($id);

            return $this->users->byId($id)->profile();
        });
    }
}
