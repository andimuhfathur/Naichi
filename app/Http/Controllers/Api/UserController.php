<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Mengambil daftar staff.
     */
    public function index(Request $request)
    {
        $users = $this->userService->getAll(
            $request->query('search')
        );

        return UserResource::collection($users);
    }

    /**
     * Mengambil detail staff.
     */
    public function show(User $user): JsonResponse
    {
        $user = $this->userService->getStaff($user->getKey());

        return response()->json([
            'message' => 'Data staff berhasil diambil.',
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Membuat akun staff baru.
     */
    public function store(
        StoreUserRequest $request
    ): JsonResponse {
        $user = $this->userService->create(
            $request->validated()
        );

        return response()->json([
            'message' => 'Akun staff berhasil dibuat.',
            'data' => new UserResource($user),
        ], 201);
    }

    /**
     * Memperbarui data staff.
     */
    public function update(
        UpdateUserRequest $request,
        User $user
    ): JsonResponse {
        $updatedUser = $this->userService->update(
            $user->getKey(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Data staff berhasil diperbarui.',
            'data' => new UserResource($updatedUser),
        ]);
    }

    /**
     * Menghapus akun staff.
     */
    public function destroy(
        Request $request,
        User $user
    ): JsonResponse {
        // Mencegah admin menghapus akunnya sendiri.
        if ($request->user()->is($user)) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun sendiri.',
            ], 403);
        }

        $this->userService->delete($user->getKey());

        return response()->json([
            'message' => 'Akun staff berhasil dihapus.',
        ]);
    }
}
