<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Services\OneTimeCodes;
use App\Domain\Exceptions\Failure;

final readonly class RequestPasswordResetUseCase
{
    public function __construct(private OneTimeCodes $oneTimeCodes) {}

    public function execute(Actor $actor): string
    {
        $actor->user->requireActive();
        if (!$actor->user->telegramId || $actor->session !== null) {
            throw new Failure('forbidden');
        }

        return $this->oneTimeCodes->issue($actor->user->id, 'reset');
    }
}
