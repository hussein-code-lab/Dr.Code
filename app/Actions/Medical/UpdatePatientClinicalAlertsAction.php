<?php

namespace App\Actions\Medical;

use App\Enums\BloodGroup;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;

final class UpdatePatientClinicalAlertsAction
{
    /**
     * @param  array{
     *     drug_allergies?: array<int, string>|null,
     *     chronic_diseases?: array<int, string>|null,
     *     clinical_alert_notes?: string|null,
     *     is_pregnant_or_lactating?: bool,
     *     blood_type?: BloodGroup|string|null,
     * }  $data
     */
    public function execute(Patient $patient, array $data): Patient
    {
        return DB::transaction(function () use ($patient, $data): Patient {
            $bloodType = $data['blood_type'] ?? $patient->blood_type;
            if ($bloodType instanceof BloodGroup) {
                $bloodType = $bloodType->value;
            }

            $allergies = isset($data['drug_allergies'])
                ? array_values(array_filter(array_map('trim', $data['drug_allergies']), fn (string $value): bool => $value !== ''))
                : $patient->drug_allergies;

            $chronicDiseases = isset($data['chronic_diseases'])
                ? array_values(array_filter(array_map('trim', $data['chronic_diseases']), fn (string $value): bool => $value !== ''))
                : $patient->chronic_diseases;

            $patient->update([
                'drug_allergies' => $allergies,
                'chronic_diseases' => $chronicDiseases,
                'clinical_alert_notes' => array_key_exists('clinical_alert_notes', $data)
                    ? (filled($data['clinical_alert_notes']) ? trim((string) $data['clinical_alert_notes']) : null)
                    : $patient->clinical_alert_notes,
                'is_pregnant_or_lactating' => array_key_exists('is_pregnant_or_lactating', $data)
                    ? (bool) $data['is_pregnant_or_lactating']
                    : (bool) $patient->is_pregnant_or_lactating,
                'blood_type' => filled($bloodType) ? (string) $bloodType : null,
                'blood_group' => filled($bloodType) ? BloodGroup::tryFrom((string) $bloodType) : null,
            ]);

            return $patient->fresh();
        });
    }
}
