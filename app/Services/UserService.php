<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Create a new user
     */
    public function createUser(array $data)
    {
        return User::create([
            'nama' => $data['nama'],
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
        ]);
    }

    /**
     * Update user profile
     */
    public function updateUser(User $user, array $data)
    {
        if ($user->id == 1) {
            throw new \Exception('Root Super Admin (ID 1) tidak dapat diubah!');
        }

        if (isset($data['username'])) {
            $user->username = $data['username'];
        }

        if (isset($data['role_id'])) {
            $user->role_id = $data['role_id'];
        }

        if (isset($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return $user;
    }

    /**
     * Update user password
     */
    public function updatePassword(User $user, string $newPassword)
    {
        $user->password = Hash::make($newPassword);
        $user->save();

        return $user;
    }

    /**
     * Prepare data for 2FA verification
     */
    public function prepare2faPending(string $key, array $data)
    {
        session([$key => array_merge($data, ['timestamp' => now()->timestamp])]);
    }

    /**
     * Delete a user
     */
    public function deleteUser(User $user)
    {
        if ($user->id == 1) {
            throw new \Exception('Root Super Admin (ID 1) tidak boleh dihapus!');
        }

        return $user->delete();
    }
}
