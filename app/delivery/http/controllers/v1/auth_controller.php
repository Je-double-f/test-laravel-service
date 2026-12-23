<?php

declare(strict_types=1);

namespace App\Delivery\Http\Controllers\V1;

use App\Application\Dto\Credentials;
use App\Application\UseCases\GenerateLinkUseCase;
use App\Application\UseCases\LoginUserUseCase;
use App\Application\UseCases\LogoutUserUseCase;
use App\Application\UseCases\RefreshSessionUseCase;
use App\Application\UseCases\RegisterUserUseCase;
use App\Application\UseCases\ResetPasswordUseCase;
use App\Application\UseCases\UnlinkTelegramUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class AuthController
{
    public function register(Request $r, RegisterUserUseCase $register): JsonResponse
    {
        $v = $r->validate([
            'email' => 'required|email:rfc|max:254',
            'password' => 'required|string|min:12|max:128|confirmed',
        ]);
        $data = $register->execute(new Credentials($v['email'], $v['password']));
        Log::info('registration_pending');

        return response()->json(['data' => $data], 201);
    }

    public function login(Request $r, LoginUserUseCase $login): array
    {
        $v = $r->validate([
            'email' => 'required|email:rfc|max:254',
            'password' => 'required|string|max:128',
        ]);
        $data = $login->execute(new Credentials($v['email'], $v['password']));
        Log::info('login_ok');

        return ['data' => $data];
    }

    public function refresh(Request $r, RefreshSessionUseCase $use): array
    {
        return [
            'data' => $use->execute(
                $r->validate(['refresh_token' => 'required|string|size:64'])['refresh_token'],
            ),
        ];
    }

    public function logout(Request $r, LogoutUserUseCase $use): array
    {
        $r->validate(['all' => 'sometimes|boolean']);
        $use->execute($r->attributes->get('actor'), $r->boolean('all'));
        Log::info('logout_ok');

        return ['data' => true];
    }

    public function link(Request $r, GenerateLinkUseCase $use): array
    {
        return ['data' => ['code' => $use->execute($r->attributes->get('actor')), 'expires_in' => 300]];
    }

    public function unlink(Request $r, UnlinkTelegramUseCase $use): array
    {
        $use->execute(
            $r->attributes->get('actor'),
            $r->validate(['password' => 'required|string|max:128'])['password'],
        );
        Log::notice('telegram_unlinked');

        return ['data' => true];
    }

    public function reset(Request $r, ResetPasswordUseCase $use): array
    {
        $v = $r->validate([
            'code' => 'required|string|size:32',
            'password' => 'required|string|min:12|max:128|confirmed',
        ]);
        $use->execute($v['code'], $v['password']);
        Log::notice('password_reset');

        return ['data' => true];
    }
}
