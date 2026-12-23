<?php

declare(strict_types=1);

namespace App\Delivery\Http\Middleware;

use App\Application\UseCases\AuthenticateTelegramUseCase;
use App\Domain\Exceptions\Failure;
use Illuminate\Http\Request;

final class VerifyBot
{
    public function handle(Request $request, \Closure $next, string $scope = 'service'): mixed
    {
        $key = (string) config('monitor.bot');
        if (strlen($key) < 32 || !hash_equals($key, (string) $request->bearerToken())) {
            throw new Failure('invalid_token');
        }
        if ($scope === 'actor') {
            $id = filter_var($request->header('X-Telegram-Id'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if (!$id) {
                throw new Failure('not_linked');
            }
            $request->attributes->set('actor', app(AuthenticateTelegramUseCase::class)->execute($id));
        }

        return $next($request);
    }
}
