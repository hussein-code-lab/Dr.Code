<?php

namespace App\Actions;

use App\Actions\Scheduling\ValidateBookingAvailabilityAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Jobs\WhatsApp\SendBookingConfirmationJob;
use App\Models\Admin;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class BookAppointmentAction
{
    public function __construct(
        public ValidateBookingAvailabilityAction $validateBookingAvailabilityAction,
    ) {}

    public function execute(
        int $patientId,
        Carbon|string $date,
        AppointmentType $type,
        float $fee = 0.00,
        AppointmentSource $source = AppointmentSource::Reception,
        ?string $notes = null,
        ?int $doctorId = null,
        bool $isEmergency = false,
        ?Admin $actor = null,
        ?int $serviceId = null,
    ): Appointment {
        $formattedDate = Carbon::parse($date)->toDateString();

        return DB::transaction(function () use (
            $patientId,
            $formattedDate,
            $type,
            $fee,
            $source,
            $notes,
            $doctorId,
            $isEmergency,
            $actor,
            $serviceId
        ): Appointment {
            $nextQueue = (int) Appointment::whereDate('appointment_date', $formattedDate)
                ->lockForUpdate()
                ->max('queue_number') + 1;

            $resolvedActor = $actor ?? auth('admin')->user();

            $this->validateBookingAvailabilityAction->execute(
                date: $formattedDate,
                doctorId: $doctorId,
                isEmergency: $isEmergency,
                actor: $resolvedActor instanceof Admin ? $resolvedActor : null,
            );

            $appointment = Appointment::create([
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'service_id' => $serviceId,
                'appointment_date' => $formattedDate,
                'queue_number' => $nextQueue,
                'type' => $type,
                'status' => AppointmentStatus::Booked,
                'source' => $source,
                'is_emergency' => $isEmergency,
                'fee' => $fee,
                'is_paid' => false,
                'notes' => $notes,
            ]);

            $triggeredBy = $resolvedActor instanceof Admin ? $resolvedActor->id : null;

            DB::afterCommit(function () use ($appointment, $triggeredBy): void {
                SendBookingConfirmationJob::dispatch($appointment->id, $triggeredBy);
            });

            return $appointment;
        });
    }
}
