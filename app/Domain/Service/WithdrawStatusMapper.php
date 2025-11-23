<?php

declare(strict_types=1);

namespace App\Domain\Service;

use App\Domain\Entity\Withdraw;

class WithdrawStatusMapper
{
    /**
     * Maps the internal status to the required boolean columns.
     * 
     * State Machine Mapping:
     * - PENDING    → done=0, error=0, scheduled=0
     * - SCHEDULED  → done=0, error=0, scheduled=1
     * - PROCESSING → done=0, error=0, scheduled=maintain original
     * - COMPLETED  → done=1, error=0, scheduled=maintain original
     * - FAILED     → done=1, error=1, scheduled=maintain original
     *
     * @param Withdraw $withdraw
     * @param bool $originalScheduled The original scheduled flag
     * @return array{done: int, error: int, scheduled: int}
     */
    public function mapStatusToFlags(Withdraw $withdraw, bool $originalScheduled): array
    {
        $status = $withdraw->getStatus();
        
        return match ($status) {
            Withdraw::STATUS_PENDING => [
                'done' => 0,
                'error' => 0,
                'scheduled' => 0,
            ],
            Withdraw::STATUS_SCHEDULED => [
                'done' => 0,
                'error' => 0,
                'scheduled' => 1,
            ],
            Withdraw::STATUS_PROCESSING => [
                'done' => 0,
                'error' => 0,
                'scheduled' => $originalScheduled ? 1 : 0,
            ],
            Withdraw::STATUS_COMPLETED => [
                'done' => 1,
                'error' => 0,
                'scheduled' => $originalScheduled ? 1 : 0,
            ],
            Withdraw::STATUS_FAILED => [
                'done' => 1,
                'error' => 1,
                'scheduled' => $originalScheduled ? 1 : 0,
            ],
            default => throw new \InvalidArgumentException("Unknown status: {$status}"),
        };
    }
}

