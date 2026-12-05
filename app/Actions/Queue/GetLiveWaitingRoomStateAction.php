<?php

namespace App\Actions\Queue;

use App\Enums\AppointmentStatus;
use App\Enums\Gender;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

final class GetLiveWaitingRoomStateAction
{
    public const string CLINIC_STATUS_CACHE_KEY = 'clinic_waiting_room_status';

    /**
     * @return array{
     *     clinic_name: string,
     *     clinic_status: string,
     *     clinic_status_label: string,
     *     current_patient: array{queue_number: int, display_name: string, announcement_text: string, is_emergency: bool}|null,
     *     next_patients: array<int, array{queue_number: int, display_name: string, is_emergency: bool}>,
     *     waiting_count: int,
     *     updated_at: string,
     * }
     */
    public function execute(?int $doctorId = null, Carbon|string|null $date = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : today()->toDateString();

        $current = Appointment::query()
            ->with('patient:id,name,gender')
            ->whereDate('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::InConsultation)
            ->when($doctorId !== null, fn ($query) => $query->where('doctor_id', $doctorId))
            ->latest('updated_at')
            ->first(['id', 'patient_id', 'queue_number', 'is_emergency', 'updated_at']);

        $waitingQuery = Appointment::query()
            ->with('patient:id,name')
            ->whereDate('appointment_date', $targetDate)
            ->where('status', AppointmentStatus::Waiting)
            ->when($doctorId !== null, fn ($query) => $query->where('doctor_id', $doctorId))
            ->orderByDesc('is_emergency')
            ->orderBy('queue_number');

        $waitingCount = (clone $waitingQuery)->count();

        $nextPatients = $waitingQuery
            ->limit(5)
            ->get(['id', 'patient_id', 'queue_number', 'is_emergency'])
            ->map(fn (Appointment $appointment): array => [
                'queue_number' => (int) $appointment->queue_number,
                'display_name' => $this->formatDisplayName((string) ($appointment->patient?->name ?? '')),
                'is_emergency' => (bool) $appointment->is_emergency,
            ])
            ->values()
            ->all();

        $clinicStatus = (string) Cache::get(self::CLINIC_STATUS_CACHE_KEY, 'open');

        return [
            'clinic_name' => (string) config('services.whatsapp.clinic_name', 'عيادة د. كود'),
            'clinic_status' => $clinicStatus,
            'clinic_status_label' => $clinicStatus === 'break'
                ? 'استراحة قصيرة للطبيب'
                : 'العيادة مفتوحة وتستقبل الحالات',
            'current_patient' => $current ? [
                'queue_number' => (int) $current->queue_number,
                'display_name' => $this->formatDisplayName((string) ($current->patient?->name ?? '')),
                'announcement_text' => $this->buildAnnouncementText($current),
                'is_emergency' => (bool) $current->is_emergency,
            ] : null,
            'next_patients' => $nextPatients,
            'waiting_count' => $waitingCount,
            'updated_at' => now()->format('h:i:s A'),
        ];
    }

    public function buildAnnouncementText(Appointment $appointment): string
    {
        $queueNumber = (int) $appointment->queue_number;
        $isEmergency = (bool) $appointment->is_emergency;
        $privacyMode = (string) config('services.waiting_room.privacy_mode', 'short_name');

        if ($privacyMode === 'queue_only') {
            return $isEmergency
                ? "حالة طوارئ، يرجى التفضل بالدخول فوراً إلى غرفة الكشف، الدور رقم {$queueNumber}"
                : "يرجى التفضل بالدخول إلى غرفة الكشف، الدور رقم {$queueNumber}";
        }

        $spokenName = $this->formatSpokenName((string) ($appointment->patient?->name ?? ''));
        $isFemale = $appointment->patient?->gender === Gender::Female;
        $greeting = $isFemale ? 'تفضلي بالدخول' : 'تفضل بالدخول';

        if ($isEmergency) {
            return "حالة طوارئ، {$greeting} فوراً إلى غرفة الكشف، الدور رقم {$queueNumber}، {$spokenName}";
        }

        return "{$greeting} إلى غرفة الكشف، الدور رقم {$queueNumber}، {$spokenName}";
    }

    public function formatSpokenName(string $fullName): string
    {
        $parts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return 'مريضنا العزيز';
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        return "{$parts[0]} {$parts[1]}";
    }

    public function formatDisplayName(string $fullName): string
    {
        $parts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return 'مريض';
        }

        $privacyMode = (string) config('services.waiting_room.privacy_mode', 'short_name');

        if ($privacyMode === 'queue_only') {
            return 'زائر';
        }

        $firstName = $parts[0];

        if (count($parts) === 1) {
            return $firstName;
        }

        $lastInitial = mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');

        return "{$firstName} {$lastInitial}.";
    }
}
