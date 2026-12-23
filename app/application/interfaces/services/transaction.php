<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

interface Transaction
{
    public function run(callable $operation): mixed;
}
