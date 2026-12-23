<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Sessions;

final readonly class LogoutUserUseCase
{
    public function __construct(private Sessions $sessions) {}

    public function execute(Actor $actor, bool $all): void
    {
        $this->sessions->revoke($actor->user->id, $all ? null : $actor->session);
    }
}
