<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PrescriptionTemplate;

class PrescriptionTemplatePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_prescription_template');
    }

    public function view(Admin $admin, PrescriptionTemplate $prescriptionTemplate): bool
    {
        return $admin->can('view_prescription_template');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_prescription_template');
    }

    public function update(Admin $admin, PrescriptionTemplate $prescriptionTemplate): bool
    {
        return $admin->can('update_prescription_template');
    }

    public function delete(Admin $admin, PrescriptionTemplate $prescriptionTemplate): bool
    {
        return $admin->can('delete_prescription_template');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_prescription_template');
    }
}
