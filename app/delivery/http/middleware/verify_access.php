<?php

declare(strict_types=1);

namespace App\Delivery\Http\Middleware;

use App\Application\UseCases\AuthenticateUseCase;
use Illuminate\Http\Request;

final class VerifyAccess
{
    public function handle(Request $request, \Closure $next): mixed
    {
        $actor = app(AuthenticateUseCase::class)->execute((string) $request->bearerToken());
        $request->attributes->set('actor', $actor);

        return $next($request);
    }
}
