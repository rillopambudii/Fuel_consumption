<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * AuthController
 * ----------------------------------------------------------------------------
 * Login/logout sederhana terhadap tabel `users` (Authenticatable bawaan).
 * Sengaja minimal: tidak ada register/reset di sini — dashboard memang
 * dipakai internal. Tambahkan bila perlu.
 */
class AuthController extends Controller
{
    /** Tampilkan form login. */
    public function show(): View
    {
        return view('auth.login');
    }

    /** Proses login; sukses -> dashboard, gagal -> kembali dengan error. */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('fuel.index'));
    }

    /** Logout + invalidasi sesi. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
