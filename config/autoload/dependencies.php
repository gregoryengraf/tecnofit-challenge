<?php

declare(strict_types=1);

return [
  App\Domain\Repository\AccountPixKeyRepositoryInterface::class => App\Infrastructure\Repository\MySqlAccountPixKeyRepository::class,
  App\Domain\Repository\AccountRepositoryInterface::class => App\Infrastructure\Repository\MySqlAccountRepository::class,
  App\Domain\Repository\WithdrawRepositoryInterface::class => App\Infrastructure\Repository\MySqlWithdrawRepository::class,
  App\Domain\Repository\IdempotencyRepositoryInterface::class => App\Infrastructure\Adapter\MySqlIdempotencyAdapter::class,
  App\Domain\Service\NotificationServiceInterface::class => App\Infrastructure\Adapter\MailhogMailService::class,
];
