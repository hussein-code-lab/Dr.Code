<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Medicine;

class MedicinePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_medicine');
    }

    public function view(Admin $admin, Medicine $medicine): bool
    {
        return $admin->can('view_medicine');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_medicine');
    }

    public function update(Admin $admin, Medicine $medicine): bool
    {
        return $admin->can('update_medicine');
    }

    public function delete(Admin $admin, Medicine $medicine): bool
    {
        return $admin->can('delete_medicine');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_medicine');
    }
}
