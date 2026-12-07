<?php

namespace App\Models;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Appointment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'service_id',
        'appointment_date',
        'queue_number',
        'type',
        'status',
        'source',
        'is_emergency',
        'fee',
        'is_paid',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'type' => AppointmentType::class,
            'status' => AppointmentStatus::class,
            'source' => AppointmentSource::class,
            'is_emergency' => 'boolean',
            'fee' => 'decimal:2',
            'is_paid' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('appointment')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'إنشاء موعد جديد',
                'updated' => 'تحديث بيانات الموعد',
                'deleted' => 'حذف موعد',
                default => $eventName,
            });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'doctor_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function bookingLabel(): string
    {
        return $this->service?->name ?? $this->type->getLabel();
    }

    /**
     * Single source of truth for waiting-room entry order:
     * 1. Active status priority (in_consultation -> waiting -> booked -> completed -> no_show -> cancelled)
     * 2. Emergency priority (is_emergency DESC)
     * 3. Queue number ascending (queue_number ASC)
     *
     * @param  Builder<Appointment>  $query
     * @return Builder<Appointment>
     */
    public function scopeOrderedByWaitingQueue(Builder $query): Builder
    {
        return $query
            ->orderByRaw(
                'CASE status WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 WHEN ? THEN 5 WHEN ? THEN 6 ELSE 7 END',
                [
                    AppointmentStatus::InConsultation->value,
                    AppointmentStatus::Waiting->value,
                    AppointmentStatus::Booked->value,
                    AppointmentStatus::Completed->value,
                    AppointmentStatus::NoShow->value,
                    AppointmentStatus::Cancelled->value,
                ]
            )
            ->orderByDesc('is_emergency')
            ->orderBy('queue_number');
    }

    /**
     * Unified queue ordering for multi-day tables:
     * 1. Today's appointments first, then upcoming dates ascending, then past dates descending
     * 2. Exact waiting-room entry order within each date (status priority -> is_emergency DESC -> queue_number ASC)
     *
     * @param  Builder<Appointment>  $query
     * @return Builder<Appointment>
     */
    public function scopeOrderedForQueueDisplay(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query
            ->orderByRaw(
                'CASE WHEN DATE(appointment_date) = ? THEN 0 WHEN DATE(appointment_date) > ? THEN 1 ELSE 2 END',
                [$today, $today]
            )
            ->orderByRaw('CASE WHEN DATE(appointment_date) >= ? THEN appointment_date END ASC', [$today])
            ->orderByRaw('CASE WHEN DATE(appointment_date) < ? THEN appointment_date END DESC', [$today])
            ->orderedByWaitingQueue();
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappLog::class)->latest('created_at');
    }
}
