<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\WhatsappLog;

class WhatsappLogPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_whatsapp_log');
    }

    public function view(Admin $admin, WhatsappLog $whatsappLog): bool
    {
        return $admin->can('view_whatsapp_log');
    }

    public function create(Admin $admin): bool
    {
        return false;
    }

    public function update(Admin $admin, WhatsappLog $whatsappLog): bool
    {
        return false;
    }

    public function delete(Admin $admin, WhatsappLog $whatsappLog): bool
    {
        return false;
    }

    public function deleteAny(Admin $admin): bool
    {
        return false;
    }

    public function retry(Admin $admin, WhatsappLog $whatsappLog): bool
    {
        return $admin->can('retry_whatsapp_log');
    }
}
