<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use InvalidArgumentException;

class PixKey
{
    private string $type;
    private string $key;

    public function __construct(string $type, string $key)
    {
        $this->validate($type, $key);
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

    public function getType(): string
    {
        return $this->type;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function __toString(): string
    {
        return "{$this->type}:{$this->key}";
    }
}
