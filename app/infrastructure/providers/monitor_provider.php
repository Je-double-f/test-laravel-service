<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Interfaces\Repositories\Alerts;
use App\Application\Interfaces\Repositories\Logs;
use App\Application\Interfaces\Repositories\Sessions;
use App\Application\Interfaces\Repositories\Users;
use App\Application\Interfaces\Services\HealthProbe;
use App\Application\Interfaces\Services\Passwords;
use App\Application\Interfaces\Services\Tokens;
use App\Application\Interfaces\Services\Transaction;
use App\Infrastructure\Auth\JwtProvider;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Cache\DependencyProbe;
use App\Infrastructure\Logging\SafeRecorder;
use App\Infrastructure\Persistence\PostgresTransaction;
use App\Infrastructure\Persistence\Repositories\AlertRepository;
use App\Infrastructure\Persistence\Repositories\LogRepository;
use App\Infrastructure\Persistence\Repositories\SessionRepository;
use App\Infrastructure\Persistence\Repositories\UserRepository;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class MonitorProvider extends ServiceProvider
{
    public $bindings = [
        Users::class => UserRepository::class,
        Sessions::class => SessionRepository::class,

        Logs::class => LogRepository::class,
        Alerts::class => AlertRepository::class,

        Transaction::class => PostgresTransaction::class,
        Passwords::class => PasswordHasher::class,

        Tokens::class => JwtProvider::class,
        HealthProbe::class => DependencyProbe::class,
    ];

    public function boot(): void
    {
        Event::listen(
            MessageLogged::class,
            fn (MessageLogged $log) => app(SafeRecorder::class)->logged($log),
        );
    }
}
