<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use App\Application\Interfaces\Services\HealthProbe;
use Illuminate\Support\Facades\{DB, Redis};

final class DependencyProbe implements HealthProbe
{
    public function checks(): array
    {
        try {
            DB::select('SELECT 1');
            $db = true;
        } catch (\Throwable) {
            $db = false;
        }

        try {
            Redis::connection('cache')->ping();
            $redis = true;
        } catch (\Throwable) {
            $redis = false;
        }

        return ['postgres' => $db, 'redis' => $redis];
    }
}
