<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Application\Interfaces\Services\Transaction;
use App\Application\Services\SessionIssuer;

final readonly class RefreshSessionUseCase
{
    public function __construct(
        private SessionIssuer $sessionIssuer,
        private Transaction $transaction,
    ) {}

    public function execute(string $refresh): array
    {
        return $this->transaction->run(fn () => $this->sessionIssuer->renew($refresh));
    }
}
