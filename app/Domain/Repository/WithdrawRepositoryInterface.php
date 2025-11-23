<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Withdraw;

interface WithdrawRepositoryInterface
{
    public function find(string $id): ?Withdraw;
    public function save(Withdraw $withdraw): void;
    /**
     * @return Withdraw[]
     */
    public function findPendingScheduled(): array;
}

