<?php

namespace App\Jobs\WhatsApp;

use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Models\Appointment;
use App\Models\WhatsappLog;
use App\Services\WhatsApp\MetaWhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBookingConfirmationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $appointmentId,
        public ?int $triggeredBy = null,
    ) {}

    public function handle(MetaWhatsAppService $service): void
    {
        $appointment = Appointment::with('patient')->find($this->appointmentId);

        if (! $appointment || ! $appointment->patient || blank($appointment->patient->phone)) {
            return;
        }

        $clinicName = (string) config('services.whatsapp.clinic_name', 'عيادة د. كود');
        $locationUrl = (string) config('services.whatsapp.clinic_location_url', '');
        $templateName = (string) config('services.whatsapp.templates.booking_confirmation', 'booking_confirmation');
        $languageCode = (string) config('services.whatsapp.language', 'ar');
        $formattedPhone = $service->formatEgyptianPhone($appointment->patient->phone);

        $bodyParams = [
            $appointment->patient->name,
            $clinicName,
            $appointment->appointment_date->format('Y-m-d'),
            "#{$appointment->queue_number}",
        ];

        if ($locationUrl !== '') {
            $bodyParams[] = $locationUrl;
        }

        $components = $service->buildTextBodyComponents($bodyParams);

        $log = WhatsappLog::create([
            'patient_id' => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'recipient_phone' => $formattedPhone,
            'template_name' => $templateName,
            'message_type' => WhatsappMessageType::BookingConfirmation,
            'payload' => [
                'language' => $languageCode,
                'components' => $components,
                'clinic_name' => $clinicName,
                'location_url' => $locationUrl,
            ],
            'status' => WhatsappLogStatus::Pending,
            'triggered_by' => $this->triggeredBy,
        ]);

        $result = $service->sendTemplateMessage(
            phone: $formattedPhone,
            templateName: $templateName,
            languageCode: $languageCode,
            components: $components,
        );

        $log->update([
            'status' => $result['status'],
            'meta_message_id' => $result['meta_message_id'],
            'error_message' => $result['error'],
            'sent_at' => $result['status'] === WhatsappLogStatus::Sent ? now() : null,
            'payload' => array_merge($log->payload ?? [], [
                'request' => $result['payload'],
            ]),
        ]);
    }
}
