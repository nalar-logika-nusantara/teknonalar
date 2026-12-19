<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateEditor extends Command
{
    protected $signature = 'teknonalar:admin';
    protected $description = 'Buat akun admin pertama TeknoNalar melalui terminal lokal';

    public function handle(): int
    {
        if (!$this->input->isInteractive() || User::where('is_admin', true)->exists()) {
            $this->error('Perintah interaktif ini hanya untuk database tanpa akun admin.');
            return self::FAILURE;
        }

        $email = $this->ask('Alamat email admin');
        $password = $this->secret('Kata sandi (minimal 12 karakter, huruf besar dan kecil, angka, serta simbol)');
        $check = Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($check->fails()) {
            $this->error($check->errors()->first());
            return self::FAILURE;
        }
        if ($password !== $this->secret('Ulangi kata sandi')) {
            $this->error('Konfirmasi kata sandi tidak cocok.');
            return self::FAILURE;
        }

        User::create([
            'name' => 'Admin TeknoNalar',
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
            'email_verified' => true,
            'is_active' => true,
        ]);
        $this->info('Admin berhasil dibuat. Silakan masuk melalui /admin-login.');
        return self::SUCCESS;
    }
}
