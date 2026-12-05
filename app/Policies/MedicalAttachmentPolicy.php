<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\MedicalAttachment;

class MedicalAttachmentPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_medical_attachment');
    }

    public function view(Admin $admin, MedicalAttachment $medicalAttachment): bool
    {
        return $admin->can('view_medical_attachment');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_medical_attachment');
    }

    public function update(Admin $admin, MedicalAttachment $medicalAttachment): bool
    {
        return $admin->can('update_medical_attachment');
    }

    public function delete(Admin $admin, MedicalAttachment $medicalAttachment): bool
    {
        return $admin->can('delete_medical_attachment');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_medical_attachment');
    }
}
