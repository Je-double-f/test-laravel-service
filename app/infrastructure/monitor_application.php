<?php

declare(strict_types=1);

namespace App\Infrastructure;

use Illuminate\Foundation\Application;

// Lowercase filenames are loaded by Composer classmap.
final class MonitorApplication extends Application
{
    public function getNamespace()
    {
        return 'App\\';
    }
}
