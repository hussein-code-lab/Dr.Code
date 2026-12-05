<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Prescription extends Model
{
    use LogsActivity;

    protected $fillable = [
        'consultation_id',
        'patient_id',
        'general_advice',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('prescription')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'إنشاء روشتة طبية',
                'updated' => 'تعديل روشتة طبية',
                'deleted' => 'حذف روشتة طبية',
                default => $eventName,
            });
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Prescription $prescription): void {
            if (blank($prescription->patient_id) && $prescription->consultation) {
                $prescription->patient_id = $prescription->consultation->patient_id;
            }
        });
    }
}
