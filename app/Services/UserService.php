<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Role yang boleh dikelola melalui modul staff.
     */
    private const STAFF_ROLES = [
        'cashier',
        'kitchen',
        'stocker',
    ];

    /**
     * Mengambil daftar staff dengan pagination.
     */
    public function getAll(
        ?string $search = null
    ): LengthAwarePaginator {

        return User::query()
            ->with('role')
            ->whereHas('role', function ($query) {
                $query->whereIn(
                    'name',
                    self::STAFF_ROLES
                );
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Mengambil detail staff.
     */
    public function getStaff(int|string $id): User
    {
        return $this->staffQuery()
            ->findOrFail($id);
    }

    /**
     * Membuat akun staff baru.
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {

            $role = Role::where(
                'name',
                $data['role']
            )->firstOrFail();

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $user->role()->associate($role);
            $user->save();

            return $user->load('role');
        });
    }

    /**
     * Memperbarui akun staff.
     */
    public function update(
        int|string $id,
        array $data
    ): User {

        return DB::transaction(function () use ($id, $data) {

            $user = $this->getStaff($id);

            if (isset($data['role'])) {
                $role = Role::where(
                    'name',
                    $data['role']
                )->firstOrFail();

                $user->role()->associate($role);
            }

            $user->name = $data['name'];
            $user->email = $data['email'];

            // Password hanya diperbarui jika diisi.
            if (!empty($data['password'])) {
                $user->password = Hash::make(
                    $data['password']
                );
            }

            $user->save();

            return $user->load('role');
        });
    }

    /**
     * Menghapus akun staff.
     */
    public function delete(int|string $id): void
    {
        DB::transaction(function () use ($id) {

            $user = $this->getStaff($id);

            $user->delete();
        });
    }

    /**
     * Query khusus akun staff.
     *
     * Akun admin tidak dapat dikelola
     * melalui modul ini.
     */
    private function staffQuery()
    {
        return User::query()
            ->with('role')
            ->whereHas('role', function ($query) {
                $query->whereIn(
                    'name',
                    self::STAFF_ROLES
                );
            });
    }
}
