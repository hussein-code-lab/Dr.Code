<?php

namespace App\Actions\Communication;

use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Jobs\WhatsApp\SendWhatsAppTemplateJob;
use App\Models\Prescription;
use App\Models\WhatsappLog;
use App\Services\Pdf\PrescriptionPdfGenerator;
use App\Services\WhatsApp\MetaWhatsAppService;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

final class SendPrescriptionWhatsAppAction
{
    public function __construct(
        public MetaWhatsAppService $whatsAppService,
        public PrescriptionPdfGenerator $pdfGenerator,
    ) {}

    public function execute(Prescription $prescription, ?int $triggeredBy = null): WhatsappLog
    {
        $prescription->loadMissing(['patient', 'consultation.appointment', 'items']);

        $patient = $prescription->patient;

        if (! $patient || blank($patient->phone)) {
            throw ValidationException::withMessages([
                'phone' => 'لا يوجد رقم هاتف مسجل لهذا المريض لإرسال الروشتة عبر واتساب.',
            ]);
        }

        // Verify PDF renders cleanly with Cairo RTL before dispatching
        $this->pdfGenerator->generate($prescription);

        $fileName = $this->pdfGenerator->fileName($prescription);
        $signedPdfUrl = URL::temporarySignedRoute(
            'prescriptions.signed-download',
            now()->addDays(7),
            ['prescription' => $prescription],
        );

        $clinicName = (string) config('services.whatsapp.clinic_name', 'عيادة د. كود');
        $templateName = (string) config('services.whatsapp.templates.prescription_ready', 'prescription_ready');
        $languageCode = (string) config('services.whatsapp.language', 'ar');
        $formattedPhone = $this->whatsAppService->formatEgyptianPhone($patient->phone);

        $components = $this->whatsAppService->buildDocumentTemplateComponents(
            documentUrl: $signedPdfUrl,
            filename: $fileName,
            bodyParameters: [
                $patient->name,
                $clinicName,
                $prescription->created_at?->format('Y-m-d') ?? today()->toDateString(),
            ],
        );

        $log = WhatsappLog::create([
            'patient_id' => $patient->id,
            'appointment_id' => $prescription->consultation?->appointment_id,
            'prescription_id' => $prescription->id,
            'recipient_phone' => $formattedPhone,
            'template_name' => $templateName,
            'message_type' => WhatsappMessageType::PrescriptionReady,
            'payload' => [
                'language' => $languageCode,
                'components' => $components,
                'document_url' => $signedPdfUrl,
                'filename' => $fileName,
            ],
            'status' => WhatsappLogStatus::Pending,
            'triggered_by' => $triggeredBy ?? auth('admin')->id(),
        ]);

        SendWhatsAppTemplateJob::dispatch($log->id);

        return $log->fresh();
    }
}
