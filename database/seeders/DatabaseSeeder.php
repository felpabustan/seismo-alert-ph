<?php

namespace Database\Seeders;

use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@seismoalert.ph'],
            [
                'name' => 'SeismoAlert Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'phone_number' => '+639171234567',
                'latitude' => 14.5995,
                'longitude' => 120.9842,
                'address' => 'Manila, Metro Manila, Philippines',
                'alert_radius_km' => 100,
                'is_admin' => true,
            ],
        );

        $testUser = User::query()->updateOrCreate(
            ['email' => 'test@seismoalert.ph'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'phone_number' => '+639181234567',
                'latitude' => 6.1164,
                'longitude' => 125.1716,
                'address' => 'General Santos City, South Cotabato, Philippines',
                'alert_radius_km' => 150,
                'is_admin' => false,
            ],
        );

        $familyMembers = [
            ['name' => 'Maria Santos', 'phone_number' => '+639191111111', 'relationship' => 'Spouse'],
            ['name' => 'Juan Santos', 'phone_number' => '+639192222222', 'relationship' => 'Son'],
            ['name' => 'Rosa Reyes', 'phone_number' => '+639193333333', 'relationship' => 'Mother'],
        ];

        foreach ($familyMembers as $member) {
            FamilyMember::query()->updateOrCreate(
                [
                    'user_id' => $testUser->id,
                    'phone_number' => $member['phone_number'],
                ],
                [
                    'name' => $member['name'],
                    'relationship' => $member['relationship'],
                ],
            );
        }

        unset($admin);
    }
}
