<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Consultation;

class ConsultationPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_consultation');
    }

    public function view(Admin $admin, Consultation $consultation): bool
    {
        return $admin->can('view_consultation');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_consultation');
    }

    public function update(Admin $admin, Consultation $consultation): bool
    {
        return $admin->can('update_consultation');
    }

    public function delete(Admin $admin, Consultation $consultation): bool
    {
        return $admin->can('delete_consultation');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_consultation');
    }
}
