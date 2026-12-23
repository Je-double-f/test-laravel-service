<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum Level: int
{
    case DEBUG = 100;
    case INFO = 200;
    case NOTICE = 250;
    case WARNING = 300;
    case ERROR = 400;
    case CRITICAL = 500;
    case ALERT = 550;
    case EMERGENCY = 600;

    public function alerts(): bool
    {
        return $this->value >= 400;
    }

    public function days(): int
    {
        return match ($this) {
            self::DEBUG => 3,
            self::INFO, self::NOTICE => 7,
            self::WARNING => 14,
            self::ERROR => 30,
            default => 90,
        };
    }

    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }
}
