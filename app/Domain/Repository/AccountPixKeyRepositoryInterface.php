<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\AccountPixKey;

interface AccountPixKeyRepositoryInterface
{
    public function save(AccountPixKey $pixKey): void;
    public function findByKey(string $key): ?AccountPixKey;
    /**
     * @return AccountPixKey[]
     */
    public function findAllByAccountId(string $accountId): array;
}



