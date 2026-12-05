<?php

namespace App\Models;

use App\Enums\CashShiftStatus;
use App\Enums\ExpensePaymentMethod;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CashShift extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
        'opened_at',
        'closed_at',
        'opening_balance',
        'expected_cash',
        'actual_cash',
        'difference',
        'status',
        'closing_notes',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_balance' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'actual_cash' => 'decimal:2',
            'difference' => 'decimal:2',
            'status' => CashShiftStatus::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cash_shift')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'فتح وردية خزينة',
                'updated' => 'تحديث / إغلاق وردية خزينة',
                'deleted' => 'حذف وردية خزينة',
                default => $eventName,
            });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function cashPaymentsTotal(): float
    {
        $gross = (float) $this->payments()
            ->where('type', PaymentType::Payment)
            ->where('payment_method', PaymentMethod::Cash)
            ->sum('amount');

        return round($gross - $this->cashRefundsTotal(), 2);
    }

    public function cashRefundsTotal(): float
    {
        return (float) $this->payments()
            ->where('type', PaymentType::Refund)
            ->where('payment_method', PaymentMethod::Cash)
            ->sum('amount');
    }

    public function nonCashPaymentsTotal(): float
    {
        $gross = (float) $this->payments()
            ->where('type', PaymentType::Payment)
            ->where('payment_method', '!=', PaymentMethod::Cash)
            ->sum('amount');

        $refunds = (float) $this->payments()
            ->where('type', PaymentType::Refund)
            ->where('payment_method', '!=', PaymentMethod::Cash)
            ->sum('amount');

        return round($gross - $refunds, 2);
    }

    public function cashExpensesTotal(): float
    {
        return (float) $this->expenses()
            ->where('payment_method', ExpensePaymentMethod::Cash)
            ->sum('amount');
    }

    public function calculateExpectedCash(): float
    {
        return round(
            (float) $this->opening_balance + $this->cashPaymentsTotal() - $this->cashExpensesTotal(),
            2
        );
    }
}
