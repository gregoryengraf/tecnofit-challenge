<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Entity\Withdraw;
use App\Domain\Exception\OptimisticLockException;
use App\Domain\Repository\AccountRepositoryInterface;
use App\Domain\Repository\WithdrawRepositoryInterface;
use App\Domain\Service\NotificationServiceInterface;
use Hyperf\DbConnection\Db;
use Throwable;

class ProcessScheduledWithdrawUseCase
{
    public function __construct(
        private AccountRepositoryInterface $accountRepo,
        private WithdrawRepositoryInterface $withdrawRepo,
        private NotificationServiceInterface $notificationService
    ) {}

    /**
     * Process scheduled withdrawals that are due
     * 
     * Uses granular transactions: one transaction per withdraw
     * to prevent blocking all withdrawals if one fails
     * 
     * @return int Number of processed withdrawals
     * @throws Throwable
     */
    public function execute(): int
    {
        // First, get the list of pending scheduled withdrawals
        // This query uses FOR UPDATE SKIP LOCKED for multi-worker safety
        $withdraws = $this->fetchPendingScheduled();
        
        $processedCount = 0;

        foreach ($withdraws as $withdraw) {
            try {
                // Process each withdraw in its own transaction
                $this->processWithdrawWithRetry($withdraw);
                $processedCount++;
            } catch (Throwable $e) {
                // If this withdraw fails, mark it as failed and continue with others
                $this->markAsFailed($withdraw, $e->getMessage());
            }
        }

        return $processedCount;
    }

    /**
     * Fetch pending scheduled withdrawals using locking query
     */
    private function fetchPendingScheduled(): array
    {
        Db::beginTransaction();
        try {
            $withdraws = $this->withdrawRepo->findPendingScheduled();
            Db::commit();
            return $withdraws;
        } catch (Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }

    /**
     * Process a single withdraw with retry logic for optimistic locking
     */
    private function processWithdrawWithRetry(Withdraw $withdraw): void
    {
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $this->processWithdraw($withdraw);
                return;
            } catch (OptimisticLockException $e) {
                $attempt++;
                if ($attempt >= $maxRetries) {
                    throw new \DomainException(
                        "Failed to process withdraw {$withdraw->getId()} after {$maxRetries} attempts due to concurrent modifications."
                    );
                }
                // Brief wait before retry
                usleep(100000); // 100ms
            }
        }
    }

    /**
     * Process a single withdraw in its own transaction
     */
    private function processWithdraw(Withdraw $withdraw): void
    {
        Db::beginTransaction();
        try {
            // 1. Lock Account
            $account = $this->accountRepo->findAndLock($withdraw->getAccountId());

            if (! $account) {
                throw new \DomainException("Account {$withdraw->getAccountId()} not found");
            }

            // 2. Validate Balance
            if (! $account->hasBalance($withdraw->getAmount())) {
                throw new \DomainException("Insufficient balance");
            }

            // 3. Execute Transaction with State Machine
            // STATE: SCHEDULED -> PROCESSING
            $withdraw->setProcessing();

            $account->debit($withdraw->getAmount());

            // STATE: PROCESSING -> COMPLETED
            $withdraw->setCompleted();

            // Save with Optimistic Locking (will throw OptimisticLockException if version mismatch)
            $this->accountRepo->save($account);
            $this->withdrawRepo->save($withdraw);

            Db::commit();

            // 4. Notify (Best effort, outside transaction)
            $this->notifySuccess($withdraw, $account);
        } catch (OptimisticLockException $e) {
            Db::rollBack();
            throw $e; // Rethrow for retry logic
        } catch (Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }

    /**
     * Mark a withdraw as failed in a separate transaction
     */
    private function markAsFailed(Withdraw $withdraw, string $reason): void
    {
        Db::beginTransaction();
        try {
            $withdraw->setFailed($reason);
            $this->withdrawRepo->save($withdraw);
            Db::commit();
        } catch (Throwable $e) {
            Db::rollBack();
            // If we can't even save the error state, something is really wrong
            // In production, this should be logged to external monitoring
        }
    }

    /**
     * Send notification about successful withdraw
     */
    private function notifySuccess(Withdraw $withdraw, $account): void
    {
        try {
            $this->notificationService->notify(
                "user_{$account->getId()}@example.com",
                "Scheduled Withdraw Processed",
                "Your scheduled withdraw of {$withdraw->getAmount()} has been processed successfully."
            );
        } catch (Throwable $e) {
            // Notification failure should not rollback the transaction
            // In production, this should be logged
        }
    }
}
