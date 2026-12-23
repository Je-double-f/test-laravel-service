<?php

declare(strict_types=1);

namespace App\Application\Dto;

final readonly class Credentials
{
    public string $email;

    public function __construct(string $email, public string $password)
    {
        $this->email = strtolower(trim($email));
    }
}
