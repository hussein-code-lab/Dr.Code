<?php

namespace App\Actions;

use App\Actions\Scheduling\ValidateBookingAvailabilityAction;
use App\Models\Admin;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class UpdateAppointmentAction
{
    public function __construct(
        public ValidateBookingAvailabilityAction $validateBookingAvailabilityAction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Appointment $appointment, array $data, ?Admin $actor = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $data, $actor): Appointment {
            $locked = Appointment::whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldDate = $locked->appointment_date->toDateString();
            $newDate = isset($data['appointment_date'])
                ? Carbon::parse($data['appointment_date'])->toDateString()
                : $oldDate;

            $doctorId = array_key_exists('doctor_id', $data)
                ? (filled($data['doctor_id']) ? (int) $data['doctor_id'] : null)
                : $locked->doctor_id;

            $isEmergency = array_key_exists('is_emergency', $data)
                ? (bool) $data['is_emergency']
                : (bool) $locked->is_emergency;

            $resolvedActor = $actor ?? auth('admin')->user();

            if ($newDate !== $oldDate) {
                $nextQueue = (int) Appointment::whereDate('appointment_date', $newDate)
                    ->lockForUpdate()
                    ->max('queue_number') + 1;

                $this->validateBookingAvailabilityAction->execute(
                    date: $newDate,
                    doctorId: $doctorId,
                    isEmergency: $isEmergency,
                    actor: $resolvedActor instanceof Admin ? $resolvedActor : null,
                );

                $data['appointment_date'] = $newDate;
                $data['queue_number'] = $nextQueue;
            }

            $locked->update($data);

            return $locked->fresh();
        });
    }
}
