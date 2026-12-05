<?php

namespace App\Actions\Medical;

use App\Models\PrescriptionTemplate;
use App\Models\PrescriptionTemplateItem;
use Illuminate\Validation\ValidationException;

final class ApplyPrescriptionTemplateAction
{
    /**
     * @return array{
     *     template_id: int,
     *     template_name: string,
     *     diagnosis: string|null,
     *     clinical_notes: string|null,
     *     general_advice: string|null,
     *     items: array<int, array{
     *         medicine_id: int|null,
     *         medicine_name: string,
     *         dosage: string,
     *         frequency: string,
     *         duration: string,
     *         instructions: string|null,
     *     }>,
     * }
     */
    public function execute(int|PrescriptionTemplate $template): array
    {
        $resolvedTemplate = $template instanceof PrescriptionTemplate
            ? $template->loadMissing('items')
            : PrescriptionTemplate::with('items')->find($template);

        if (! $resolvedTemplate || ! $resolvedTemplate->is_active) {
            throw ValidationException::withMessages([
                'prescription_template_id' => 'قالب الروشتة المحدد غير متاح أو غير مفعّل.',
            ]);
        }

        return [
            'template_id' => $resolvedTemplate->id,
            'template_name' => $resolvedTemplate->name,
            'diagnosis' => $resolvedTemplate->diagnosis,
            'clinical_notes' => $resolvedTemplate->clinical_notes,
            'general_advice' => $resolvedTemplate->default_instructions,
            'items' => $resolvedTemplate->items
                ->map(fn (PrescriptionTemplateItem $item): array => [
                    'medicine_id' => $item->medicine_id,
                    'medicine_name' => $item->medicine_name,
                    'dosage' => $item->dosage,
                    'frequency' => $item->frequency,
                    'duration' => $item->duration,
                    'instructions' => $item->notes,
                ])
                ->values()
                ->all(),
        ];
    }
}
