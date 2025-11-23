<?php

declare(strict_types=1);

namespace App\Domain\Validator;

use App\Domain\Entity\Account;
use App\Domain\Entity\Withdraw;

abstract class AbstractWithdrawValidator implements WithdrawValidatorInterface
{
    protected ?WithdrawValidatorInterface $nextValidator = null;

    public function setNext(WithdrawValidatorInterface $next): WithdrawValidatorInterface
    {
        $this->nextValidator = $next;
        return $next;
    }

    public function validate(Withdraw $withdraw, Account $account): void
    {
        if ($this->nextValidator) {
            $this->nextValidator->validate($withdraw, $account);
        }
    }
}

