<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@tukio.test',
                'role' => UserRole::Superadmin,
            ],
            [
                'name' => 'System Admin',
                'email' => 'admin@tukio.test',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Community Moderator',
                'email' => 'moderator@tukio.test',
                'role' => UserRole::Moderator,
            ],
            [
                'name' => 'Regular User',
                'email' => 'user@tukio.test',
                'role' => UserRole::User,
            ],
            [
                'name' => 'Community Champion',
                'email' => 'champion@tukio.test',
                'role' => UserRole::CommunityChampion,
            ],
            [
                'name' => 'M&E Officer',
                'email' => 'meofficer@tukio.test',
                'role' => UserRole::MeOfficer,
            ],
            [
                'name' => 'Sub-County DCS Officer',
                'email' => 'subcountydcs@tukio.test',
                'role' => UserRole::SubCountyDcs,
            ],
            [
                'name' => 'OMDC Officer',
                'email' => 'omdc@tukio.test',
                'role' => UserRole::Omdc,
            ],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
