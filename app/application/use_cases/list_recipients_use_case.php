<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Users;

final readonly class ListRecipientsUseCase
{
    public function __construct(private Users $users) {}

    public function execute(): array
    {
        return $this->users->recipients();
    }
}
