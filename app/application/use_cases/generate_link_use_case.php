<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Dto\Actor;
use App\Application\Services\OneTimeCodes;
use App\Domain\Exceptions\Failure;

final readonly class GenerateLinkUseCase
{
    public function __construct(private OneTimeCodes $oneTimeCodes) {}

    public function execute(Actor $actor): string
    {
        $actor->user->requireActive();
        if ($actor->user->telegramId !== null) {
            throw new Failure('already_bound');
        }

        return $this->oneTimeCodes->issue($actor->user->id, 'link');
    }
}
