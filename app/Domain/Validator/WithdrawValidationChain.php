<?php

declare(strict_types=1);

namespace App\Domain\Validator;

use App\Domain\Entity\Account;
use App\Domain\Entity\Withdraw;

class WithdrawValidationChain
{
    private WithdrawValidatorInterface $chain;

    public function __construct()
    {
        $pixKeyValidator = new PixKeyValidator();
        $scheduleDateValidator = new ScheduleDateValidator();
        $balanceValidator = new BalanceValidator();

        $pixKeyValidator->setNext($scheduleDateValidator)
                        ->setNext($balanceValidator);

        $this->chain = $pixKeyValidator;
    }

    public function validate(Withdraw $withdraw, Account $account): void
    {
        $this->chain->validate($withdraw, $account);
    }
}

