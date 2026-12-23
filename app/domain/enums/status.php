<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum Status: string
{
    case Pending = 'PENDING';
    case Active = 'ACTIVE';
    case Blocked = 'BLOCKED';
}
