<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Expense;

class ExpensePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_expense');
    }

    public function view(Admin $admin, Expense $expense): bool
    {
        return $admin->can('view_expense');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_expense');
    }

    public function update(Admin $admin, Expense $expense): bool
    {
        return $admin->can('update_expense');
    }

    public function delete(Admin $admin, Expense $expense): bool
    {
        return $admin->can('delete_expense');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_expense');
    }
}
