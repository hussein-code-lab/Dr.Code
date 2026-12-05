<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Service;

class ServicePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_service');
    }

    public function view(Admin $admin, Service $service): bool
    {
        return $admin->can('view_service');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_service');
    }

    public function update(Admin $admin, Service $service): bool
    {
        return $admin->can('update_service');
    }

    public function delete(Admin $admin, Service $service): bool
    {
        return $admin->can('delete_service');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_service');
    }
}
