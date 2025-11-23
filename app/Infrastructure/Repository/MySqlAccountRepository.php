<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\Account;
use App\Domain\Exception\OptimisticLockException;
use App\Domain\Repository\AccountRepositoryInterface;
use Hyperf\DbConnection\Db;

class MySqlAccountRepository implements AccountRepositoryInterface
{
    public function find(string $id): ?Account
    {
        $row = Db::table('accounts')->where('id', $id)->first();

        if (! $row) {
            return null;
        }

        return new Account(
            $row->id,
            $row->name,
            (float) $row->balance,
            (int) $row->version
        );
    }

    public function findAndLock(string $id): ?Account
    {
        $row = Db::table('accounts')->where('id', $id)->lockForUpdate()->first();

        if (! $row) {
            return null;
        }

        return new Account(
            $row->id,
            $row->name,
            (float) $row->balance,
            (int) $row->version
        );
    }

    public function save(Account $account): void
    {
        $exists = Db::table('accounts')->where('id', $account->getId())->exists();

        if ($exists) {
            // Optimistic Locking: Update only if version matches
            $currentVersion = $account->getVersion();
            $newVersion = $currentVersion + 1;

            $affectedRows = Db::table('accounts')
                ->where('id', $account->getId())
                ->where('version', $currentVersion)
                ->update([
                    'name' => $account->getName(),
                    'balance' => $account->getBalance(),
                    'version' => $newVersion,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($affectedRows === 0) {
                throw new OptimisticLockException('Account', $account->getId());
            }

            // Update entity version after successful save
            $account->incrementVersion();
        } else {
            Db::table('accounts')->insert([
                'id' => $account->getId(),
                'name' => $account->getName(),
                'balance' => $account->getBalance(),
                'version' => $account->getVersion(),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}

