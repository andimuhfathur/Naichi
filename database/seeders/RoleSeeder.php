<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'description' => 'Mengelola seluruh sistem Naichi Cafe',
            ],
            [
                'name' => 'cashier',
                'description' => 'Mengelola transaksi dan operasional kasir',
            ],
            [
                'name' => 'kitchen',
                'description' => 'Kepala koki dan petugas dapur',
            ],
            [
                'name' => 'stocker',
                'description' => 'Mengelola yang mengatur Stok',
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']],
                [
                    'description' => $role['description'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}