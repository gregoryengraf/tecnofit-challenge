<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use InvalidArgumentException;

class AccountPixKey
{
    private string $id;
    private string $accountId;
    private string $type;
    private string $key;

    public function __construct(string $id, string $accountId, string $type, string $key)
    {
        $this->validate($type, $key);
        $this->id = $id;
        $this->accountId = $accountId;
        $this->type = $type;
        $this->key = $key;
    }

    private function validate(string $type, string $key): void
    {
        $allowedTypes = ['email', 'cpf', 'cnpj', 'phone', 'random'];
        if (!in_array($type, $allowedTypes)) {
            throw new InvalidArgumentException("Invalid PIX key type: {$type}");
        }

        if (empty($key)) {
            throw new InvalidArgumentException("PIX key cannot be empty");
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getKey(): string
    {
        return $this->key;
    }
}



