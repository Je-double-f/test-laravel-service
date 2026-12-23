<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Dto\LogFilter;
use App\Application\Interfaces\Repositories\Logs;

final readonly class ListLogsUseCase
{
    public function __construct(private Logs $logs) {}

    public function execute(Actor $actor, LogFilter $filter): array
    {
        $actor->user->requireActive();

        return $this->logs->page($filter);
    }
}
