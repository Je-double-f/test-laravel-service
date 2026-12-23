<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Services\HealthProbe;

final readonly class CheckHealthUseCase
{
    public function __construct(private HealthProbe $healthProbe) {}

    public function execute(): array
    {
        $checks = $this->healthProbe->checks();

        return [
            'status' => !$checks['postgres'] ? 'DOWN' : ($checks['redis'] ? 'UP' : 'DEGRADED'),
            'checks' => $checks,
        ];
    }
}
