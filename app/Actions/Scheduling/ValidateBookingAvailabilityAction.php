<?php

namespace App\Actions\Scheduling;

use App\Enums\AppointmentStatus;
use App\Enums\DoctorExceptionType;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\DoctorException;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

final class ValidateBookingAvailabilityAction
{
    /**
     * @return array{
     *     available: bool,
     *     current_count: int,
     *     max_bookings: int|null,
     *     start_time: string|null,
     *     end_time: string|null,
     * }
     */
    public function execute(
        Carbon|string $date,
        ?int $doctorId = null,
        bool $isEmergency = false,
        ?Admin $actor = null,
    ): array {
        $carbonDate = Carbon::parse($date);
        $formattedDate = $carbonDate->toDateString();

        $summary = $this->getDayCapacitySummary($carbonDate, $doctorId);

        if ($summary['is_holiday']) {
            $reasonSuffix = filled($summary['reason']) ? " ({$summary['reason']})" : '';

            throw ValidationException::withMessages([
                'appointment_date' => "عذراً، هذا التاريخ إجازة ولا يمكن الحجز فيه{$reasonSuffix}.",
            ]);
        }

        if (! $summary['is_working_day']) {
            throw ValidationException::withMessages([
                'appointment_date' => 'عذراً، لا تتوفر مواعيد عمل للعيادة في هذا اليوم.',
            ]);
        }

        $maxBookings = $summary['max_bookings'];
        $currentCount = $summary['current_count'];

        if ($maxBookings !== null && $currentCount >= $maxBookings) {
            $canOverride = $isEmergency && $this->canOverrideCapacity($actor);

            if (! $canOverride) {
                throw ValidationException::withMessages([
                    'appointment_date' => "عذراً، اكتمل الحد الأقصى للحجوزات في هذا التاريخ ({$currentCount} / {$maxBookings} حجز).",
                ]);
            }
        }

        return [
            'available' => true,
            'current_count' => $currentCount,
            'max_bookings' => $maxBookings,
            'start_time' => $summary['start_time'],
            'end_time' => $summary['end_time'],
        ];
    }

    /**
     * @return array{
     *     date: string,
     *     is_holiday: bool,
     *     is_working_day: bool,
     *     reason: string|null,
     *     current_count: int,
     *     max_bookings: int|null,
     *     start_time: string|null,
     *     end_time: string|null,
     * }
     */
    public function getDayCapacitySummary(Carbon|string $date, ?int $doctorId = null): array
    {
        $carbonDate = Carbon::parse($date);
        $formattedDate = $carbonDate->toDateString();
        $dayOfWeek = $carbonDate->dayOfWeek;

        $exception = $this->findExceptionForDate($formattedDate, $doctorId);
        $schedule = $this->findScheduleForDay($dayOfWeek, $doctorId);

        $currentCountQuery = Appointment::whereDate('appointment_date', $formattedDate)
            ->where('status', '!=', AppointmentStatus::Cancelled);

        if ($doctorId !== null) {
            $currentCountQuery->where('doctor_id', $doctorId);
        }

        $currentCount = $currentCountQuery->count();

        if ($exception !== null) {
            if ($exception->type === DoctorExceptionType::Holiday) {
                return [
                    'date' => $formattedDate,
                    'is_holiday' => true,
                    'is_working_day' => false,
                    'reason' => $exception->reason,
                    'current_count' => $currentCount,
                    'max_bookings' => 0,
                    'start_time' => null,
                    'end_time' => null,
                ];
            }

            return [
                'date' => $formattedDate,
                'is_holiday' => false,
                'is_working_day' => true,
                'reason' => $exception->reason,
                'current_count' => $currentCount,
                'max_bookings' => $exception->max_bookings ?? $schedule?->max_bookings,
                'start_time' => $exception->start_time ?? $schedule?->start_time,
                'end_time' => $exception->end_time ?? $schedule?->end_time,
            ];
        }

        if ($schedule !== null) {
            return [
                'date' => $formattedDate,
                'is_holiday' => false,
                'is_working_day' => (bool) $schedule->is_working_day,
                'reason' => null,
                'current_count' => $currentCount,
                'max_bookings' => $schedule->is_working_day ? $schedule->max_bookings : 0,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
            ];
        }

        $hasAnyConfiguredSchedule = DoctorSchedule::query()
            ->when(
                $doctorId !== null,
                fn ($query) => $query->where(fn ($q) => $q->where('doctor_id', $doctorId)->orWhereNull('doctor_id')),
                fn ($query) => $query->whereNull('doctor_id')
            )
            ->exists();

        return [
            'date' => $formattedDate,
            'is_holiday' => false,
            'is_working_day' => ! $hasAnyConfiguredSchedule,
            'reason' => null,
            'current_count' => $currentCount,
            'max_bookings' => null,
            'start_time' => null,
            'end_time' => null,
        ];
    }

    private function findExceptionForDate(string $formattedDate, ?int $doctorId): ?DoctorException
    {
        if ($doctorId !== null) {
            $doctorSpecific = DoctorException::whereDate('exception_date', $formattedDate)
                ->where('doctor_id', $doctorId)
                ->first();

            if ($doctorSpecific !== null) {
                return $doctorSpecific;
            }
        }

        return DoctorException::whereDate('exception_date', $formattedDate)
            ->whereNull('doctor_id')
            ->first();
    }

    private function findScheduleForDay(int $dayOfWeek, ?int $doctorId): ?DoctorSchedule
    {
        if ($doctorId !== null) {
            $doctorSpecific = DoctorSchedule::where('day_of_week', $dayOfWeek)
                ->where('doctor_id', $doctorId)
                ->first();

            if ($doctorSpecific !== null) {
                return $doctorSpecific;
            }
        }

        return DoctorSchedule::where('day_of_week', $dayOfWeek)
            ->whereNull('doctor_id')
            ->first();
    }

    private function canOverrideCapacity(?Admin $actor): bool
    {
        if ($actor === null) {
            return false;
        }

        return $actor->hasRole('super_admin') || $actor->can('override_booking_capacity');
    }
}
