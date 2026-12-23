<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\Tokens;
use App\Domain\Exceptions\Failure;

final readonly class AuthenticateUseCase
{
    public function __construct(
        private Users $users,
        private Tokens $tokens,
        private Sessions $sessions,
    ) {}

    public function execute(string $jwt): Actor
    {
        [$id, $session] = $this->tokens->verify($jwt);
        if (!$this->sessions->active($id, $session)) {
            throw new Failure('invalid_token');
        }
        $user = $this->users->byId($id);
        $user->requireActive();

        return new Actor($user, $session);
    }
}
