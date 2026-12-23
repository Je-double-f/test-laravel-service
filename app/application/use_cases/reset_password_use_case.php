<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Passwords;
use App\Application\Interfaces\Services\Transaction;
use App\Application\Services\OneTimeCodes;
use App\Domain\Exceptions\Failure;

final readonly class ResetPasswordUseCase
{
    public function __construct(
        private OneTimeCodes $oneTimeCodes,
        private Users $users,
        private Sessions $sessions,
        private Transaction $transaction,
        private Passwords $passwords,
    ) {}

    public function execute(string $code, string $password): void
    {
        $this->transaction->run(function () use ($code, $password) {
            $id = $this->oneTimeCodes->consume('reset', $code);
            $user = $this->users->byId($id, true);
            $user->requireActive();
            if (!$user->telegramId) {
                throw new Failure('invalid_code');
            }
            $this->users->changePassword($id, $this->passwords->hash($password));
            $this->sessions->revoke($id);
            $this->sessions->clearCodes($id);
        });
    }
}
