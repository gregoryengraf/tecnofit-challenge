<?php

declare(strict_types=1);

namespace App\Domain\Validator;

use App\Domain\Entity\Account;
use App\Domain\Entity\Withdraw;
use DomainException;

class BalanceValidator extends AbstractWithdrawValidator
{
    public function validate(Withdraw $withdraw, Account $account): void
    {
        // Preliminary balance check
        // Note: This doesn't lock the row, so it's not concurrency-safe by itself,
        // but serves as a quick fail before attempting processing.
        if (!$account->hasBalance($withdraw->getAmount())) {
            throw new DomainException("Insufficient balance.");
        }

        parent::validate($withdraw, $account);
    }
}
