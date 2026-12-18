<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\WelcomeUser;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     */
    public function showLogin()
    {
        return view('layouts.guest.login');
    }

    /**
     * Memproses login menggunakan Auth::attempt.
     * Otomatis membaca role dan menampilkan nama role.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $input = $request->input('username');
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Cek login via email atau name/username
        $attemptEmail = Auth::attempt(['email' => $input, 'password' => $password], $remember);
        $attemptName  = !$attemptEmail && Auth::attempt(['name' => $input, 'password' => $password], $remember);

        if ($attemptEmail || $attemptName) {
            return $this->completeLogin($request, Auth::user());
        }

        return back()
            ->with('error', 'Email/Username atau Password tidak cocok!')
            ->withInput();
    }

    /**
     * Mengarahkan user ke halaman autentikasi Google.
     */
    public function redirectToGoogle(Request $request)
    {
        $redirectUrl = config('services.google.redirect');
        $redirectHost = parse_url($redirectUrl, PHP_URL_HOST);

        // Samakan host request dengan host callback agar session state OAuth tidak mismatch (localhost vs 127.0.0.1)
        if ($redirectHost && $request->getHost() !== $redirectHost) {
            $scheme = parse_url($redirectUrl, PHP_URL_SCHEME) ?: $request->getScheme();
            $port = parse_url($redirectUrl, PHP_URL_PORT);
            $targetBase = $scheme . '://' . $redirectHost . ($port ? ':' . $port : '');

            return redirect()->away($targetBase . $request->getRequestUri());
        }

        return $this->googleDriver()->redirect();
    }

    /**
     * Menangani callback dari Google setelah autentikasi.
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = $this->googleDriver()->user();
        } catch (\Exception $e) {
            Log::error('Google OAuth callback error', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            $errorMessage = config('app.debug')
                ? 'Login dengan Google gagal: ' . ($e->getMessage() ?: get_class($e))
                : 'Login dengan Google gagal atau dibatalkan.';

            return redirect()->route('login')
                ->with('error', $errorMessage);
        }

        $email_user = $googleUser->email;

        if (!$email_user) {
            return redirect()->route('login')
                ->with('error', 'Email dari akun Google tidak tersedia.');
        }

        $user = User::where('email', $email_user)->first();

        if (!$user) {
            $user = User::create([
                'name'     => $googleUser->name ?? $googleUser->nickname ?? 'Pengguna Google',
                'email'    => $email_user,
                'password' => Hash::make(Str::random(24)),
                'role'     => 'Pelanggan',
            ]);
        }

        Auth::login($user);

        return $this->completeLogin($request, $user);
    }

    /**
     * Inisialisasi driver Socialite Google dengan fallback CA bundle Laragon jika php.ini curl.cainfo tidak valid.
     */
    private function googleDriver()
    {
        $driver = Socialite::driver('google');
        $caInfo = ini_get('curl.cainfo');

        if (!$caInfo || !file_exists($caInfo)) {
            $laragonCa = dirname(PHP_BINARY, 4) . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem';
            if (file_exists($laragonCa)) {
                $driver->setHttpClient(new Client([
                    'verify' => $laragonCa,
                ]));
            }
        }

        return $driver;
    }

    /**
     * Menyelesaikan proses login (regenerasi session & redirect sesuai role).
     */
    private function completeLogin(Request $request, User $user)
    {
        $request->session()->regenerate();

        // Simpan waktu login di session
        session(['last_login' => now()->format('d M Y, H:i')]);

        if ($user->role === 'Admin') {
            return redirect()->intended(route('admin.menu.index'))
                ->with('success', 'Selamat Datang kembali, ' . $user->name . '! (Role: ' . $user->role . ')');
        }

        return redirect()->intended(route('guest.home'))
            ->with('success', 'Selamat Datang, ' . $user->name . '! Anda login sebagai ' . $user->role . '.');
    }

    /**
     * Menampilkan halaman registrasi pelanggan.
     */
    public function showRegister()
    {
        return view('layouts.guest.register');
    }

    /**
     * Memproses registrasi akun baru.
     * Sesuai ketentuan dosen: User otomatis mendapatkan role "Pelanggan".
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ], [
            'name.required'     => 'Nama lengkap wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email ini sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 6 karakter.',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'Pelanggan', // Otomatis role Pelanggan
        ]);

        try {
            $user->notify(new WelcomeUser());
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email WelcomeUser saat registrasi: ' . $e->getMessage());
        }

        return redirect()->route('login')
            ->with('success', 'Registrasi berhasil! Akun Anda aktif dengan role "Pelanggan". Silakan cek email Anda dan login.');
    }

    /**
     * Menampilkan halaman Lupa Password.
     */
    public function showForgotPassword()
    {
        return view('layouts.guest.forgot_password');
    }

    /**
     * Memproses reset password dengan password baru.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email'                 => 'required|email|exists:users,email',
            'password'              => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required',
        ], [
            'email.required'                 => 'Alamat email wajib diisi.',
            'email.email'                    => 'Format email tidak valid.',
            'email.exists'                   => 'Email tersebut tidak terdaftar di sistem kami.',
            'password.required'              => 'Password baru wajib diisi.',
            'password.min'                   => 'Password minimal 6 karakter.',
            'password.confirmed'             => 'Konfirmasi password baru tidak cocok.',
            'password_confirmation.required' => 'Ulangi password baru untuk konfirmasi.',
        ]);

        $user = User::where('email', $request->email)->first();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('login')
            ->with('success', 'Password untuk akun ' . $user->email . ' berhasil direset! Silakan login dengan password baru.');
    }

    /**
     * Memproses logout user secara aman.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar (Logout).');
    }
}
