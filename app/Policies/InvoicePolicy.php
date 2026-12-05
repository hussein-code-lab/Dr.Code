<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Invoice;

class InvoicePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_invoice');
    }

    public function view(Admin $admin, Invoice $invoice): bool
    {
        return $admin->can('view_invoice');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_invoice');
    }

    public function update(Admin $admin, Invoice $invoice): bool
    {
        return $admin->can('update_invoice');
    }

    public function delete(Admin $admin, Invoice $invoice): bool
    {
        return $admin->can('delete_invoice');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_invoice');
    }

    public function print(Admin $admin, Invoice $invoice): bool
    {
        return $admin->can('print_invoice');
    }
}
