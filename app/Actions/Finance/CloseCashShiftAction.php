<?php

namespace App\Actions\Finance;

use App\Enums\CashShiftStatus;
use App\Enums\ExpensePaymentMethod;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\CashShift;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CloseCashShiftAction
{
    public function execute(
        CashShift $shift,
        float $actualCash,
        ?string $closingNotes = null,
        ?int $verifiedBy = null,
    ): CashShift {
        $normalizedActualCash = round($actualCash, 2);

        if ($normalizedActualCash < 0.0) {
            throw ValidationException::withMessages([
                'actual_cash' => 'المبلغ الفعلي في الخزينة لا يمكن أن يكون سالباً.',
            ]);
        }

        return DB::transaction(function () use ($shift, $normalizedActualCash, $closingNotes, $verifiedBy): CashShift {
            $lockedShift = CashShift::whereKey($shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShift->status === CashShiftStatus::Closed) {
                throw ValidationException::withMessages([
                    'actual_cash' => 'هذه الوردية مغلقة مسبقاً.',
                ]);
            }

            $grossCashPayments = round((float) $lockedShift->payments()
                ->where('type', PaymentType::Payment)
                ->where('payment_method', PaymentMethod::Cash)
                ->sum('amount'), 2);

            $cashRefunds = round((float) $lockedShift->payments()
                ->where('type', PaymentType::Refund)
                ->where('payment_method', PaymentMethod::Cash)
                ->sum('amount'), 2);

            $cashExpenses = round((float) $lockedShift->expenses()
                ->where('payment_method', ExpensePaymentMethod::Cash)
                ->sum('amount'), 2);

            $expectedCash = round(
                (float) $lockedShift->opening_balance + $grossCashPayments - $cashRefunds - $cashExpenses,
                2
            );
            $difference = round($normalizedActualCash - $expectedCash, 2);

            $lockedShift->update([
                'closed_at' => now(),
                'expected_cash' => $expectedCash,
                'actual_cash' => $normalizedActualCash,
                'difference' => $difference,
                'status' => CashShiftStatus::Closed,
                'closing_notes' => filled($closingNotes) ? trim($closingNotes) : null,
                'verified_by' => $verifiedBy,
            ]);

            return $lockedShift->fresh(['user', 'verifier', 'payments', 'expenses']);
        });
    }
}
