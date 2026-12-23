<?php

declare(strict_types=1);

namespace App\Application\Dto;

use App\Domain\Entities\User;

final readonly class Actor
{
    public function __construct(public User $user, public ?string $session = null) {}
}
