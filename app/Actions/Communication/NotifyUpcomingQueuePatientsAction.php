<?php

namespace App\Actions\Communication;

use App\Enums\AppointmentStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Jobs\WhatsApp\SendWhatsAppTemplateJob;
use App\Models\Appointment;
use App\Models\WhatsappLog;
use App\Services\WhatsApp\MetaWhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class NotifyUpcomingQueuePatientsAction
{
    public function __construct(
        public MetaWhatsAppService $whatsAppService,
    ) {}

    /**
     * Notify the 2nd and 3rd patients in the waiting queue that their turn is approaching.
     *
     * @return Collection<int, WhatsappLog>
     */
    public function execute(
        Carbon|string|null $date = null,
        ?int $doctorId = null,
        ?int $triggeredBy = null,
    ): Collection {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : today()->toDateString();

        $waitingAppointments = Appointment::with('patient')
            ->whereDate('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::Waiting)
            ->when($doctorId !== null, fn ($q) => $q->where('doctor_id', $doctorId))
            ->orderByDesc('is_emergency')
            ->orderBy('queue_number')
            ->get();

        // 2nd and 3rd positions in waiting queue (0-based indices 1 and 2)
        $targets = $waitingAppointments->slice(1, 2)->values();

        $clinicName = (string) config('services.whatsapp.clinic_name', 'عيادة د. كود');
        $templateName = (string) config('services.whatsapp.templates.queue_turn_alert', 'queue_turn_alert');
        $languageCode = (string) config('services.whatsapp.language', 'ar');

        $logs = collect();

        foreach ($targets as $offset => $appointment) {
            if (! $appointment->patient || blank($appointment->patient->phone)) {
                continue;
            }

            $alreadyNotified = WhatsappLog::query()
                ->where('appointment_id', $appointment->id)
                ->where('message_type', WhatsappMessageType::QueueTurnAlert)
                ->whereIn('status', [WhatsappLogStatus::Pending, WhatsappLogStatus::Sent])
                ->exists();

            if ($alreadyNotified) {
                continue;
            }

            $positionInQueue = $offset + 2;
            $formattedPhone = $this->whatsAppService->formatEgyptianPhone($appointment->patient->phone);

            $components = $this->whatsAppService->buildTextBodyComponents([
                $appointment->patient->name,
                $clinicName,
                "#{$appointment->queue_number}",
                (string) $positionInQueue,
            ]);

            $log = WhatsappLog::create([
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->id,
                'recipient_phone' => $formattedPhone,
                'template_name' => $templateName,
                'message_type' => WhatsappMessageType::QueueTurnAlert,
                'payload' => [
                    'language' => $languageCode,
                    'components' => $components,
                    'queue_position' => $positionInQueue,
                ],
                'status' => WhatsappLogStatus::Pending,
                'triggered_by' => $triggeredBy ?? auth('admin')->id(),
            ]);

            SendWhatsAppTemplateJob::dispatch($log->id);
            $logs->push($log->fresh());
        }

        return $logs;
    }

    public function notifySingleAppointment(Appointment $appointment, ?int $triggeredBy = null): WhatsappLog
    {
        $appointment->loadMissing('patient');

        $clinicName = (string) config('services.whatsapp.clinic_name', 'عيادة د. كود');
        $templateName = (string) config('services.whatsapp.templates.queue_turn_alert', 'queue_turn_alert');
        $languageCode = (string) config('services.whatsapp.language', 'ar');
        $formattedPhone = $this->whatsAppService->formatEgyptianPhone((string) $appointment->patient?->phone);

        $components = $this->whatsAppService->buildTextBodyComponents([
            (string) ($appointment->patient?->name ?? 'مريضنا العزيز'),
            $clinicName,
            "#{$appointment->queue_number}",
            'قريباً',
        ]);

        $log = WhatsappLog::create([
            'patient_id' => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'recipient_phone' => $formattedPhone,
            'template_name' => $templateName,
            'message_type' => WhatsappMessageType::QueueTurnAlert,
            'payload' => [
                'language' => $languageCode,
                'components' => $components,
                'manual_alert' => true,
            ],
            'status' => WhatsappLogStatus::Pending,
            'triggered_by' => $triggeredBy ?? auth('admin')->id(),
        ]);

        SendWhatsAppTemplateJob::dispatch($log->id);

        return $log->fresh();
    }
}
