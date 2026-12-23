<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Users;

final readonly class AuthenticateTelegramUseCase
{
    public function __construct(private Users $users) {}

    public function execute(int $telegramId): Actor
    {
        $user = $this->users->byTelegram($telegramId);
        $user->requireActive();

        return new Actor($user);
    }
}
