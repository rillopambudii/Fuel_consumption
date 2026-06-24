<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo agar tombol login bisa langsung dicoba.
 * Ganti / hapus untuk produksi.
 *   email    : admin@sadewa.test
 *   password : password
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@sadewa.test'],
            ['name' => 'Operator SADEWA', 'password' => Hash::make('password')],
        );
    }
}
