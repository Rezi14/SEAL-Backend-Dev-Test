<?php

namespace Database\Seeders;

use App\Domain\Enums\UserRole;
use App\Infrastructure\Persistence\Models\LeaveBalance;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->format('Y');
        $annualQuota = (int) config('leave.annual_quota', 12);

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@seal.local'],
            [
                'name' => 'HR Admin SEAL',
                'password' => Hash::make('Admin123!'),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        $employees = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@seal.local',
                'password' => Hash::make('Employee123!'),
                'role' => UserRole::Employee,
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti@seal.local',
                'password' => Hash::make('Employee123!'),
                'role' => UserRole::Employee,
                'email_verified_at' => now(),
            ],
        ];

        LeaveBalance::query()->firstOrCreate(
            ['user_id' => $admin->id, 'year' => $year],
            ['annual_quota' => $annualQuota, 'used_days' => 0],
        );

        foreach ($employees as $employeeData) {
            $employee = User::query()->updateOrCreate(
                ['email' => $employeeData['email']],
                $employeeData,
            );

            LeaveBalance::query()->firstOrCreate(
                ['user_id' => $employee->id, 'year' => $year],
                ['annual_quota' => $annualQuota, 'used_days' => 0],
            );
        }
    }
}
