<?php

namespace App\Actions\Communication;

use App\Enums\WhatsappLogStatus;
use App\Jobs\WhatsApp\SendWhatsAppTemplateJob;
use App\Models\WhatsappLog;
use Illuminate\Validation\ValidationException;

final class RetryWhatsappLogAction
{
    public function execute(WhatsappLog $log, ?int $triggeredBy = null): WhatsappLog
    {
        if (! in_array($log->status, [WhatsappLogStatus::Failed, WhatsappLogStatus::Skipped], true)) {
            throw ValidationException::withMessages([
                'status' => 'يمكن إعادة المحاولة للرسائل الفاشلة أو المتخطاة فقط.',
            ]);
        }

        $log->update([
            'status' => WhatsappLogStatus::Pending,
            'error_message' => null,
            'triggered_by' => $triggeredBy ?? auth('admin')->id(),
        ]);

        SendWhatsAppTemplateJob::dispatch($log->id);

        return $log->fresh();
    }
}
