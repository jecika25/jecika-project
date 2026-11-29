<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Admin Pertama (Sesuai instruksi: ditambahkan melalui Seeder)
        User::updateOrCreate(
            ['email' => 'admin@nalacatering.com'],
            [
                'name'     => 'Administrator Nala',
                'password' => Hash::make('admin123'),
                'role'     => 'Admin',
            ]
        );

        // Update akun eksisting agar ber-role Admin
        User::where('email', 'jecika25si@mahasiswa.pcr.ac.id')->update([
            'role' => 'Admin',
        ]);

        // 2. Akun Pelanggan (Untuk pengujian role Pelanggan)
        User::updateOrCreate(
            ['email' => 'pelanggan@nalacatering.com'],
            [
                'name'     => 'Pelanggan Nala',
                'password' => Hash::make('pelanggan123'),
                'role'     => 'Pelanggan',
            ]
        );
    }
}
