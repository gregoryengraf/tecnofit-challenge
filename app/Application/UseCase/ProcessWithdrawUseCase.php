<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Domain\Entity\Withdraw;
use App\Domain\Exception\OptimisticLockException;
use App\Domain\Repository\AccountRepositoryInterface;
use App\Domain\Repository\WithdrawRepositoryInterface;
use App\Domain\Service\NotificationServiceInterface;
use DomainException;
use Hyperf\DbConnection\Db;
use Throwable;

class ProcessWithdrawUseCase
{
    public function __construct(
        private AccountRepositoryInterface $accountRepo,
        private WithdrawRepositoryInterface $withdrawRepo,
        private NotificationServiceInterface $notificationService
    ) {}

    /**
     * Process an immediate withdraw request
     * 
     * @throws Throwable
     */
    public function execute(string $withdrawId): void
    {
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                $this->processWithRetry($withdrawId);
                return;
            } catch (OptimisticLockException $e) {
                $attempt++;
                if ($attempt >= $maxRetries) {
                    throw new DomainException("Failed to process withdraw after {$maxRetries} attempts due to concurrent modifications.");
                }
                // Brief wait before retry
                usleep(100000); // 100ms
            }
        }
    }

    private function processWithRetry(string $withdrawId): void
    {
        Db::beginTransaction();
        try {
            $withdraw = $this->withdrawRepo->find($withdrawId);

            if (!$withdraw) {
                throw new DomainException("Withdraw request not found.");
            }

            if ($withdraw->getStatus() !== Withdraw::STATUS_PENDING) {
                Db::rollBack();
                return;
            }

            // Lock account and validate balance
            $account = $this->accountRepo->findAndLock($withdraw->getAccountId());
            if (!$account) {
                throw new DomainException("Account not found during processing.");
            }

            if (!$account->hasBalance($withdraw->getAmount())) {
                $withdraw->setFailed("Insufficient balance");
                $this->withdrawRepo->save($withdraw);
                Db::commit();
                return;
            }

            // State machine: PENDING -> PROCESSING
            $withdraw->setProcessing();

            // Debit account
            $account->debit($withdraw->getAmount());

            // State machine: PROCESSING -> COMPLETED
            $withdraw->setCompleted();

            // Save with Optimistic Locking
            $this->accountRepo->save($account);
            $this->withdrawRepo->save($withdraw);

            Db::commit();

            // Notify (best effort, outside transaction)
            $this->notifySuccess($withdraw);
        } catch (OptimisticLockException $e) {
            Db::rollBack();
            throw $e; // Rethrow for retry logic
        } catch (Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }

    private function notifySuccess(Withdraw $withdraw): void
    {
        try {
            if ($withdraw->getPixKey()->getType() === 'email') {
                $recipient = $withdraw->getPixKey()->getKey();
                $subject = "Saque Processado";
                $message = "Seu saque de R$ {$withdraw->getAmount()} foi processado com sucesso.";
                $this->notificationService->notify($recipient, $subject, $message);
            }
        } catch (Throwable $e) {
            // Notification failures should not affect the withdraw processing
            // In production, this should be logged
        }
    }
}
