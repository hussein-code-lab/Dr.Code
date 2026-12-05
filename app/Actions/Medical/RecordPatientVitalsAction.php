<?php

namespace App\Actions\Medical;

use App\Models\Patient;
use App\Models\PatientVitals;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class RecordPatientVitalsAction
{
    /**
     * @param  array{
     *     consultation_id?: int|null,
     *     blood_pressure_systolic?: int|string|null,
     *     blood_pressure_diastolic?: int|string|null,
     *     heart_rate?: int|string|null,
     *     temperature?: float|int|string|null,
     *     weight_kg?: float|int|string|null,
     *     blood_sugar?: int|string|null,
     *     oxygen_saturation?: int|string|null,
     *     recorded_by?: int|null,
     *     recorded_at?: Carbon|string|null,
     * }  $data
     */
    public function execute(Patient $patient, array $data): PatientVitals
    {
        return DB::transaction(function () use ($patient, $data): PatientVitals {
            return PatientVitals::create([
                'patient_id' => $patient->id,
                'consultation_id' => filled($data['consultation_id'] ?? null) ? (int) $data['consultation_id'] : null,
                'blood_pressure_systolic' => filled($data['blood_pressure_systolic'] ?? null) ? (int) $data['blood_pressure_systolic'] : null,
                'blood_pressure_diastolic' => filled($data['blood_pressure_diastolic'] ?? null) ? (int) $data['blood_pressure_diastolic'] : null,
                'heart_rate' => filled($data['heart_rate'] ?? null) ? (int) $data['heart_rate'] : null,
                'temperature' => filled($data['temperature'] ?? null) ? round((float) $data['temperature'], 1) : null,
                'weight_kg' => filled($data['weight_kg'] ?? null) ? round((float) $data['weight_kg'], 2) : null,
                'blood_sugar' => filled($data['blood_sugar'] ?? null) ? (int) $data['blood_sugar'] : null,
                'oxygen_saturation' => filled($data['oxygen_saturation'] ?? null) ? (int) $data['oxygen_saturation'] : null,
                'recorded_by' => $data['recorded_by'] ?? auth('admin')->id(),
                'recorded_at' => isset($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now(),
            ]);
        });
    }
}
