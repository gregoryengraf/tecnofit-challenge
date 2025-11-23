<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class OptimisticLockException extends DomainException
{
    public function __construct(string $entityType, string $entityId)
    {
        parent::__construct(
            "Optimistic lock failed for {$entityType} with ID {$entityId}. " .
            "Another process has modified this entity. Please retry."
        );
    }
}

