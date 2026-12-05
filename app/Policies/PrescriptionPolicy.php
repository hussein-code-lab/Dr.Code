<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Prescription;

class PrescriptionPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_prescription');
    }

    public function view(Admin $admin, Prescription $prescription): bool
    {
        return $admin->can('view_prescription');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_prescription');
    }

    public function update(Admin $admin, Prescription $prescription): bool
    {
        return $admin->can('update_prescription');
    }

    public function delete(Admin $admin, Prescription $prescription): bool
    {
        return $admin->can('delete_prescription');
    }

    public function print(Admin $admin, Prescription $prescription): bool
    {
        return $admin->can('print_prescription');
    }
}
