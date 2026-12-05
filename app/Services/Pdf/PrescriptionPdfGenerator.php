<?php

namespace App\Services\Pdf;

use App\Models\Prescription;
use App\Services\Settings\ClinicSettingsService;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

final class PrescriptionPdfGenerator
{
    public function __construct(
        public ClinicSettingsService $settingsService,
    ) {}

    public function generate(Prescription $prescription): string
    {
        $prescription->loadMissing([
            'patient',
            'consultation.appointment',
            'items',
        ]);

        $settings = $this->settingsService->get();

        $html = view('prescriptions.print', [
            'prescription' => $prescription,
            'settings' => $settings,
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A5',
            'orientation' => 'P',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'autoArabic' => true,
        ]);

        $mpdf->WriteHTML($html);

        return (string) $mpdf->Output('', Destination::STRING_RETURN);
    }

    public function fileName(Prescription $prescription): string
    {
        $prescription->loadMissing('patient');

        return "prescription-{$prescription->patient->code}-{$prescription->id}.pdf";
    }
}
