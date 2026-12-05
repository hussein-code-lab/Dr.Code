<?php

namespace App\Policies;

use App\Models\Admin;
use Spatie\Activitylog\Models\Activity;

class ActivityPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->hasRole('super_admin');
    }

    public function view(Admin $admin, Activity $activity): bool
    {
        return $admin->hasRole('super_admin');
    }

    public function create(Admin $admin): bool
    {
        return false;
    }

    public function update(Admin $admin, Activity $activity): bool
    {
        return false;
    }

    public function delete(Admin $admin, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(Admin $admin): bool
    {
        return false;
    }
}
