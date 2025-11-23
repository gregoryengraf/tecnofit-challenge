<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Account;

interface AccountRepositoryInterface
{
    public function find(string $id): ?Account;
    public function findAndLock(string $id): ?Account;
    public function save(Account $account): void;
}

