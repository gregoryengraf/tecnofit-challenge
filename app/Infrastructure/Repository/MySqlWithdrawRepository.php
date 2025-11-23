<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\PixKey;
use App\Domain\Entity\Withdraw;
use App\Domain\Repository\WithdrawRepositoryInterface;
use App\Domain\Service\WithdrawStatusMapper;
use Hyperf\DbConnection\Db;

class MySqlWithdrawRepository implements WithdrawRepositoryInterface
{
    private WithdrawStatusMapper $statusMapper;

    public function __construct()
    {
        $this->statusMapper = new WithdrawStatusMapper();
    }

    public function find(string $id): ?Withdraw
    {
        $row = Db::table('account_withdraws')->where('id', $id)->first();

        if (! $row) {
            return null;
        }

        return $this->hydrateWithdraw($row);
    }

    public function save(Withdraw $withdraw): void
    {
        $exists = Db::table('account_withdraws')->where('id', $withdraw->getId())->exists();

        // Use StatusMapper to automatically map status to boolean flags
        $flags = $this->statusMapper->mapStatusToFlags($withdraw, $withdraw->isScheduled());

        $data = [
            'account_id' => $withdraw->getAccountId(),
            'method' => $withdraw->getMethod(),
            'amount' => $withdraw->getAmount(),
            'scheduled' => $flags['scheduled'],
            'scheduled_for' => $withdraw->getScheduledFor()?->format('Y-m-d H:i:s'),
            'done' => $flags['done'],
            'error' => $flags['error'],
            'error_reason' => $withdraw->getErrorReason(),
            'status' => $withdraw->getStatus(),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            Db::table('account_withdraws')->where('id', $withdraw->getId())->update($data);
        } else {
            $data['id'] = $withdraw->getId();
            $data['created_at'] = date('Y-m-d H:i:s');
            Db::table('account_withdraws')->insert($data);

            if (strtolower($withdraw->getMethod()) === 'pix' && $withdraw->getPixKey()) {
                Db::table('account_withdraw_pix')->insert([
                    'account_withdraw_id' => $withdraw->getId(),
                    'type' => $withdraw->getPixKey()->getType(),
                    'key' => $withdraw->getPixKey()->getKey(),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function findPendingScheduled(): array
    {
        $sql = "SELECT * FROM account_withdraws
                WHERE status = ?
                AND scheduled_for <= ?
                LIMIT 50
                FOR UPDATE SKIP LOCKED";

        $rows = Db::select($sql, [
            Withdraw::STATUS_SCHEDULED,
            date('Y-m-d H:i:s')
        ]);

        $withdraws = [];
        foreach ($rows as $row) {
            $withdraws[] = $this->hydrateWithdraw($row);
        }

        return $withdraws;
    }

    private function hydrateWithdraw($row): Withdraw
    {
        $pixKey = null;
        if (strtolower($row->method) === 'pix') {
            $pixRow = Db::table('account_withdraw_pix')->where('account_withdraw_id', $row->id)->first();
            if ($pixRow) {
                $pixKey = new PixKey($pixRow->type, $pixRow->key);
            }
        }

        $scheduledFor = $row->scheduled_for ? new \DateTimeImmutable($row->scheduled_for) : null;

        $withdraw = new Withdraw(
            $row->id,
            $row->account_id,
            (float) $row->amount,
            $row->method,
            $pixKey,
            (bool) $row->scheduled,
            $scheduledFor
        );

        // Reconstruct the state based on the status column (source of truth)
        if ($row->status === Withdraw::STATUS_PROCESSING) {
            $withdraw->setProcessing();
        } elseif ($row->status === Withdraw::STATUS_COMPLETED) {
            try {
                $withdraw->setProcessing();
            } catch (\Exception $e) {
                // Ignore if already processing or invalid state transition
            }
            $withdraw->setCompleted();
        } elseif ($row->status === Withdraw::STATUS_FAILED) {
            $withdraw->setFailed($row->error_reason ?? 'Unknown error');
        }

        return $withdraw;
    }
}
