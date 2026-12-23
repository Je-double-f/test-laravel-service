<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Credentials;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Passwords;
use App\Application\Interfaces\Services\Transaction;
use App\Application\Services\SessionIssuer;
use App\Domain\Exceptions\Failure;

final readonly class LoginUserUseCase
{
    public function __construct(
        private Users $users,
        private Passwords $passwords,
        private SessionIssuer $sessionIssuer,
        private Transaction $transaction,
    ) {}

    public function execute(Credentials $input): array
    {
        return $this->transaction->run(function () use ($input) {
            $user = $this->users->byEmail($input->email, true);
            if (!$user || !$this->passwords->valid($input->password, $user->hash())) {
                throw new Failure('invalid_credentials');
            }
            $user->requireActive();

            return $this->sessionIssuer->start($user->id);
        });
    }
}
