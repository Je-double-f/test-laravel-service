<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Alerts;

final readonly class AcknowledgeAlertUseCase
{
    public function __construct(private Alerts $alerts) {}

    public function execute(int $id, string $lease, bool $failed): void
    {
        $this->alerts->acknowledge($id, $lease, $failed);
    }
}
