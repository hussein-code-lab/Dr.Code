<?php

namespace App\Actions\Queue;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use DomainException;
use Illuminate\Support\Facades\DB;

final class MarkPatientNoShowAction
{
    public function execute(Appointment $appointment): Appointment
    {
        if (in_array($appointment->status, [AppointmentStatus::Completed, AppointmentStatus::Cancelled], true)) {
            throw new DomainException('لا يمكن تسجيل غياب لموعد مكتمل أو ملغي.');
        }

        return DB::transaction(function () use ($appointment): Appointment {
            $locked = Appointment::whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'status' => AppointmentStatus::NoShow,
            ]);

            return $locked->fresh();
        });
    }
}
