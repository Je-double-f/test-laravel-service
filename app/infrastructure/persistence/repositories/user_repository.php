<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Interfaces\Repositories\Users;
use App\Domain\Entities\User;
use App\Domain\Enums\Role;
use App\Domain\Enums\Status;
use App\Domain\Exceptions\Failure;
use App\Infrastructure\Persistence\Mappers\UserMapper;
use App\Infrastructure\Persistence\Models\UserModel;
use Illuminate\Database\UniqueConstraintViolationException;

final class UserRepository implements Users
{
    public function create(string $email, string $hash, Role $role, Status $status): User
    {
        try {
            return UserMapper::map(
                UserModel::create([
                    'email' => $email,
                    'password_hash' => $hash,
                    'role' => $role->value,
                    'status' => $status->value,
                ]),
            );
        } catch (UniqueConstraintViolationException) {
            throw new Failure('email_taken');
        }
    }

    public function byEmail(string $email, bool $lock = false): ?User
    {
        $m = UserModel::where('email', $email)->when($lock, fn ($q) => $q->lockForUpdate())->first();

        return $m ? UserMapper::map($m) : null;
    }

    public function byId(int $id, bool $lock = false): User
    {
        return UserMapper::map(
            UserModel::whereKey($id)->when($lock, fn ($q) => $q->lockForUpdate())->first() ??
                throw new Failure('not_found'),
        );
    }

    public function byTelegram(int $id): User
    {
        return UserMapper::map(
            UserModel::where('telegram_id', $id)->first() ?? throw new Failure('not_linked'),
        );
    }

    public function page(int $page): array
    {
        return UserModel::orderByDesc('id')
            ->forPage($page, 10)
            ->get()
            ->map(fn ($m) => UserMapper::map($m)->profile())
            ->all();
    }

    public function changeStatus(int $id, Status $status): void
    {
        UserModel::whereKey($id)->update(['status' => $status->value]);
    }

    public function changeRole(int $id, Role $role): void
    {
        UserModel::whereKey($id)->update(['role' => $role->value]);
    }

    public function bind(int $id, ?int $telegramId): void
    {
        try {
            UserModel::whereKey($id)->update(['telegram_id' => $telegramId]);
        } catch (UniqueConstraintViolationException) {
            throw new Failure('already_bound');
        }
    }

    public function changePassword(int $id, string $hash): void
    {
        UserModel::whereKey($id)->update(['password_hash' => $hash]);
    }

    public function recipients(): array
    {
        return UserModel::where('status', 'ACTIVE')
            ->whereNotNull('telegram_id')
            ->pluck('telegram_id')
            ->all();
    }
}
