<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Jobs\WhatsApp\SendWhatsAppTemplateJob;
use App\Models\Appointment;
use App\Models\WhatsappLog;
use App\Services\WhatsApp\MetaWhatsAppService;
use Illuminate\Console\Command;

class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'إرسال تذكيرات واتساب تلقائية للمواعيد المؤكدة لليوم التالي لتقليل نسبة الغياب';

    public function handle(MetaWhatsAppService $whatsAppService): int
    {
        $tomorrow = today()->addDay()->toDateString();

        $appointments = Appointment::with('patient')
            ->whereDate('appointment_date', $tomorrow)
            ->where('status', AppointmentStatus::Booked)
            ->whereDoesntHave('whatsappLogs', function ($query): void {
                $query->where('message_type', WhatsappMessageType::AppointmentReminder)
                    ->whereIn('status', [WhatsappLogStatus::Pending, WhatsappLogStatus::Sent]);
            })
            ->get();

        $clinicName = (string) config('services.whatsapp.clinic_name', 'عيادة د. كود');
        $locationUrl = (string) config('services.whatsapp.clinic_location_url', '');
        $templateName = (string) config('services.whatsapp.templates.appointment_reminder', 'appointment_reminder');
        $languageCode = (string) config('services.whatsapp.language', 'ar');

        $dispatched = 0;

        foreach ($appointments as $appointment) {
            if (! $appointment->patient || blank($appointment->patient->phone)) {
                continue;
            }

            $formattedPhone = $whatsAppService->formatEgyptianPhone($appointment->patient->phone);

            $bodyParams = [
                $appointment->patient->name,
                $clinicName,
                $appointment->appointment_date->format('Y-m-d'),
                "#{$appointment->queue_number}",
            ];

            if ($locationUrl !== '') {
                $bodyParams[] = $locationUrl;
            }

            $components = $whatsAppService->buildTextBodyComponents($bodyParams);

            $log = WhatsappLog::create([
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->id,
                'recipient_phone' => $formattedPhone,
                'template_name' => $templateName,
                'message_type' => WhatsappMessageType::AppointmentReminder,
                'payload' => [
                    'language' => $languageCode,
                    'components' => $components,
                ],
                'status' => WhatsappLogStatus::Pending,
            ]);

            SendWhatsAppTemplateJob::dispatch($log->id);
            $dispatched++;
        }

        $this->info("تمت جدولة إرسال {$dispatched} تذكير واتساب لمواعيد تاريخ {$tomorrow}.");

        return self::SUCCESS;
    }
}
