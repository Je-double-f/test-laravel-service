<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Transaction;
use App\Application\Services\OneTimeCodes;
use App\Domain\Exceptions\Failure;

final readonly class BindTelegramUseCase
{
    public function __construct(
        private OneTimeCodes $oneTimeCodes,
        private Users $users,
        private Transaction $transaction,
    ) {}

    public function execute(int $telegramId, string $code): array
    {
        return $this->transaction->run(function () use ($telegramId, $code) {
            $id = $this->oneTimeCodes->consume('link', $code);
            $user = $this->users->byId($id, true);
            $user->requireActive();
            if ($user->telegramId !== null) {
                throw new Failure('already_bound');
            }
            $this->users->bind($id, $telegramId);

            return $this->users->byId($id)->profile();
        });
    }
}
