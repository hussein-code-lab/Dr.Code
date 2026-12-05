<?php

namespace App\Actions\Queue;

use App\Actions\Communication\NotifyUpcomingQueuePatientsAction;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Consultation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class CallNextPatientAction
{
    public function __construct(
        public NotifyUpcomingQueuePatientsAction $notifyUpcomingQueuePatientsAction,
    ) {}

    public function execute(
        ?int $doctorId = null,
        Carbon|string|null $date = null,
        ?int $triggeredBy = null,
    ): ?Appointment {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : today()->toDateString();

        $nextAppointment = DB::transaction(function () use ($targetDate, $doctorId): ?Appointment {
            $next = Appointment::with('patient')
                ->whereDate('appointment_date', $targetDate)
                ->where('status', AppointmentStatus::Waiting)
                ->when($doctorId !== null, fn ($query) => $query->where('doctor_id', $doctorId))
                ->orderByDesc('is_emergency')
                ->orderBy('queue_number')
                ->lockForUpdate()
                ->first();

            if (! $next) {
                return null;
            }

            $next->update([
                'status' => AppointmentStatus::InConsultation,
            ]);

            Consultation::firstOrCreate(
                ['appointment_id' => $next->id],
                [
                    'patient_id' => $next->patient_id,
                    'chief_complaint' => '',
                    'diagnosis' => '',
                ]
            );

            return $next->fresh(['patient', 'consultation']);
        });

        if ($nextAppointment) {
            $this->notifyUpcomingQueuePatientsAction->execute(
                date: $targetDate,
                doctorId: $doctorId,
                triggeredBy: $triggeredBy ?? auth('admin')->id(),
            );
        }

        return $nextAppointment;
    }
}
