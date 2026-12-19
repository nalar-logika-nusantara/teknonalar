<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (!User::where('is_admin', true)->exists()) {
            $this->command?->info('Buat akun admin pertama dengan php artisan teknonalar:admin.');
        }
    }
}
