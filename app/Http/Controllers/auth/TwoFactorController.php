<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    /**
     * Tampilkan halaman setup 2FA
     */
    public function showSetup()
    {
        $user = Auth::user();
        $google2fa = new Google2FA;

        if ($user->google2fa_secret) {
            return view('auth.2fa_setup', [
                'enabled' => true,
            ]);
        }

        // Generate secret baru jika belum ada di session
        $secret = session('2fa_secret') ?: $google2fa->generateSecretKey();
        session(['2fa_secret' => $secret]);

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->username,
            $secret
        );

        // Generate QR Code SVG menggunakan BaconQrCode
        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);
        $qrCodeSvg = $writer->writeString($qrCodeUrl);

        return view('auth.2fa_setup', [
            'enabled' => false,
            'qrCodeSvg' => $qrCodeSvg,
            'secret' => $secret,
        ]);
    }

    /**
     * Ambil status 2FA (untuk modal AJAX)
     */
    public function getStatus()
    {
        $user = Auth::user();
        $google2fa = new Google2FA;

        $enabled = (bool) $user->google2fa_secret;
        $qrCodeSvg = null;
        $secret = null;

        if (! $enabled) {
            $secret = session('2fa_secret') ?: $google2fa->generateSecretKey();
            session(['2fa_secret' => $secret]);

            $qrCodeUrl = $google2fa->getQRCodeUrl(
                config('app.name'),
                $user->username,
                $secret
            );

            $renderer = new ImageRenderer(
                new RendererStyle(200),
                new SvgImageBackEnd
            );
            $writer = new Writer($renderer);
            $qrCodeSvg = $writer->writeString($qrCodeUrl);
        }

        return response()->json([
            'enabled' => $enabled,
            'qrCodeSvg' => $qrCodeSvg,
            'secret' => $secret,
        ]);
    }

    /**
     * Aktifkan 2FA setelah verifikasi kode pertama
     */
    public function enable(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $user = Auth::user();
        $google2fa = new Google2FA;
        $secret = session('2fa_secret');

        if ($google2fa->verifyKey($secret, $request->code)) {
            $user->google2fa_secret = $secret;
            $user->save();

            session()->forget('2fa_secret');

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Keamanan 2FA telah diaktifkan!']);
            }

            return redirect()->route('dashboard.analytics')->with('success', 'Keamanan 2FA telah diaktifkan!');
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'error' => 'Otoritasi gagal.'], 422);
        }

        return back()->with('error', 'Otoritasi gagal.');
    }

    /**
     * Matikan 2FA (memerlukan verifikasi kode 2FA)
     */
    public function disable(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ], [
            'code.required' => 'Kode 2FA wajib diisi untuk menonaktifkan 2FA.',
            'code.size' => 'Kode 2FA harus 6 digit.',
        ]);

        $user = Auth::user();

        // Verifikasi kode 2FA sebelum menonaktifkan
        $google2fa = new Google2FA;

        if (! $google2fa->verifyKey($user->google2fa_secret, $request->code)) {
            return back()->with('error', 'Kode 2FA tidak valid. Gagal menonaktifkan 2FA.');
        }

        // Kode valid, nonaktifkan 2FA
        $user->google2fa_secret = null;
        $user->save();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Keamanan 2FA telah dinonaktifkan.']);
        }

        return back()->with('success', 'Keamanan 2FA telah dinonaktifkan.');
    }

    /**
     * Tampilkan halaman verifikasi 2FA saat login
     */
    public function showVerify()
    {
        // Pastikan user ada di session sementara (login tahap 1 selesai)
        if (! session()->has('2fa_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.2fa_verify');
    }

    /**
     * Verifikasi kode 2FA saat login
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $maxAttempts = 3;
        $key = '2fa_verify|'.$request->ip();
        $remaining = \Illuminate\Support\Facades\RateLimiter::remaining($key, $maxAttempts);

        $userId = session('2fa_user_id');
        $user = User::findOrFail($userId);

        $google2fa = new Google2FA;

        if ($google2fa->verifyKey($user->google2fa_secret, $request->code)) {
            Auth::login($user);
            session()->forget('2fa_user_id');
            session()->regenerate();
            \Illuminate\Support\Facades\RateLimiter::clear($key);

            return redirect()->intended('/dashboard');
        }

        $attemptsLeft = $remaining - 1;
        $note = $attemptsLeft > 0
            ? " (Sisa percobaan: {$attemptsLeft})"
            : ' (Ini adalah percobaan terakhir Anda sebelum diblokir)';

        return back()->with('error', 'Otoritasi gagal.'.$note);
    }
}
