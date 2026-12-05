<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class PatientVitals extends Model
{
    use LogsActivity;

    protected $table = 'patient_vitals';

    protected $fillable = [
        'patient_id',
        'consultation_id',
        'blood_pressure_systolic',
        'blood_pressure_diastolic',
        'heart_rate',
        'temperature',
        'weight_kg',
        'blood_sugar',
        'oxygen_saturation',
        'recorded_by',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'blood_pressure_systolic' => 'integer',
            'blood_pressure_diastolic' => 'integer',
            'heart_rate' => 'integer',
            'temperature' => 'decimal:1',
            'weight_kg' => 'decimal:2',
            'blood_sugar' => 'integer',
            'oxygen_saturation' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('patient_vitals')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'تسجيل علامات حيوية للمريض',
                'updated' => 'تحديث علامات حيوية للمريض',
                'deleted' => 'حذف قراءة علامات حيوية',
                default => $eventName,
            });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by');
    }

    public function formattedBloodPressure(): string
    {
        if ($this->blood_pressure_systolic === null || $this->blood_pressure_diastolic === null) {
            return '—';
        }

        return "{$this->blood_pressure_systolic}/{$this->blood_pressure_diastolic}";
    }
}
