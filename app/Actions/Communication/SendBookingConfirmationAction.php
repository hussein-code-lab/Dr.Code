<?php

namespace App\Actions\Communication;

use App\Jobs\WhatsApp\SendBookingConfirmationJob;
use App\Models\Appointment;

final class SendBookingConfirmationAction
{
    public function execute(Appointment $appointment, ?int $triggeredBy = null): void
    {
        SendBookingConfirmationJob::dispatch(
            appointmentId: $appointment->id,
            triggeredBy: $triggeredBy ?? auth('admin')->id(),
        );
    }
}
