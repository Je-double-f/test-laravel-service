<?php

declare(strict_types=1);
use App\Domain\Exceptions\Failure;
use App\Infrastructure\Logging\SafeRecorder;
use App\Infrastructure\MonitorApplication;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

ini_set('zend.exception_ignore_args', '1');
return MonitorApplication::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: App\Delivery\Http\Middleware\PrivateResponse::class);
        $middleware->alias([
            'jwt' => App\Delivery\Http\Middleware\VerifyAccess::class,
            'bot' => App\Delivery\Http\Middleware\VerifyBot::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([Failure::class]);
        $exceptions->report(function (Throwable $e) {
            app(SafeRecorder::class)->exception($e);
            return false;
        });
        $exceptions->render(function (Throwable $e) {
            if ($e instanceof Failure) {
                $status = match ($e->getMessage()) {
                    'invalid_token', 'invalid_credentials' => 401,
                    'account_inactive', 'forbidden', 'not_linked', 'protected_account' => 403,
                    'not_found' => 404,
                    'email_taken', 'already_bound', 'stale_lease' => 409,
                    default => 422,
                };
                return response()->json(['error' => $e->getMessage()], $status);
            }
            if ($e instanceof ValidationException) {
                return response()->json(
                    ['error' => 'validation', 'fields' => array_keys($e->errors())],
                    422,
                );
            }
            if ($e instanceof HttpExceptionInterface) {
                return response()->json(
                    ['error' => 'http_' . $e->getStatusCode()],
                    $e->getStatusCode(),
                    $e->getHeaders(),
                );
            }
            return response()->json(['error' => 'internal_error'], 500);
        });
    })
    ->create();
