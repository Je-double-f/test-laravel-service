<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Interfaces\Services\Transaction;
use Illuminate\Support\Facades\DB;

final class PostgresTransaction implements Transaction
{
    public function run(callable $operation): mixed
    {
        return DB::transaction($operation, 3);
    }
}
