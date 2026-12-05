<?php

namespace App\Actions\Communication;

use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Jobs\WhatsApp\SendWhatsAppTemplateJob;
use App\Models\WhatsappLog;
use App\Services\WhatsApp\MetaWhatsAppService;

final class SendTestWhatsAppMessageAction
{
    public function __construct(
        public MetaWhatsAppService $whatsAppService,
    ) {}

    public function execute(string $phone, ?string $templateName = null, ?int $triggeredBy = null): WhatsappLog
    {
        $resolvedTemplate = filled($templateName)
            ? trim($templateName)
            : (string) config('services.whatsapp.templates.booking_confirmation', 'hello_world');

        $languageCode = (string) config('services.whatsapp.language', 'ar');
        $formattedPhone = $this->whatsAppService->formatEgyptianPhone($phone);
        $clinicName = (string) config('services.whatsapp.clinic_name', 'عيادة د. كود');

        $components = $resolvedTemplate === 'hello_world'
            ? []
            : $this->whatsAppService->buildTextBodyComponents([
                'رسالة اختبار',
                $clinicName,
                today()->toDateString(),
                '#0',
            ]);

        $log = WhatsappLog::create([
            'recipient_phone' => $formattedPhone,
            'template_name' => $resolvedTemplate,
            'message_type' => WhatsappMessageType::ManualTest,
            'payload' => [
                'language' => $resolvedTemplate === 'hello_world' ? 'en_US' : $languageCode,
                'components' => $components,
            ],
            'status' => WhatsappLogStatus::Pending,
            'triggered_by' => $triggeredBy ?? auth('admin')->id(),
        ]);

        SendWhatsAppTemplateJob::dispatch($log->id);

        return $log->fresh();
    }
}
