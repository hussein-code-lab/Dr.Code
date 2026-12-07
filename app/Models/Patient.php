<?php

namespace App\Models;

use App\Actions\GeneratePatientCodeAction;
use App\Enums\BloodGroup;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Patient extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'name',
        'phone',
        'national_id',
        'birth_date',
        'gender',
        'blood_group',
        'blood_type',
        'medical_history',
        'drug_allergies',
        'chronic_diseases',
        'clinical_alert_notes',
        'is_pregnant_or_lactating',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'gender' => Gender::class,
            'blood_group' => BloodGroup::class,
            'medical_history' => 'array',
            'drug_allergies' => 'array',
            'chronic_diseases' => 'array',
            'is_pregnant_or_lactating' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('patient')
            ->logOnly([
                'blood_type',
                'blood_group',
                'drug_allergies',
                'chronic_diseases',
                'clinical_alert_notes',
                'is_pregnant_or_lactating',
                'medical_history',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'تسجيل بيانات طبية مبدئية للمريض',
                'updated' => 'تحديث التنبيهات الطبية والملف السريري للمريض',
                'deleted' => 'حذف ملف مريض',
                default => $eventName,
            });
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(PatientVitals::class)->latest('recorded_at');
    }

    public function medicalAttachments(): HasMany
    {
        return $this->hasMany(MedicalAttachment::class)->latest('test_date');
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappLog::class)->latest('created_at');
    }

    public function outstandingBalance(): float
    {
        return (float) $this->invoices()
            ->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::PartiallyPaid])
            ->sum('remaining_amount');
    }

    public function totalInvoicedAmount(): float
    {
        return (float) $this->invoices()
            ->where('status', '!=', InvoiceStatus::Cancelled)
            ->sum('total_amount');
    }

    public function totalPaidAmount(): float
    {
        return (float) $this->invoices()
            ->where('status', '!=', InvoiceStatus::Cancelled)
            ->sum('paid_amount');
    }

    public function ageLabel(): ?string
    {
        if (! $this->birth_date) {
            return null;
        }

        $years = (int) $this->birth_date->diffInYears(now());

        if ($years >= 1) {
            return "{$years} سنة";
        }

        $months = max(1, (int) $this->birth_date->diffInMonths(now()));

        return "{$months} شهر";
    }

    public function getOutstandingBalanceAttribute(): float
    {
        return $this->outstandingBalance();
    }

    public function resolvedBloodType(): ?string
    {
        return filled($this->blood_type) ? $this->blood_type : $this->blood_group?->value;
    }

    public function hasClinicalAlerts(): bool
    {
        return ! empty($this->drug_allergies)
            || ! empty($this->chronic_diseases)
            || filled($this->clinical_alert_notes)
            || (bool) $this->is_pregnant_or_lactating
            || filled($this->resolvedBloodType());
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient): void {
            if (blank($patient->code)) {
                $patient->code = app(GeneratePatientCodeAction::class)->execute();
            }
        });

        static::saving(function (Patient $patient): void {
            if (filled($patient->blood_type) && blank($patient->blood_group)) {
                $enum = BloodGroup::tryFrom($patient->blood_type);
                if ($enum !== null) {
                    $patient->blood_group = $enum;
                }
            } elseif (blank($patient->blood_type) && $patient->blood_group instanceof BloodGroup) {
                $patient->blood_type = $patient->blood_group->value;
            }
        });
    }
}
