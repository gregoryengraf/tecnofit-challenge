<?php

declare(strict_types=1);

namespace App\Domain\Validator;

use App\Domain\Entity\Account;
use App\Domain\Entity\Withdraw;
use DomainException;

interface WithdrawValidatorInterface
{
    /**
     * @throws DomainException
     */
    public function validate(Withdraw $withdraw, Account $account): void;

    public function setNext(WithdrawValidatorInterface $next): WithdrawValidatorInterface;
}

