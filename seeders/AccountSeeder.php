<?php

declare(strict_types=1);

use Hyperf\Database\Seeders\Seeder;
use Hyperf\DbConnection\Db;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Seed Accounts
        $accounts = [
            [
                'id' => 'uuid-conta-123',
                'name' => 'Conta Teste',
                'balance' => 1000.00,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'id' => 'uuid-conta-456',
                'name' => 'Conta Secundária',
                'balance' => 5000.50,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        ];

        foreach ($accounts as $account) {
            if (!Db::table('accounts')->where('id', $account['id'])->exists()) {
                Db::table('accounts')->insert($account);
            }
        }

        // Seed Account Pix Keys
        $accountPixKeys = [
            [
                'id' => 'uuid-pix-key-001',
                'account_id' => 'uuid-conta-123',
                'type' => 'email',
                'key' => 'conta123@test.com',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'id' => 'uuid-pix-key-002',
                'account_id' => 'uuid-conta-456',
                'type' => 'email',
                'key' => 'conta456@test.com',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        ];

        foreach ($accountPixKeys as $pixKey) {
            if (!Db::table('account_pix_keys')->where('id', $pixKey['id'])->exists()) {
                Db::table('account_pix_keys')->insert($pixKey);
            }
        }
    }
}
