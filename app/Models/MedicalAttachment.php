<?php

namespace App\Models;

use App\Enums\MedicalAttachmentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MedicalAttachment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'patient_id',
        'consultation_id',
        'type',
        'title',
        'test_date',
        'lab_or_center_name',
        'result_summary',
        'is_abnormal',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => MedicalAttachmentType::class,
            'test_date' => 'date',
            'is_abnormal' => 'boolean',
            'file_size' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('medical_attachment')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'رفع مرفق طبي جديد (تحليل / أشعة)',
                'updated' => 'تحديث بيانات مرفق طبي',
                'deleted' => 'حذف مرفق طبي',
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

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by');
    }

    public function formattedFileSize(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return "{$bytes} B";
    }
}
