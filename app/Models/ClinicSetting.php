<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ClinicSetting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'clinic_name',
        'doctor_name',
        'doctor_specialty',
        'doctor_qualifications',
        'doctor_bio',
        'years_of_experience',
        'phone',
        'address',
        'map_url',
        'logo_path',
        'doctor_photo_path',
        'consultation_fee',
        'follow_up_fee',
        'urgent_consultation_fee',
        'working_hours_label',
    ];

    protected function casts(): array
    {
        return [
            'years_of_experience' => 'integer',
            'consultation_fee' => 'decimal:2',
            'follow_up_fee' => 'decimal:2',
            'urgent_consultation_fee' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('clinic_settings')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'تهيئة إعدادات العيادة',
                'updated' => 'تحديث إعدادات العيادة والأسعار',
                default => $eventName,
            });
    }

    public function doctorPhotoUrl(): string
    {
        if (filled($this->doctor_photo_path) && Storage::disk('public')->exists($this->doctor_photo_path)) {
            return Storage::disk('public')->url($this->doctor_photo_path);
        }

        return asset('images/doctor-portrait.jpg');
    }

    public function logoUrl(): ?string
    {
        if (filled($this->logo_path) && Storage::disk('public')->exists($this->logo_path)) {
            return Storage::disk('public')->url($this->logo_path);
        }

        return null;
    }

    public function resolvedMapUrl(): ?string
    {
        if (filled($this->map_url)) {
            return (string) $this->map_url;
        }

        $fallback = (string) config('services.whatsapp.clinic_location_url', '');

        return $fallback !== '' ? $fallback : null;
    }
}
