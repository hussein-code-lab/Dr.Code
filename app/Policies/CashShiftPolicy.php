<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\CashShift;

class CashShiftPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_cash_shift');
    }

    public function view(Admin $admin, CashShift $cashShift): bool
    {
        return $admin->can('view_cash_shift');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_cash_shift');
    }

    public function update(Admin $admin, CashShift $cashShift): bool
    {
        return $admin->can('update_cash_shift');
    }

    public function delete(Admin $admin, CashShift $cashShift): bool
    {
        return $admin->can('delete_cash_shift');
    }

    public function close(Admin $admin, CashShift $cashShift): bool
    {
        return $admin->can('close_cash_shift') && ($cashShift->user_id === $admin->id || $admin->hasRole('super_admin'));
    }

    public function verify(Admin $admin, CashShift $cashShift): bool
    {
        return $admin->can('verify_cash_shift');
    }

    public function print(Admin $admin, CashShift $cashShift): bool
    {
        return $admin->can('print_cash_shift');
    }
}
