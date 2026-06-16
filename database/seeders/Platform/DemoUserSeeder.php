<?php

declare(strict_types=1);

namespace Database\Seeders\Platform;

use App\Models\Platform\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo User Seeder
 *
 * Creates demo admin users for local development.
 * Uses fake credentials - DO NOT use in production.
 */
class DemoUserSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin User',
                'email' => 'admin@konex.local',
                'role' => 'admin',
            ],
            [
                'name' => 'Operator User',
                'email' => 'operator@konex.local',
                'role' => 'operator',
            ],
            [
                'name' => 'Viewer User',
                'email' => 'viewer@konex.local',
                'role' => 'viewer',
            ],
        ];

        foreach ($users as $userData) {
            User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => Hash::make(self::DEMO_PASSWORD),
                    'email_verified_at' => now(),
                ]
            );

            $this->command->info("User created: {$userData['email']} / password: " . self::DEMO_PASSWORD);
        }

        $this->command->warn('WARNING: These are demo credentials. Change them in production!');
    }
}
