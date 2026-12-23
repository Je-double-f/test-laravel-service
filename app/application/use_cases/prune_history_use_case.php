<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Logs;
use App\Domain\Enums\Level;

final readonly class PruneHistoryUseCase
{
    public function __construct(private Logs $logs) {}

    public function execute(): void
    {
        $days = [];
        foreach (Level::cases() as $level) {
            $days[$level->value] = $level->days();
        }
        $this->logs->purge($days);
    }
}
