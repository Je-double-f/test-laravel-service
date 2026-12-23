<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Repositories\Alerts;

final readonly class ClaimAlertsUseCase
{
    public function __construct(private Alerts $alerts) {}

    public function execute(): array
    {
        return $this->alerts->claim();
    }
}
