<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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
        'phone',
        'address',
        'logo_path',
        'consultation_fee',
        'follow_up_fee',
        'urgent_consultation_fee',
        'working_hours_label',
    ];

    protected function casts(): array
    {
        return [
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
}
