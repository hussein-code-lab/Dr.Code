<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\DoctorSchedule;

class DoctorSchedulePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_doctor_schedule');
    }

    public function view(Admin $admin, DoctorSchedule $doctorSchedule): bool
    {
        return $admin->can('view_doctor_schedule');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_doctor_schedule');
    }

    public function update(Admin $admin, DoctorSchedule $doctorSchedule): bool
    {
        return $admin->can('update_doctor_schedule');
    }

    public function delete(Admin $admin, DoctorSchedule $doctorSchedule): bool
    {
        return $admin->can('delete_doctor_schedule');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_doctor_schedule');
    }
}
