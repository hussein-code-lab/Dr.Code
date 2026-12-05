<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Payment;

class PaymentPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_payment');
    }

    public function view(Admin $admin, Payment $payment): bool
    {
        return $admin->can('view_payment');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_payment');
    }

    public function update(Admin $admin, Payment $payment): bool
    {
        return $admin->can('update_payment');
    }

    public function delete(Admin $admin, Payment $payment): bool
    {
        return $admin->can('delete_payment');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_payment');
    }
}
