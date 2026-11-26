<?php

namespace App\Http\Controllers;

use App\Models\Roles;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class RoleChangeVerificationController extends Controller
{
    /**
     * Menampilkan form verifikasi 2FA untuk perubahan role
     */
    public function showVerificationForm()
    {
        // Cek apakah ada pending role change di session
        if (! session()->has('pending_role_change')) {
            return redirect()->route('settings.users.index')
                ->with('error', 'Tidak ada perubahan role yang menunggu verifikasi.');
        }

        $pendingChange = session('pending_role_change');

        // Cek apakah session sudah expired (lebih dari 10 menit)
        if (now()->timestamp - $pendingChange['timestamp'] > 600) {
            session()->forget('pending_role_change');

            return redirect()->route('settings.users.index')
                ->with('error', 'Session verifikasi telah expired. Silakan coba lagi.');
        }

        $user = User::with('role')->find($pendingChange['user_id']);
        $newRole = Roles::find($pendingChange['new_role_id']);

        if (! $user || ! $newRole) {
            session()->forget('pending_role_change');

            return redirect()->route('settings.users.index')
                ->with('error', 'Data user atau role tidak ditemukan.');
        }

        return view('dashboard.user.verify-role-change', [
            'user' => $user,
            'newRole' => $newRole,
            'pendingChange' => $pendingChange,
        ]);
    }

    /**
     * Memproses verifikasi 2FA dan melakukan update role
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ], [
            'code.required' => 'Kode 2FA wajib diisi.',
            'code.digits' => 'Kode 2FA harus 6 digit.',
        ]);

        // Cek apakah ada pending role change
        if (! session()->has('pending_role_change')) {
            return redirect()->route('settings.users.index')
                ->with('error', 'Tidak ada perubahan role yang menunggu verifikasi.');
        }

        $pendingChange = session('pending_role_change');

        // Cek session expiry
        if (now()->timestamp - $pendingChange['timestamp'] > 600) {
            session()->forget('pending_role_change');

            return redirect()->route('settings.users.index')
                ->with('error', 'Session verifikasi telah expired. Silakan coba lagi.');
        }

        // Verifikasi kode 2FA
        $google2fa = new Google2FA;
        $currentUser = auth()->user();

        if (! $google2fa->verifyKey($currentUser->google2fa_secret, $request->code)) {
            return back()->with('error', 'Kode 2FA tidak valid. Silakan coba lagi.');
        }

        // Kode valid, lakukan update
        try {
            $user = User::find($pendingChange['user_id']);

            if (! $user) {
                session()->forget('pending_role_change');

                return redirect()->route('settings.users.index')
                    ->with('error', 'User tidak ditemukan.');
            }

            // Update role
            $user->role_id = $pendingChange['new_role_id'];

            // Update username jika ada perubahan
            if ($pendingChange['username'] && $pendingChange['username'] != $user->username) {
                $user->username = $pendingChange['username'];
            }

            // Update password jika ada
            if ($pendingChange['password']) {
                $user->password = Hash::make($pendingChange['password']);
            }

            $user->save();

            // Clear session
            session()->forget('pending_role_change');

            return redirect()->route('settings.users.index')
                ->with('success', 'Role user berhasil diubah setelah verifikasi 2FA!');

        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Membatalkan proses perubahan role
     */
    public function cancel()
    {
        session()->forget('pending_role_change');

        return redirect()->route('settings.users.index')
            ->with('info', 'Perubahan role dibatalkan.');
    }
}
