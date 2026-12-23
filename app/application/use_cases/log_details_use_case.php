<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Logs;

final readonly class LogDetailsUseCase
{
    public function __construct(private Logs $logs) {}

    public function execute(Actor $actor, int $id): array
    {
        $actor->user->requireActive();

        return $this->logs->details($id);
    }
}
