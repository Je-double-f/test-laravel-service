<?php

declare(strict_types=1);

namespace App\Delivery\Http\Controllers\V1;

use App\Application\UseCases\AcknowledgeAlertUseCase;
use App\Application\UseCases\BindTelegramUseCase;
use App\Application\UseCases\ClaimAlertsUseCase;
use App\Application\UseCases\RecordLogUseCase;
use App\Application\UseCases\RequestPasswordResetUseCase;
use App\Domain\Entities\Event;
use App\Domain\Enums\Level;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class BotController
{
    public function bind(Request $r, BindTelegramUseCase $use): array
    {
        $v = $r->validate([
            'telegram_id' => 'required|integer|min:1',
            'code' => 'required|string|size:32',
        ]);
        $data = $use->execute((int) $v['telegram_id'], $v['code']);
        Log::notice('telegram_linked');

        return ['data' => $data];
    }

    public function recovery(Request $r, RequestPasswordResetUseCase $use): array
    {
        return ['data' => ['code' => $use->execute($r->attributes->get('actor')), 'expires_in' => 300]];
    }

    public function event(Request $r, RecordLogUseCase $use): array
    {
        $v = $r->validate([
            'code' => 'required|in:' . implode(',', Event::BOT_CODES),
            'trace' => 'sometimes|array|max:12',
            'trace.*' => 'array:file,line,function',
            'trace.*.file' => ['required', 'regex:/^[a-z0-9_]+\.go$/D'],
            'trace.*.line' => 'required|integer|min:0',
            'trace.*.function' => 'sometimes|string|max:100',
        ]);
        $level = $v['code'] === 'backend_recovered' ? Level::NOTICE : Level::ERROR;
        $use->execute(new Event($level, $v['code'], 'bot', $v['trace'] ?? []));

        return ['data' => true];
    }

    public function claim(ClaimAlertsUseCase $use): array
    {
        return ['data' => $use->execute()];
    }

    public function ack(Request $r, int $id, AcknowledgeAlertUseCase $use): array
    {
        $v = $r->validate(['lease' => 'required|string|size:32', 'failed' => 'sometimes|boolean']);
        $use->execute($id, $v['lease'], $r->boolean('failed'));

        return ['data' => true];
    }

    public function recipients(\App\Application\UseCases\ListRecipientsUseCase $use): array
    {
        return ['data' => $use->execute()];
    }
}
