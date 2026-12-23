<?php

declare(strict_types=1);

namespace App\Application\Dto;

use App\Domain\Enums\Level;

final readonly class LogFilter
{
    public function __construct(
        public bool $errors = false,
        public ?Level $level = null,
        public ?string $source = null,
        public int $page = 1,
        public int $size = 10,
    ) {}
}
