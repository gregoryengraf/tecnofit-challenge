<?php

declare(strict_types=1);

namespace App\Domain\Repository;

interface IdempotencyRepositoryInterface
{
    public function exists(string $key): bool;
    public function get(string $key): ?array;
    public function create(string $key): void;
    public function update(string $key, int $httpCode, array $response, string $status): void;
}

