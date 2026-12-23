<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use App\Application\UseCases\RecordLogUseCase;
use App\Domain\Entities\Event;
use App\Domain\Enums\Level;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;

final class SafeRecorder
{
    private static bool $busy = false;

    public function logged(MessageLogged $record): void
    {
        $level = strtoupper($record->level);
        if (!in_array($level, Level::names(), true)) {
            return;
        }
        // Never inspect arbitrary messages or context. Only known codes can leave the process.
        $code = match ($record->message) {
            'login_ok',
            'logout_ok',
            'registration_pending',
            'status_changed',
            'role_changed',
            'password_reset',
            'telegram_linked',
            'telegram_unlinked'
                => $record->message,
            default => 'application_log',
        };
        $trace = array_values(
            array_filter(
                debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 40),
                static fn (array $f) => isset($f['file']) &&
                    !str_contains($f['file'], '/vendor/') &&
                    basename($f['file']) !== 'monitor_provider.php',
            ),
        );
        $this->safe(new Event(constant(Level::class . '::' . $level), $code, 'laravel', $trace));
    }

    public function exception(\Throwable $e): void
    {
        $code = match (true) {
            $e instanceof QueryException => 'database_error',
            $e instanceof \TypeError => 'type_error',
            $e instanceof \Error => 'runtime_error',
            default => 'unhandled_exception',
        };
        $trace = [['file' => $e->getFile(), 'line' => $e->getLine()], ...$e->getTrace()];
        $this->safe(new Event(Level::ERROR, $code, 'laravel', $trace));
    }

    private function safe(Event $event): void
    {
        if (self::$busy) {
            return;
        }
        self::$busy = true;

        try {
            app(RecordLogUseCase::class)->execute($event);
        } catch (\Throwable) {
            error_log('monitor: storage unavailable, event not persisted');
        } finally {
            self::$busy = false;
        }
    }
}
