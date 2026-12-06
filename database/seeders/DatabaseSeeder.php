<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ClinicSettingSeeder::class,
            MedicineSeeder::class,
            ServiceSeeder::class,
            DoctorScheduleSeeder::class,
            PrescriptionTemplateSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
            ]
        );

        $superAdmin = Admin::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'مدير العيادة',
                'password' => Hash::make('123456789'),
            ]
        );
        $superAdmin->syncRoles(['super_admin']);

        $doctor = Admin::firstOrCreate(
            ['email' => 'doctor@admin.com'],
            [
                'name' => 'د. أحمد محمود',
                'password' => Hash::make('123456789'),
            ]
        );
        $doctor->syncRoles(['doctor']);

        $receptionist = Admin::firstOrCreate(
            ['email' => 'reception@admin.com'],
            [
                'name' => 'موظف الاستقبال',
                'password' => Hash::make('123456789'),
            ]
        );
        $receptionist->syncRoles(['receptionist']);

        $accountant = Admin::firstOrCreate(
            ['email' => 'accountant@admin.com'],
            [
                'name' => 'المحاسب المالي',
                'password' => Hash::make('123456789'),
            ]
        );
        $accountant->syncRoles(['accountant']);

        $this->call([
            DemoClinicSeeder::class,
        ]);
    }
}
