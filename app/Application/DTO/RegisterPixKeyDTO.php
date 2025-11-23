<?php

declare(strict_types=1);

namespace App\Application\DTO;

class RegisterPixKeyDTO
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $type,
        public readonly string $key
    ) {}
}



