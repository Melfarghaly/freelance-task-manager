<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name'        => 'مدير النظام',
            'email'       => 'admin@taskmanager.com',
            'password'    => Hash::make('password'),
            'role'        => 'admin',
            'hourly_rate' => 50.00,
        ]);

        // Sample clients
        $clientsData = [
            ['name' => 'أحمد محمد', 'email' => 'client1@example.com'],
            ['name' => 'شركة النجم', 'email' => 'client2@example.com'],
        ];

        foreach ($clientsData as $c) {
            User::create([
                'name'     => $c['name'],
                'email'    => $c['email'],
                'password' => Hash::make('password'),
                'role'     => 'client',
            ]);
        }
    }
}
