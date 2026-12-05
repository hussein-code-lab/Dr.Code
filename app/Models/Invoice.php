<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Invoice extends Model
{
    use LogsActivity;

    protected $fillable = [
        'invoice_number',
        'appointment_id',
        'patient_id',
        'cash_shift_id',
        'collected_by',
        'amount',
        'payment_method',
        'paid_at',
        'subtotal',
        'discount_amount',
        'discount_reason',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'status' => InvoiceStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('invoice')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'إصدار فاتورة جديدة',
                'updated' => 'تعديل بيانات الفاتورة',
                'deleted' => 'حذف فاتورة',
                default => $eventName,
            });
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            if (blank($invoice->invoice_number)) {
                $prefix = 'INV-'.now()->format('Y').'-';
                $lastNumber = static::where('invoice_number', 'like', "{$prefix}%")
                    ->orderByDesc('id')
                    ->value('invoice_number');

                $nextSequence = $lastNumber
                    ? ((int) substr($lastNumber, strlen($prefix))) + 1
                    : 1;

                $invoice->invoice_number = $prefix.str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
            }
        });
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
