<?php

namespace Database\Seeders;

use App\Enums\DayOfWeek;
use App\Models\DoctorSchedule;
use Illuminate\Database\Seeder;

class DoctorScheduleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DayOfWeek::cases() as $day) {
            DoctorSchedule::updateOrCreate(
                [
                    'doctor_id' => null,
                    'day_of_week' => $day->value,
                ],
                [
                    'start_time' => '16:00:00',
                    'end_time' => '22:00:00',
                    'max_bookings' => $day === DayOfWeek::Friday ? 0 : 25,
                    'slot_duration_minutes' => 15,
                    'is_working_day' => $day !== DayOfWeek::Friday,
                ]
            );
        }
    }
}
