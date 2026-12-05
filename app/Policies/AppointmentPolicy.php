<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Appointment;

class AppointmentPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_appointment');
    }

    public function view(Admin $admin, Appointment $appointment): bool
    {
        return $admin->can('view_appointment');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_appointment');
    }

    public function update(Admin $admin, Appointment $appointment): bool
    {
        return $admin->can('update_appointment');
    }

    public function delete(Admin $admin, Appointment $appointment): bool
    {
        return $admin->can('delete_appointment');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_appointment');
    }

    public function overrideCapacity(Admin $admin): bool
    {
        return $admin->can('override_booking_capacity');
    }
}
