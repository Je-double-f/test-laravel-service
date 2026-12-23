<?php

declare(strict_types=1);

use App\Delivery\Http\Controllers\V1\AuthController;
use App\Delivery\Http\Controllers\V1\BotController;
use App\Delivery\Http\Controllers\V1\LogController;
use App\Delivery\Http\Controllers\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[1-9][0-9]{0,17}');
Route::get('health', [LogController::class, 'health']);
Route::middleware('throttle:15,1,credentials')->group(function () {
    foreach (['register', 'login', 'refresh', 'reset'] as $action) {
        Route::post("auth/$action", [AuthController::class, $action]);
    }
});

$common = static function () {
    Route::get('me', [UserController::class, 'me']);
    Route::get('users', [UserController::class, 'index']);
    Route::patch('users/{id}/status', [UserController::class, 'status']);
    Route::get('logs', [LogController::class, 'index']);
    Route::get('errors', [LogController::class, 'index']);
    Route::get('logs/{id}', [LogController::class, 'show']);
    Route::get('stats', [LogController::class, 'stats']);
};
Route::middleware('jwt')->group(function () use ($common) {
    $common();
    Route::patch('users/{id}/role', [UserController::class, 'role']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('telegram/link', [AuthController::class, 'link'])->middleware('throttle:10,1,link');
    Route::delete('telegram/link', [AuthController::class, 'unlink']);
});
Route::prefix('bot')->group(function () use ($common) {
    Route::middleware('bot')->group(function () {
        Route::get('recipients', [BotController::class, 'recipients']);
        Route::post('bind', [BotController::class, 'bind'])->middleware('throttle:20,1,bind');
        Route::post('events', [BotController::class, 'event']);
        Route::post('alerts/claim', [BotController::class, 'claim']);
        Route::post('alerts/{id}/ack', [BotController::class, 'ack']);
    });
    Route::middleware('bot:actor')->group(function () use ($common) {
        $common();
        Route::post('reset', [BotController::class, 'recovery'])->middleware('throttle:10,1,recovery');
    });
});
