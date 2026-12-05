<?php

namespace App\Actions\Scheduling;

use App\Actions\BookAppointmentAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentType;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use Carbon\Carbon;

final class ScheduleFollowUpAppointmentAction
{
    public function __construct(
        public BookAppointmentAction $bookAppointmentAction,
    ) {}

    public function execute(
        Consultation $consultation,
        Carbon|string $followUpDate,
        AppointmentType $type = AppointmentType::FollowUp,
        ?float $fee = null,
        ?string $notes = null,
        bool $isEmergency = false,
        ?Admin $actor = null,
    ): Appointment {
        $resolvedFee = $fee ?? $type->defaultFee();

        return $this->bookAppointmentAction->execute(
            patientId: $consultation->patient_id,
            date: $followUpDate,
            type: $type,
            fee: $resolvedFee,
            source: AppointmentSource::Reception,
            notes: filled($notes) ? trim($notes) : 'موعد متابعة وإعادة بعد الكشف',
            doctorId: $consultation->appointment?->doctor_id,
            isEmergency: $isEmergency,
            actor: $actor ?? (auth('admin')->user() instanceof Admin ? auth('admin')->user() : null),
        );
    }
}
