<?php

declare(strict_types=1);

namespace App\Application\UseCase;

use App\Application\DTO\RegisterPixKeyDTO;
use App\Domain\Entity\AccountPixKey;
use App\Domain\Repository\AccountPixKeyRepositoryInterface;
use App\Domain\Repository\AccountRepositoryInterface;
use DomainException;

class RegisterPixKeyUseCase
{
    public function __construct(
        private AccountRepositoryInterface $accountRepo,
        private AccountPixKeyRepositoryInterface $pixKeyRepo
    ) {}

    public function execute(RegisterPixKeyDTO $dto): AccountPixKey
    {
        $account = $this->accountRepo->find($dto->accountId);
        if (!$account) {
            throw new DomainException("Account not found.");
        }

        $existingKey = $this->pixKeyRepo->findByKey($dto->key);
        if ($existingKey) {
            throw new DomainException("Pix Key already registered.");
        }

        $pixKey = new AccountPixKey(
            $this->generateUuid(),
            $dto->accountId,
            $dto->type,
            $dto->key
        );

        $this->pixKeyRepo->save($pixKey);

        return $pixKey;
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
