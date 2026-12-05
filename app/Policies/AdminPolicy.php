<?php

namespace App\Policies;

use App\Models\Admin;

class AdminPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasRole('super_admin');
    }

    public function view(Admin $actor, Admin $target): bool
    {
        return $actor->hasRole('super_admin');
    }

    public function create(Admin $actor): bool
    {
        return $actor->hasRole('super_admin');
    }

    public function update(Admin $actor, Admin $target): bool
    {
        return $actor->hasRole('super_admin');
    }

    public function delete(Admin $actor, Admin $target): bool
    {
        if (! $actor->hasRole('super_admin')) {
            return false;
        }

        if ($actor->id === $target->id) {
            return false;
        }

        if ($target->hasRole('super_admin') && Admin::role('super_admin', 'admin')->count() <= 1) {
            return false;
        }

        return true;
    }

    public function deleteAny(Admin $actor): bool
    {
        return false;
    }
}
