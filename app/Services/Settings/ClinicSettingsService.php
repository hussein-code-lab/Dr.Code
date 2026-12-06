<?php

namespace App\Services\Settings;

use App\Enums\AppointmentType;
use App\Models\ClinicSetting;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class ClinicSettingsService
{
    public const string CACHE_KEY = 'clinic_settings.current';

    public function get(): ClinicSetting
    {
        try {
            if (! Schema::hasTable('clinic_settings')) {
                return $this->defaultInstance();
            }

            return Cache::rememberForever(self::CACHE_KEY, function (): ClinicSetting {
                return ClinicSetting::query()->first() ?? $this->defaultInstance();
            });
        } catch (Throwable) {
            return $this->defaultInstance();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): ClinicSetting
    {
        $setting = ClinicSetting::query()->first();

        if ($setting) {
            $setting->update($data);
        } else {
            $setting = ClinicSetting::create($data);
        }

        $this->clearCache();

        return $setting->fresh();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function feeForType(AppointmentType $type): float
    {
        $settings = $this->get();

        return match ($type) {
            AppointmentType::Examination => (float) ($settings->consultation_fee ?? 300.00),
            AppointmentType::FollowUp => (float) ($settings->follow_up_fee ?? 150.00),
            AppointmentType::Consultation => (float) ($settings->urgent_consultation_fee ?? 200.00),
        };
    }

    public function workingHoursDisplay(): string
    {
        $settings = $this->get();

        if (filled($settings->working_hours_label)) {
            return (string) $settings->working_hours_label;
        }

        try {
            if (! Schema::hasTable('doctor_schedules')) {
                return 'السبت – الخميس | 04:00 م – 10:00 م';
            }

            $workingDays = DoctorSchedule::query()
                ->whereNull('doctor_id')
                ->where('is_working_day', true)
                ->orderBy('day_of_week')
                ->get();

            if ($workingDays->isEmpty()) {
                return 'السبت – الخميس | 04:00 م – 10:00 م';
            }

            $dayNames = $workingDays
                ->map(fn (DoctorSchedule $schedule): string => $schedule->day_of_week->getLabel())
                ->values();

            $daysSummary = $dayNames->count() >= 2
                ? $dayNames->first().' – '.$dayNames->last()
                : (string) $dayNames->first();

            $firstSchedule = $workingDays->first();
            $start = Carbon::parse($firstSchedule->start_time)->format('h:i A');
            $end = Carbon::parse($firstSchedule->end_time)->format('h:i A');
            $startAr = str_replace(['AM', 'PM'], ['ص', 'م'], $start);
            $endAr = str_replace(['AM', 'PM'], ['ص', 'م'], $end);

            return "{$daysSummary} | {$startAr} – {$endAr}";
        } catch (Throwable) {
            return 'السبت – الخميس | 04:00 م – 10:00 م';
        }
    }

    private function defaultInstance(): ClinicSetting
    {
        return new ClinicSetting([
            'clinic_name' => (string) config('services.whatsapp.clinic_name', 'عيادة د. كود'),
            'doctor_name' => 'د. أحمد محمود',
            'doctor_specialty' => 'استشاري الباطنة والطب العام',
            'doctor_qualifications' => 'زمالة الكلية الملكية للأطباء — دكتوراه الأمراض الباطنية',
            'doctor_bio' => 'رعاية طبية شاملة مبنية على أحدث البروتوكولات العالمية، مع اهتمام دقيق بالتشخيص السليم والمتابعة المستمرة لكل حالة بملف طبي إلكتروني آمن.',
            'years_of_experience' => 12,
            'phone' => null,
            'address' => null,
            'map_url' => null,
            'logo_path' => null,
            'doctor_photo_path' => null,
            'consultation_fee' => 300.00,
            'follow_up_fee' => 150.00,
            'urgent_consultation_fee' => 200.00,
            'working_hours_label' => null,
        ]);
    }
}
