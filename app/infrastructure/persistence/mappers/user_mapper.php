<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Mappers;

use App\Domain\Entities\User;
use App\Domain\Enums\Role;
use App\Domain\Enums\Status;
use App\Infrastructure\Persistence\Models\UserModel;

final class UserMapper
{
    public static function map(UserModel $m): User
    {
        return new User(
            $m->id,
            $m->email,
            Role::from($m->role),
            Status::from($m->status),
            $m->telegram_id,
            $m->password_hash,
        );
    }
}
