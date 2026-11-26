<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Roles;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index()
    {
        $users = User::with('role')->get();

        return view('dashboard.user.user', compact('users'));
    }

    public function create()
    {
        $roles = Roles::all();

        return view('dashboard.user.create', compact('roles'));
    }

    public function store(StoreUserRequest $request)
    {
        $this->userService->createUser($request->validated());

        return redirect()->route('settings.users.index')->with('success', 'Akun Telah Terdaftar!');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        if ($user->id == 1) {
            return redirect()->route('settings.users.index')->with('error', 'Super Admin tidak dapat diubah!');
        }

        $roles = Roles::all();

        return view('dashboard.user.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = User::findOrFail($id);
        if ($user->id == 1) {
            return redirect()->route('settings.users.index')->with('error', 'Super Admin tidak dapat diubah!');
        }

        $validated = $request->validated();

        // 2FA Logic for Role Change
        if (isset($validated['role_id']) && $validated['role_id'] != $user->role_id) {
            if (auth()->user()->google2fa_secret) {
                $this->userService->prepare2faPending('pending_role_change', [
                    'user_id' => $id,
                    'old_role_id' => $user->role_id,
                    'new_role_id' => $validated['role_id'],
                    'username' => $validated['username'] ?? $user->username,
                    'password' => $validated['password'] ?? null,
                ]);

                return redirect()->route('settings.users.verify-role-change')
                    ->with('info', 'Verifikasi 2FA diperlukan untuk mengubah role user.');
            }
        }

        try {
            $this->userService->updateUser($user, $validated);

            return redirect()->route('settings.users.index')->with('success', 'Data berhasil diperbarui!');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $this->userService->deleteUser($user);

            return redirect()->route('settings.users.index')->with('success', 'Data berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->route('settings.users.index')->with('error', $e->getMessage());
        }
    }

    public function changePassword()
    {
        return view('dashboard.user.updatepassword', ['iconname' => 'Ubah Password']);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'passlama' => 'required',
            'passbaru' => 'required|min:8|different:passlama',
            'passbaru_confirmation' => 'required|same:passbaru',
        ]);

        $user = Auth::user();
        if (! Hash::check($request->passlama, $user->password)) {
            return redirect()->back()->with('error', 'Kata sandi salah!');
        }

        if ($user->google2fa_secret) {
            $this->userService->prepare2faPending('pending_password_change', [
                'user_id' => $user->id,
                'new_password' => $request->passbaru,
            ]);

            return redirect()->route('settings.users.verify-password-change')
                ->with('info', 'Verifikasi 2FA diperlukan untuk mengubah password Anda.');
        }

        $this->userService->updatePassword($user, $request->passbaru);

        return redirect()->back()->with('success', 'Password berhasil diperbarui!');
    }
}
