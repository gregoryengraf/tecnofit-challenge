<?php

declare(strict_types=1);

namespace App\Domain\Validator;

use App\Domain\Entity\Account;
use App\Domain\Entity\Withdraw;
use DomainException;

class ScheduleDateValidator extends AbstractWithdrawValidator
{
    public function validate(Withdraw $withdraw, Account $account): void
    {
        if ($withdraw->isScheduled()) {
            $scheduledFor = $withdraw->getScheduledFor();
            if (!$scheduledFor) {
                throw new DomainException("Scheduled date is required for scheduled withdrawals.");
            }

            $now = new \DateTimeImmutable();
            if ($scheduledFor <= $now) {
                throw new DomainException("Scheduled date must be in the future.");
            }
        }

        parent::validate($withdraw, $account);
    }
}
