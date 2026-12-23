<?php

declare(strict_types=1);

namespace App\Delivery\Http\Controllers\V1;

use App\Application\UseCases\ChangeUserRoleUseCase;
use App\Application\UseCases\ChangeUserStatusUseCase;
use App\Application\UseCases\ListUsersUseCase;
use App\Domain\Enums\Role;
use App\Domain\Enums\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class UserController
{
    public function me(Request $r): array
    {
        return ['data' => $r->attributes->get('actor')->user->profile()];
    }

    public function index(Request $r, ListUsersUseCase $use): array
    {
        $r->validate(['page' => 'sometimes|integer|min:1|max:100000']);

        return ['data' => $use->execute($r->attributes->get('actor'), $r->integer('page', 1))];
    }

    public function status(Request $r, int $id, ChangeUserStatusUseCase $use): array
    {
        $v = $r->validate(['status' => 'required|in:ACTIVE,BLOCKED']);
        $data = $use->execute($r->attributes->get('actor'), $id, Status::from($v['status']));
        Log::notice('status_changed');

        return ['data' => $data];
    }

    public function role(Request $r, int $id, ChangeUserRoleUseCase $use): array
    {
        $v = $r->validate(['role' => 'required|in:ADMIN,SUPER_ADMIN']);
        $data = $use->execute($r->attributes->get('actor'), $id, Role::from($v['role']));
        Log::notice('role_changed');

        return ['data' => $data];
    }
}
