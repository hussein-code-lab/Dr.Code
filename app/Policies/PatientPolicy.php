<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Patient;

class PatientPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_patient');
    }

    public function view(Admin $admin, Patient $patient): bool
    {
        return $admin->can('view_patient');
    }

    public function viewMedicalRecord(Admin $admin, Patient $patient): bool
    {
        return $admin->hasRole('super_admin')
            || $admin->hasRole('doctor')
            || $admin->can('view_any_consultation')
            || $admin->can('view_any_patient_vitals');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_patient');
    }

    public function update(Admin $admin, Patient $patient): bool
    {
        return $admin->can('update_patient');
    }

    public function delete(Admin $admin, Patient $patient): bool
    {
        return $admin->can('delete_patient');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_patient');
    }
}
