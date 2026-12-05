<?php

namespace App\Jobs\WhatsApp;

use App\Enums\WhatsappLogStatus;
use App\Models\WhatsappLog;
use App\Services\WhatsApp\MetaWhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppTemplateJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $whatsappLogId,
    ) {}

    public function handle(MetaWhatsAppService $service): void
    {
        $log = WhatsappLog::find($this->whatsappLogId);

        if (! $log) {
            return;
        }

        $languageCode = (string) ($log->payload['language'] ?? config('services.whatsapp.language', 'ar'));
        $components = is_array($log->payload['components'] ?? null)
            ? $log->payload['components']
            : [];

        $result = $service->sendTemplateMessage(
            phone: $log->recipient_phone,
            templateName: $log->template_name,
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
