<?php

declare(strict_types=1);

namespace App\Application\DTO;

class WithdrawDTO
{
  public function __construct(
    public readonly string $accountId,
    public readonly float $amount,
    public readonly string $pixKey,
    public readonly string $pixKeyType,
    public readonly ?string $scheduledFor = null
  ) {}
}
