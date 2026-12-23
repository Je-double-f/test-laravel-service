<?php

declare(strict_types=1);

namespace App\Delivery\Http\Controllers\V1;

use App\Application\Dto\LogFilter;
use App\Application\UseCases\CheckHealthUseCase;
use App\Application\UseCases\ListLogsUseCase;
use App\Application\UseCases\LogDetailsUseCase;
use App\Application\UseCases\StatisticsUseCase;
use App\Domain\Enums\Level;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LogController
{
    public function health(CheckHealthUseCase $use): JsonResponse
    {
        $result = $use->execute();

        return response()->json(['data' => $result], $result['status'] === 'DOWN' ? 503 : 200);
    }

    public function index(Request $r, ListLogsUseCase $use): array
    {
        $v = $r->validate([
            'level' => 'sometimes|in:' . implode(',', Level::names()),
            'source' => 'sometimes|in:laravel,bot',
            'page' => 'sometimes|integer|min:1|max:100000',
            'size' => 'sometimes|integer|min:1|max:50',
        ]);
        $filter = new LogFilter(
            $r->is('*/errors'),
            isset($v['level']) ? constant(Level::class . '::' . $v['level']) : null,
            $v['source'] ?? null,
            $r->integer('page', 1),
            $r->integer('size', 10),
        );

        return ['data' => $use->execute($r->attributes->get('actor'), $filter)];
    }

    public function show(Request $r, int $id, LogDetailsUseCase $use): array
    {
        return ['data' => $use->execute($r->attributes->get('actor'), $id)];
    }

    public function stats(Request $r, StatisticsUseCase $use): array
    {
        $r->validate(['hours' => 'sometimes|integer|between:1,72']);

        return ['data' => $use->execute($r->attributes->get('actor'), $r->integer('hours', 24))];
    }
}
