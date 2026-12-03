<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@bakechain.com'],
            [
                'name' => 'Admin BakeChain',
                'password' => 'admin12345',
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->command?->info('Akun admin demo tersedia jika belum ada.');
    }
}
