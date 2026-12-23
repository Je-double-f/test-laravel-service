<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

interface HealthProbe
{
    public function checks(): array;
}
