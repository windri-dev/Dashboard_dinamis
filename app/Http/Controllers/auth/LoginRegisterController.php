<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Roles;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;

class LoginRegisterController extends Controller
{
    /**
     * AUTENTIKASI USER
     */

    /**
     * Menampilkan form login
     *
     * @return \Illuminate\View\View
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Menangani proses login
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $maxAttempts = 5;
        $key = 'login|'.$request->ip();
        $remaining = \Illuminate\Support\Facades\RateLimiter::remaining($key, $maxAttempts);

        // Debug: Check if user exists
        $user = User::where('username', $credentials['username'])->first();

        $fail = function ($msg) use ($remaining) {
            $attemptsLeft = $remaining - 1;
            $note = $attemptsLeft > 0
                ? " (Sisa percobaan: {$attemptsLeft})"
                : ' (Ini adalah percobaan terakhir Anda)';

            return back()->with('error', $msg.$note);
        };

        if (! $user) {
            return $fail('Username tidak ditemukan.');
        }

        // Check password first before Auth::attempt
        if (! Hash::check($credentials['password'], $user->password)) {
            return $fail('Password tidak valid.');
        }

        // Check if 2FA is enabled for this user
        if ($user->google2fa_secret) {
            // Store user ID in session temporarily (for pre-2fa state)
            session(['2fa_user_id' => $user->id]);

            return redirect()->route('2fa.verify');
        }

        // Proceed with normal login if 2FA is not enabled
        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            \Illuminate\Support\Facades\RateLimiter::clear($key);

            return redirect()->intended('/dashboard');
        }

        // Jika autentikasi gagal
        return $fail('Username atau password tidak valid.');
    }

    /**
     * Logout user
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * REGISTRASI USER
     */

    /**
     * Menampilkan form register
     *
     * @return \Illuminate\View\View
     */
    // public function showRegisterForm()
    // {
    //     return view('auth.register');
    // }

    /**
     * Menangani proses registrasi
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    // public function register(Request $request)
    // {
    //     // Validasi input
    //     $request->validate([
    //         'id_card' => 'required|string|max:250|unique:users,id_card',
    //         'jabatan' => 'required|string|max:250',
    //         'nama' => 'required|string|max:250',
    //         'username' => 'required|string|max:250|unique:users,username',
    //         'password' => 'required|string|min:6|confirmed',
    //     ]);

    //     // Cari role default
    //     $defaultRole = Roles::where('role', 'user')->first();

    //     if (!$defaultRole) {
    //         return Redirect::back()->with('error', 'Default role "user" is not defined. Please contact the administrator.');
    //     }

    //     // Buat user baru
    //     $user = User::create([
    //         'id_card' => $request->id_card,
    //         'jabatan' => $request->jabatan,
    //         'nama' => $request->nama,
    //         'username' => $request->username,
    //         'password' => Hash::make($request->password),
    //         'role_id' => $defaultRole->id,
    //     ]);

    //     return redirect()->route('login')
    //         ->withSuccess('Akun Telah Terdaftar! Silakan login dengan akun baru Anda.');
    // }
}
