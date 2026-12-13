<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\MenuCateringController;
use App\Http\Controllers\PaketCateringController;
use App\Http\Controllers\Guest\MenuGuestController;

/*
|--------------------------------------------------------------------------
| Web Routes - Nala Catering UAS
|--------------------------------------------------------------------------
*/

// 1. Guest / Public Routes
Route::get('/', [MenuCateringController::class, 'guestIndex'])->name('guest.home');
Route::get('/menu', [MenuCateringController::class, 'guestIndex'])->name('guest.menu');
Route::post('/pesan-menu', [MenuCateringController::class, 'submitOrder'])->name('guest.order');
Route::get('/nota/{kode_pesanan}', [MenuCateringController::class, 'showNota'])->name('guest.nota');
// Route untuk Halaman Guest (Daftar Menu Catering)
Route::get('/menu-catering', [MenuGuestController::class, 'index'])->name('guest.menu.index');

// Auth Routes (Soal 1 & Soal 2 & Pertemuan 11)
Route::get('/auth', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login', [AuthController::class, 'showLogin']);
Route::post('/auth', [AuthController::class, 'login'])->name('login.process');
Route::post('/login', [AuthController::class, 'login']);    

// Google OAuth Routes (Pertemuan 12 - Laravel Socialite)
Route::get('/auth/redirect-google', [AuthController::class, 'redirectToGoogle'])->name('redirect.google');
Route::get('/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');

// Route Register Pelanggan
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.process');

// Route Lupa Password & Reset Password via Email
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.update');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset.update');

// Route Logout (Mendukung POST dan GET dari URL browser)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout']);

// 2. Admin Routes (Diproteksi CheckRole:Admin)
Route::prefix('admin')->name('admin.')->middleware(['checkrole:Admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.menu.index');
    });

    Route::resource('menu', MenuCateringController::class);
    Route::resource('pelanggan', PelangganController::class);
    Route::resource('paket', PaketCateringController::class);
    Route::resource('user', UserController::class);

    Route::get('pesanan', [MenuCateringController::class, 'adminOrders'])->name('pesanan.index');
    Route::put('pesanan/{id}', [MenuCateringController::class, 'updateOrderStatus'])->name('pesanan.update');
});