<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Logs;
use App\Domain\Entities\Event;

final readonly class RecordLogUseCase
{
    public function __construct(private Logs $logs) {}

    public function execute(Event $event): void
    {
        $this->logs->record($event);
    }
}
