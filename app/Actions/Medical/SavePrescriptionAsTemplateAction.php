<?php

namespace App\Actions\Medical;

use App\Models\Consultation;
use App\Models\Prescription;
use App\Models\PrescriptionTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePrescriptionAsTemplateAction
{
    public function execute(
        Prescription|Consultation $source,
        string $name,
        ?int $createdBy = null,
        ?string $diagnosis = null,
        ?string $clinicalNotes = null,
    ): PrescriptionTemplate {
        $trimmedName = trim($name);

        if ($trimmedName === '') {
            throw ValidationException::withMessages([
                'name' => 'يجب إدخال اسم واضح لقالب الروشتة.',
            ]);
        }

        if ($source instanceof Consultation) {
            $consultation = $source->loadMissing('prescription.items');
            $prescription = $consultation->prescription;
        } else {
            $prescription = $source->loadMissing(['consultation', 'items']);
            $consultation = $prescription->consultation;
        }

        if (! $prescription || $prescription->items->isEmpty()) {
            throw ValidationException::withMessages([
                'name' => 'لا توجد أدوية مسجلة في الروشتة الحالية لحفظها كقالب.',
            ]);
        }

        return DB::transaction(function () use ($prescription, $consultation, $trimmedName, $createdBy, $diagnosis, $clinicalNotes): PrescriptionTemplate {
            $template = PrescriptionTemplate::create([
                'name' => $trimmedName,
                'diagnosis' => $diagnosis ?? $consultation?->diagnosis,
                'clinical_notes' => $clinicalNotes ?? $consultation?->internal_notes,
                'default_instructions' => $prescription->general_advice,
                'created_by' => $createdBy ?? auth('admin')->id(),
                'is_active' => true,
            ]);

            foreach ($prescription->items->values() as $index => $item) {
                $template->items()->create([
                    'medicine_id' => null,
                    'medicine_name' => $item->medicine_name,
                    'dosage' => $item->dosage,
                    'frequency' => $item->frequency,
                    'duration' => $item->duration,
                    'notes' => $item->instructions,
                    'sort_order' => $index + 1,
                ]);
            }

            return $template->fresh(['items']);
        });
    }
}
