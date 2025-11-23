<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DomainException;

class Account
{
    private string $id;
    private string $name;
    private float $balance;
    private int $version;

    public function __construct(string $id, string $name, float $balance = 0.0, int $version = 1)
    {
        $this->id = $id;
        $this->name = $name;
        $this->balance = $balance;
        $this->version = $version;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getBalance(): float
    {
        return $this->balance;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function incrementVersion(): void
    {
        $this->version++;
    }

    public function hasBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }

    public function debit(float $amount): void
    {
        if ($amount <= 0) {
            throw new DomainException("Debit amount must be positive");
        }
        if (!$this->hasBalance($amount)) {
            throw new DomainException("Insufficient balance");
        }
        $this->balance -= $amount;
    }

    public function credit(float $amount): void
    {
        if ($amount <= 0) {
            throw new DomainException("Credit amount must be positive");
        }
        $this->balance += $amount;
    }
}

