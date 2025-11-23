<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DomainException;
use DateTimeInterface;

class Withdraw
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    private string $id;
    private string $accountId;
    private float $amount;
    private string $method;
    private ?PixKey $pixKey;
    private string $status;
    private bool $scheduled;
    private ?DateTimeInterface $scheduledFor;
    private ?string $errorReason = null;

    public function __construct(
        string $id,
        string $accountId,
        float $amount,
        string $method,
        ?PixKey $pixKey = null,
        bool $scheduled = false,
        ?DateTimeInterface $scheduledFor = null
    ) {
        $this->id = $id;
        $this->accountId = $accountId;
        $this->amount = $amount;
        $this->method = $method;
        $this->pixKey = $pixKey;
        $this->scheduled = $scheduled;
        $this->scheduledFor = $scheduledFor;
        $this->status = $scheduled ? self::STATUS_SCHEDULED : self::STATUS_PENDING;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPixKey(): ?PixKey
    {
        return $this->pixKey;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isScheduled(): bool
    {
        return $this->scheduled;
    }

    public function getScheduledFor(): ?DateTimeInterface
    {
        return $this->scheduledFor;
    }

    public function getErrorReason(): ?string
    {
        return $this->errorReason;
    }

    public function setProcessing(): void
    {
        if ($this->status !== self::STATUS_PENDING && $this->status !== self::STATUS_SCHEDULED) {
            throw new DomainException("Withdraw can only start processing from pending or scheduled status.");
        }
        $this->status = self::STATUS_PROCESSING;
    }

    public function setCompleted(): void
    {
        if ($this->status !== self::STATUS_PROCESSING) {
            throw new DomainException("Withdraw must be processing to be marked as completed.");
        }
        $this->status = self::STATUS_COMPLETED;
    }

    public function setFailed(string $reason): void
    {
        $this->status = self::STATUS_FAILED;
        $this->errorReason = $reason;
    }
}
