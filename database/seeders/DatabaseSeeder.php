<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Hanya satu akun superadmin yang dibuat. Akun admin dan pelapor
     * dibuat melalui menu Manajemen Pengguna di panel superadmin.
     */
    public function run(): void
    {
        $superadmin = User::query()->firstOrNew([
            'email' => 'penanggungjawab@unpam.ac.id',
        ]);

        $superadmin->fill([
            'name' => 'Dr. Hendra Wijaya',
            'role' => User::ROLE_SUPERADMIN,
            'bidang' => 'Operasional Kampus',
            'password' => 'password',
        ]);

        $superadmin->forceFill(['email_verified_at' => now()])->save();
    }
}
