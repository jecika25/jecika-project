<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
            $request->session()->regenerate();
            
            // Simpan waktu login di session
            session(['last_login' => now()->format('d M Y, H:i')]);

            $user = Auth::user();

            if ($user->role === 'Admin') {
                return redirect()->intended(route('admin.menu.index'))
                    ->with('success', 'Selamat Datang kembali, ' . $user->name . '! (Role: ' . $user->role . ')');
            }

            return redirect()->intended(route('guest.home'))
                ->with('success', 'Selamat Datang, ' . $user->name . '! Anda login sebagai ' . $user->role . '.');
        }

        return back()
            ->with('error', 'Email/Username atau Password tidak cocok!')
            ->withInput();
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

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'Pelanggan', // Otomatis role Pelanggan
        ]);

        return redirect()->route('login')
            ->with('success', 'Registrasi berhasil! Akun Anda aktif dengan role "Pelanggan". Silakan login.');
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
