<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('naichi.admin.name');
        $email = config('naichi.admin.email');
        $password = config('naichi.admin.password');

        // Pastikan konfigurasi admin tersedia.
        if (!$name || !$email || !$password) {
            throw new RuntimeException(
                'Konfigurasi ADMIN_NAME, ADMIN_EMAIL, dan ADMIN_PASSWORD wajib diisi.'
            );
        }

        // Ambil role admin.
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        // Buat akun hanya jika email belum terdaftar.
        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
            ]
        );

        // Hubungkan akun dengan role admin.
        if ((int) $admin->role_id !== (int) $adminRole->id) {
            $admin->role()->associate($adminRole);
            $admin->save();
        }
    }
}