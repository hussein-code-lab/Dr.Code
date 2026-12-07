<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Patient;
use App\Services\Settings\ClinicSettingsService;
use Illuminate\Support\Facades\Gate;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class PrintPatientReportController extends Controller
{
    public function __invoke(
        Patient $patient,
        ClinicSettingsService $settingsService,
    ): Response {
        /** @var Admin|null $user */
        $user = auth('admin')->user();

        Gate::forUser($user)->authorize('viewMedicalRecord', $patient);

        $patient->load([
            'vitals' => fn ($query) => $query->latest('recorded_at')->limit(10),
            'medicalAttachments' => fn ($query) => $query->latest('test_date')->latest('id'),
            'consultations' => fn ($query) => $query
                ->with(['appointment.service', 'prescription.items'])
                ->latest('created_at'),
        ]);

        $settings = $settingsService->get();

        activity('patient')
            ->causedBy($user)
            ->performedOn($patient)
            ->event('printed_medical_report')
            ->withProperties([
                'patient_code' => $patient->code,
                'printed_by' => $user?->name,
                'consultations_count' => $patient->consultations->count(),
                'vitals_count' => $patient->vitals->count(),
                'attachments_count' => $patient->medicalAttachments->count(),
            ])
            ->log('طباعة التقرير الطبي الشامل للمريض');

        $html = view('patients.report-print', [
            'patient' => $patient,
            'settings' => $settings,
            'generatedBy' => $user?->name ?? 'الطبيب',
            'generatedAt' => now('Africa/Cairo'),
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 16,
            'autoArabic' => true,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->WriteHTML($html);

        $fileName = "medical-report-{$patient->code}.pdf";
        $pdfContent = (string) $mpdf->Output('', Destination::STRING_RETURN);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
        ]);
    }
}
