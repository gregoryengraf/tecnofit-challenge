<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapter;

use App\Domain\Repository\IdempotencyRepositoryInterface;
use Hyperf\DbConnection\Db;

class MySqlIdempotencyAdapter implements IdempotencyRepositoryInterface
{
    public function exists(string $key): bool
    {
        return Db::table('idempotency_keys')->where('key', $key)->exists();
    }

    public function get(string $key): ?array
    {
        $row = Db::table('idempotency_keys')->where('key', $key)->first();

        if (! $row) {
            return null;
        }

        return [
            'key' => $row->key,
            'status' => $row->status,
            'http_code' => $row->http_code,
            'response_payload' => $row->response_payload ? json_decode($row->response_payload, true) : null,
        ];
    }

    public function create(string $key): void
    {
        Db::table('idempotency_keys')->insert([
            'key' => $key,
            'status' => 'processing',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function update(string $key, int $httpCode, array $response, string $status): void
    {
        Db::table('idempotency_keys')->where('key', $key)->update([
            'http_code' => $httpCode,
            'response_payload' => json_encode($response),
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}

