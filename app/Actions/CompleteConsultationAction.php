<?php

namespace App\Actions;

use App\Actions\Communication\SendPrescriptionWhatsAppAction;
use App\Enums\AppointmentStatus;
use App\Models\Consultation;
use App\Models\PatientVitals;
use App\Models\Prescription;
use Illuminate\Support\Facades\DB;

final class CompleteConsultationAction
{
    /**
     * @param  array{
     *     vitals?: array<string, mixed>|null,
     *     chief_complaint?: string|null,
     *     diagnosis?: string|null,
     *     internal_notes?: string|null,
     *     general_advice?: string|null,
     *     prescription_items?: array<int, array{medicine_name: string, dosage: string, frequency: string, duration: string, instructions?: string|null}>
     * }  $data
     */
    public function execute(Consultation $consultation, array $data = []): Consultation
    {
        return DB::transaction(function () use ($consultation, $data): Consultation {
            $vitals = array_key_exists('vitals', $data) ? $data['vitals'] : $consultation->vitals;

            $consultation->update([
                'vitals' => $vitals,
                'chief_complaint' => array_key_exists('chief_complaint', $data)
                    ? (string) $data['chief_complaint']
                    : $consultation->chief_complaint,
                'diagnosis' => array_key_exists('diagnosis', $data)
                    ? (string) $data['diagnosis']
                    : $consultation->diagnosis,
                'internal_notes' => array_key_exists('internal_notes', $data)
                    ? $data['internal_notes']
                    : $consultation->internal_notes,
            ]);

            $this->syncPatientVitals($consultation, is_array($vitals) ? $vitals : []);

            $prescription = $consultation->prescription;

            if (! empty($data['prescription_items']) || ! empty($data['general_advice'])) {
                /** @var Prescription $prescription */
                $prescription = $consultation->prescription()->updateOrCreate(
                    ['patient_id' => $consultation->patient_id],
                    ['general_advice' => $data['general_advice'] ?? null]
                );

                if (! empty($data['prescription_items'])) {
                    $prescription->items()->delete();
                    $prescription->items()->createMany($data['prescription_items']);
                }
            }

            $consultation->appointment()->update([
                'status' => AppointmentStatus::Completed,
            ]);

            if ($prescription && (bool) config('services.whatsapp.auto_send_prescription', false)) {
                DB::afterCommit(function () use ($prescription): void {
                    app(SendPrescriptionWhatsAppAction::class)->execute($prescription);
                });
            }

            return $consultation->fresh(['appointment', 'prescription.items', 'vitalsRecords']);
        });
    }

    /**
     * @param  array<string, mixed>  $vitals
     */
    private function syncPatientVitals(Consultation $consultation, array $vitals): void
    {
        if ($vitals === []) {
            return;
        }

        $systolic = filled($vitals['blood_pressure_systolic'] ?? null)
            ? (int) $vitals['blood_pressure_systolic']
            : null;
        $diastolic = filled($vitals['blood_pressure_diastolic'] ?? null)
            ? (int) $vitals['blood_pressure_diastolic']
            : null;

        if (($systolic === null || $diastolic === null) && filled($vitals['blood_pressure'] ?? null)) {
            $bp = trim((string) $vitals['blood_pressure']);
            if (preg_match('/^(\d{2,3})\s*\/\s*(\d{2,3})$/', $bp, $matches) === 1) {
                $systolic = (int) $matches[1];
                $diastolic = (int) $matches[2];
            }
        }

        $heartRate = filled($vitals['heart_rate'] ?? $vitals['pulse'] ?? null)
            ? (int) ($vitals['heart_rate'] ?? $vitals['pulse'])
            : null;
        $temperature = filled($vitals['temperature'] ?? null)
            ? round((float) $vitals['temperature'], 1)
            : null;
        $weightKg = filled($vitals['weight_kg'] ?? $vitals['weight'] ?? null)
            ? round((float) ($vitals['weight_kg'] ?? $vitals['weight']), 2)
            : null;
        $bloodSugar = filled($vitals['blood_sugar'] ?? null)
            ? (int) $vitals['blood_sugar']
            : null;
        $oxygenSaturation = filled($vitals['oxygen_saturation'] ?? null)
            ? (int) $vitals['oxygen_saturation']
            : null;

        $hasAnyMeasurement = $systolic !== null
            || $diastolic !== null
            || $heartRate !== null
            || $temperature !== null
            || $weightKg !== null
            || $bloodSugar !== null
            || $oxygenSaturation !== null;

        if (! $hasAnyMeasurement) {
            return;
        }

        PatientVitals::updateOrCreate(
            [
                'patient_id' => $consultation->patient_id,
                'consultation_id' => $consultation->id,
            ],
            [
                'blood_pressure_systolic' => $systolic,
                'blood_pressure_diastolic' => $diastolic,
                'heart_rate' => $heartRate,
                'temperature' => $temperature,
                'weight_kg' => $weightKg,
                'blood_sugar' => $bloodSugar,
                'oxygen_saturation' => $oxygenSaturation,
                'recorded_by' => auth('admin')->id(),
                'recorded_at' => now(),
            ]
        );
    }
}
