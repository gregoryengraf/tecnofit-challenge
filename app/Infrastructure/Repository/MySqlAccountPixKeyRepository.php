<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\AccountPixKey;
use App\Domain\Repository\AccountPixKeyRepositoryInterface;
use Hyperf\DbConnection\Db;

class MySqlAccountPixKeyRepository implements AccountPixKeyRepositoryInterface
{
    public function save(AccountPixKey $pixKey): void
    {
        $exists = Db::table('account_pix_keys')->where('id', $pixKey->getId())->exists();

        $data = [
            'account_id' => $pixKey->getAccountId(),
            'type' => $pixKey->getType(),
            'key' => $pixKey->getKey(),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            Db::table('account_pix_keys')->where('id', $pixKey->getId())->update($data);
        } else {
            $data['id'] = $pixKey->getId();
            $data['created_at'] = date('Y-m-d H:i:s');
            Db::table('account_pix_keys')->insert($data);
        }
    }

    public function findByKey(string $key): ?AccountPixKey
    {
        $row = Db::table('account_pix_keys')->where('key', $key)->first();

        if (!$row) {
            return null;
        }

        return new AccountPixKey(
            $row->id,
            $row->account_id,
            $row->type,
            $row->key
        );
    }

    public function findAllByAccountId(string $accountId): array
    {
        $rows = Db::table('account_pix_keys')->where('account_id', $accountId)->get();

        $pixKeys = [];
        foreach ($rows as $row) {
            $pixKeys[] = new AccountPixKey(
                $row->id,
                $row->account_id,
                $row->type,
                $row->key
            );
        }

        return $pixKeys;
    }
}



