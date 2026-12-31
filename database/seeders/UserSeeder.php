<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Operator Demo', 'email' => 'operator@example.com', 'role' => 'operator'],
            ['name' => 'Verifikator Demo', 'email' => 'verifikator@example.com', 'role' => 'verifikator'],
            ['name' => 'Viewer Demo', 'email' => 'viewer@example.com', 'role' => 'viewer'],
        ];
        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u + ['password' => 'password']);
        }
    }
}
