<?php

namespace App\Models;

use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class WhatsappLog extends Model
{
    use LogsActivity;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'prescription_id',
        'recipient_phone',
        'template_name',
        'message_type',
        'payload',
        'status',
        'meta_message_id',
        'error_message',
        'sent_at',
        'triggered_by',
    ];

    protected function casts(): array
    {
        return [
            'message_type' => WhatsappMessageType::class,
            'status' => WhatsappLogStatus::class,
            'payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('whatsapp_log')
            ->logOnly([
                'recipient_phone',
                'template_name',
                'message_type',
                'status',
                'meta_message_id',
                'error_message',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'تسجيل إرسال رسالة واتساب',
                'updated' => 'تحديث حالة رسالة واتساب',
                'deleted' => 'حذف سجل واتساب',
                default => $eventName,
            });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'triggered_by');
    }
}
