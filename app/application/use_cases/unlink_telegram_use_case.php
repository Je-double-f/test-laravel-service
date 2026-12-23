<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Alerts;
use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Passwords;
use App\Application\Interfaces\Services\Transaction;
use App\Domain\Exceptions\Failure;

final readonly class UnlinkTelegramUseCase
{
    public function __construct(
        private Alerts $alerts,
        private Sessions $sessions,
        private Users $users,
        private Transaction $transaction,
        private Passwords $passwords,
    ) {}

    public function execute(Actor $actor, string $password): void
    {
        $this->transaction->run(function () use ($actor, $password) {
            $user = $this->users->byId($actor->user->id, true);
            if (!$this->passwords->valid($password, $user->hash())) {
                throw new Failure('invalid_credentials');
            }
            $this->users->bind($user->id, null);
            $this->alerts->cancelFor($user->id);
            $this->sessions->clearCodes($user->id);
        });
    }
}
