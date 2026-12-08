<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the vocational LMS login portal.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @throws ValidationException
     */
    public function login(Request $request): RedirectResponse
    {
        $loginInput = trim((string) ($request->input('login') ?? $request->input('email', '')));

        $request->validate([
            'email' => 'required_without:login|string',
            'login' => 'nullable|string',
            'password' => 'required|string',
        ], [
            'email.required_without' => 'Alamat email atau NIS siswa wajib diisi.',
            'email.required' => 'Alamat email atau NIS siswa wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $ipKey = 'login-ip:'.$request->ip();
        $userKey = 'login-id:'.Str::lower($loginInput);

        if (RateLimiter::tooManyAttempts($ipKey, 25) || RateLimiter::tooManyAttempts($userKey, 5)) {
            $seconds = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($userKey));
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Support authentication via Email or Student NIS (identifier_number in user profile)
        $candidates = collect();
        $targetUser = User::where('email', Str::lower($loginInput))->first();
        if ($targetUser) {
            $candidates->push($targetUser);
        } else {
            $candidates = User::whereHas('profile', function ($q) use ($loginInput) {
                $q->where('identifier_number', $loginInput);
            })->get();

            if ($candidates->count() > 1) {
                RateLimiter::hit($ipKey, 300);
                RateLimiter::hit($userKey, 900);

                throw ValidationException::withMessages([
                    'email' => 'Kredensial tidak dapat diverifikasi melalui NIS. Silakan masuk menggunakan alamat email Anda.',
                ]);
            }
        }

        $loggedIn = false;
        foreach ($candidates as $candidate) {
            if (Auth::attempt([
                'email' => $candidate->email,
                'password' => $request->input('password'),
            ], $request->boolean('remember'))) {
                $loggedIn = true;
                break;
            }
        }

        if (! $loggedIn) {
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($userKey, 900);

            throw ValidationException::withMessages([
                'email' => 'Kredensial yang diberikan tidak cocok dengan data pengguna kami.',
            ]);
        }

        $user = Auth::user();
        if ($user instanceof User && isset($user->is_active) && ! $user->is_active) {
            Auth::logout();
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($userKey, 900);

            throw ValidationException::withMessages([
                'email' => 'Akun Anda telah dinonaktifkan oleh administrator sekolah. Silakan hubungi pihak sekolah.',
            ]);
        }

        $isSuperuser = $user instanceof User && $user->isSuperuser();
        $schoolIsActive = $user instanceof User
            && ($user->isSuperSchoolAdmin()
                ? $user->effectiveSchool()?->status === 'active'
                : ($user->school_id !== null && $user->school()->where('status', 'active')->exists()));

        if (! $isSuperuser && ! $schoolIsActive) {
            Auth::logout();
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($userKey, 900);

            throw ValidationException::withMessages([
                'email' => 'Kredensial yang diberikan tidak cocok dengan data pengguna kami.',
            ]);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($userKey);
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user && $user->must_change_password) {
            return redirect()->route('password.first_change')
                ->with('warning', 'Demi keamanan akun vokasi Anda, silakan ubah kata sandi awal sebelum melanjutkan.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Berhasil masuk ke sistem Bitanic.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Berhasil keluar dari sistem Bitanic.');
    }
}
