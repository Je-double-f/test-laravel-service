<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Alerts;
use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Transaction;
use App\Domain\Enums\Status;
use App\Domain\Exceptions\Failure;

final readonly class ChangeUserStatusUseCase
{
    public function __construct(
        private Alerts $alerts,
        private Users $users,
        private Sessions $sessions,
        private Transaction $transaction,
    ) {}

    public function execute(Actor $actor, int $id, Status $status): array
    {
        return $this->transaction->run(function () use ($actor, $id, $status) {
            $this->users->byId($actor->user->id, true)->requireSuper();
            $target = $this->users->byId($id, true);
            $target->checkChangeBy($actor->user);
            if ($status === Status::Pending) {
                throw new Failure('invalid_status');
            }
            $this->users->changeStatus($id, $status);
            if ($status === Status::Blocked) {
                $this->sessions->revoke($id);
                $this->alerts->cancelFor($id);
                $this->sessions->clearCodes($id);
            }

            return $this->users->byId($id)->profile();
        });
    }
}
