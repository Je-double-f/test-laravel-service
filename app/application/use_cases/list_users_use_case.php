<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Users;

final readonly class ListUsersUseCase
{
    public function __construct(private Users $users) {}

    public function execute(Actor $actor, int $page): array
    {
        $actor->user->requireSuper();

        return $this->users->page($page);
    }
}
