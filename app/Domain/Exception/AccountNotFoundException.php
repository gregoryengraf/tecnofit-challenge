<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class AccountNotFoundException extends DomainException
{
    public function __construct(string $accountId)
    {
        parent::__construct("Account not found: {$accountId}");
    }
}

