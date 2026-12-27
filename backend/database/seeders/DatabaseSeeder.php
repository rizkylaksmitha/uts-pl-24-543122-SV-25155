<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di berkas .env.');
        }

        // Akun bawaan lama yang password-nya tertulis di repository.
        User::where('email', 'test@example.com')->whereNot('email', $email)->get()
            ->each(function (User $user) {
                $user->tokens()->delete();
                $user->delete();
            });

        // Menjalankan seeder lagi berarti mengganti password admin.
        User::updateOrCreate(['email' => $email], ['name' => 'Admin', 'password' => $password]);
    }
}