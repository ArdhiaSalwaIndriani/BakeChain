<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class PemilikSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'pemilik@bakechain.com'],
            [
                'name' => 'Pemilik BakeChain',
                'password' => 'bakechain12345',
                'role' => User::ROLE_PEMILIK,
            ]
        );
    }
}
