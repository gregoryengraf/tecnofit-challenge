<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\DTO\WithdrawDTO;
use App\Domain\Entity\PixKey;
use App\Domain\Entity\Withdraw;
use App\Domain\Repository\AccountRepositoryInterface;
use App\Domain\Repository\WithdrawRepositoryInterface;
use App\Domain\Validator\WithdrawValidationChain;
use DomainException;
use DateTimeImmutable;

class CreateWithdrawUseCase
{
    public function __construct(
        private AccountRepositoryInterface $accountRepo,
        private WithdrawRepositoryInterface $withdrawRepo,
        private WithdrawValidationChain $validator
    ) {}

    public function execute(WithdrawDTO $dto): Withdraw
    {
        $account = $this->accountRepo->find($dto->accountId);
        if (!$account) {
            throw new DomainException("Account not found.");
        }

        $pixKey = new PixKey($dto->pixKeyType, $dto->pixKey);

        $scheduled = false;
        $scheduledFor = null;
        if ($dto->scheduledFor) {
            $scheduledFor = new DateTimeImmutable($dto->scheduledFor);
            $scheduled = true;
            
            // Ensure scheduled date is in the future
            if ($scheduledFor <= new DateTimeImmutable()) {
                throw new DomainException("Scheduled date must be in the future.");
            }
        }

        // The Withdraw entity constructor will automatically set the correct status:
        // - STATUS_SCHEDULED if scheduled=true
        // - STATUS_PENDING if scheduled=false
        $withdraw = new Withdraw(
            $this->generateUuid(),
            $dto->accountId,
            $dto->amount,
            'PIX',
            $pixKey,
            $scheduled,
            $scheduledFor
        );

        $this->validator->validate($withdraw, $account);

        $this->withdrawRepo->save($withdraw);

        return $withdraw;
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
