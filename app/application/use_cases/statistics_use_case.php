<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Interfaces\Repositories\Logs;

final readonly class StatisticsUseCase
{
    public function __construct(private Logs $logs) {}

    public function execute(Actor $actor, int $hours): array
    {
        $actor->user->requireActive();

        return $this->logs->stats($hours);
    }
}
