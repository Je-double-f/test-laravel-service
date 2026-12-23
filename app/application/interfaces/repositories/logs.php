<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories;

use App\Application\Dto\LogFilter;
use App\Domain\Entities\Event;

interface Logs
{
    public function record(Event $event): void;

    public function page(LogFilter $filter): array;

    public function details(int $id): array;

    public function stats(int $hours): array;

    public function purge(array $retention): void;
}
