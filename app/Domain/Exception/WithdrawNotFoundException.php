<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class WithdrawNotFoundException extends DomainException
{
    public function __construct(string $withdrawId)
    {
        parent::__construct("Withdraw not found: {$withdrawId}");
    }
}

