<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\DoctorException;

class DoctorExceptionPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_doctor_exception');
    }

    public function view(Admin $admin, DoctorException $doctorException): bool
    {
        return $admin->can('view_doctor_exception');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_doctor_exception');
    }

    public function update(Admin $admin, DoctorException $doctorException): bool
    {
        return $admin->can('update_doctor_exception');
    }

    public function delete(Admin $admin, DoctorException $doctorException): bool
    {
        return $admin->can('delete_doctor_exception');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_doctor_exception');
    }
}
