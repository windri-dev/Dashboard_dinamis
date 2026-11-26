<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class PasswordChangeVerificationController extends Controller
{
    /**
     * Menampilkan form verifikasi 2FA untuk perubahan password
     */
    public function showVerificationForm()
    {
        // Cek apakah ada pending password change di session
        if (! session()->has('pending_password_change')) {
            return redirect()->route('settings.users.password.change')
                ->with('error', 'Tidak ada perubahan password yang menunggu verifikasi.');
        }

        $pendingChange = session('pending_password_change');

        // Cek apakah session sudah expired (lebih dari 10 menit)
        if (now()->timestamp - $pendingChange['timestamp'] > 600) {
            session()->forget('pending_password_change');

            return redirect()->route('settings.users.password.change')
                ->with('error', 'Session verifikasi telah expired. Silakan coba lagi.');
        }

        return view('dashboard.user.verify-password-change', [
            'pendingChange' => $pendingChange,
        ]);
    }

    /**
     * Memproses verifikasi 2FA dan melakukan update password
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ], [
            'code.required' => 'Kode 2FA wajib diisi.',
            'code.digits' => 'Kode 2FA harus 6 digit.',
        ]);

        // Cek apakah ada pending password change
        if (! session()->has('pending_password_change')) {
            return redirect()->route('settings.users.password.change')
                ->with('error', 'Tidak ada perubahan password yang menunggu verifikasi.');
        }

        $pendingChange = session('pending_password_change');

        // Cek session expiry
        if (now()->timestamp - $pendingChange['timestamp'] > 600) {
            session()->forget('pending_password_change');

            return redirect()->route('settings.users.password.change')
                ->with('error', 'Session verifikasi telah expired. Silakan coba lagi.');
        }

        // Verifikasi kode 2FA
        $google2fa = new Google2FA;
        $currentUser = Auth::user();

        if (! $google2fa->verifyKey($currentUser->google2fa_secret, $request->code)) {
            return back()->with('error', 'Kode 2FA tidak valid. Silakan coba lagi.');
        }

        // Kode valid, lakukan update password
        try {
            $user = Auth::user();

            // Update password
            $user->password = Hash::make($pendingChange['new_password']);
            $user->save();

            // Clear session
            session()->forget('pending_password_change');

            return redirect()->route('settings.users.password.change')
                ->with('success', 'Password berhasil diubah setelah verifikasi 2FA!');

        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Membatalkan proses perubahan password
     */
    public function cancel()
    {
        session()->forget('pending_password_change');

        return redirect()->route('settings.users.password.change')
            ->with('info', 'Perubahan password dibatalkan.');
    }
}
