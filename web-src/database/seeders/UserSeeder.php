<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'demo@setia.test'],
            ['name' => 'Tim Retensi', 'password' => Hash::make('setia2026')]);
    }
}
