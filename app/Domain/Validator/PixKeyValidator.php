<?php

declare(strict_types=1);

namespace App\Domain\Validator;

use App\Domain\Entity\Account;
use App\Domain\Entity\Withdraw;
use DomainException;

class PixKeyValidator extends AbstractWithdrawValidator
{
    public function validate(Withdraw $withdraw, Account $account): void
    {
        $pixKey = $withdraw->getPixKey();
        if (!$pixKey) {
            throw new DomainException("Pix Key is required.");
        }

        $type = $pixKey->getType();
        $key = $pixKey->getKey();

        if ($type === 'email' && !filter_var($key, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException("Invalid email format for Pix Key.");
        }

        parent::validate($withdraw, $account);
    }
}
