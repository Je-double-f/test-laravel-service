<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\Level;
use App\Domain\Exceptions\Failure;

final readonly class Event
{
    public const BOT_CODES = [
        'poll_failed',
        'delivery_failed',
        'api_failed',
        'backend_unavailable',
        'backend_recovered',
        'worker_failed',
    ];
    public array $trace;
    public string $code;

    public function __construct(
        public Level $level,
        string $code,
        public string $source = 'laravel',
        array $trace = [],
    ) {
        if (
            !in_array($source, ['laravel', 'bot'], true) ||
            !preg_match('/^[a-z][a-z0-9_]{1,79}$/D', $code)
        ) {
            throw new Failure('invalid_event');
        }
        if ($source === 'bot' && !in_array($code, self::BOT_CODES, true)) {
            throw new Failure('invalid_event');
        }
        $this->code = $code;
        $frames = [];
        foreach (array_slice($trace, 0, 18) as $frame) {
            $file = basename((string) ($frame['file'] ?? ''));
            if (!preg_match('/^[a-zA-Z0-9_.-]{1,120}\.(php|go)$/D', $file)) {
                continue;
            }
            $fn = (string) ($frame['function'] ?? '');
            $frames[] = [
                'file' => $file,
                'line' => max(0, (int) ($frame['line'] ?? 0)),
                'function' => preg_match('/^[a-zA-Z0-9_.:]{1,100}$/D', $fn) ? $fn : '',
            ];
        }
        $this->trace = $frames;
    }

    public function key(): string
    {
        return hash(
            'sha256',
            json_encode(
                [$this->level->value, $this->source, $this->code, $this->trace[0] ?? null],
                JSON_THROW_ON_ERROR,
            ),
        );
    }

    // A Telegram delivery failure must not generate an infinite chain of alerts.
    public function notify(): bool
    {
        return $this->level->alerts() &&
            !(
                $this->source === 'bot' &&
                in_array($this->code, ['delivery_failed', 'backend_unavailable'], true)
            );
    }
}
