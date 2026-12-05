<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\PatientVitals;

class PatientVitalsPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view_any_patient_vitals');
    }

    public function view(Admin $admin, PatientVitals $patientVitals): bool
    {
        return $admin->can('view_patient_vitals');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('create_patient_vitals');
    }

    public function update(Admin $admin, PatientVitals $patientVitals): bool
    {
        return $admin->can('update_patient_vitals');
    }

    public function delete(Admin $admin, PatientVitals $patientVitals): bool
    {
        return $admin->can('delete_patient_vitals');
    }

    public function deleteAny(Admin $admin): bool
    {
        return $admin->can('delete_patient_vitals');
    }
}
