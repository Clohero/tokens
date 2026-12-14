<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $users = [
            ['name' => 'Анна Смирнова', 'email' => 'anna@example.com'],
            ['name' => 'Игорь Петров', 'email' => 'igor@example.com'],
            ['name' => 'Мария Иванова', 'email' => 'maria@example.com'],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                ['name' => $user['name'], 'password' => 'password']
            );
        }
    }
}
