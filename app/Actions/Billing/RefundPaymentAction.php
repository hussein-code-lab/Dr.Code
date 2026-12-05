<?php

namespace App\Actions\Billing;

use App\Enums\CashShiftStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\CashShift;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RefundPaymentAction
{
    public function execute(
        Invoice $invoice,
        float $amount,
        PaymentMethod $paymentMethod,
        string $reason,
        ?int $processedBy = null,
        ?int $cashShiftId = null,
        ?Carbon $refundedAt = null,
    ): Payment {
        $normalizedAmount = round($amount, 2);
        $trimmedReason = trim($reason);

        if ($normalizedAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'يجب أن يكون مبلغ الاسترداد أكبر من صفر.',
            ]);
        }

        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'يجب توضيح سبب المرتجع المالي.',
            ]);
        }

        return DB::transaction(function () use (
            $invoice,
            $normalizedAmount,
            $paymentMethod,
            $trimmedReason,
            $processedBy,
            $cashShiftId,
            $refundedAt
        ): Payment {
            $lockedInvoice = Invoice::whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status === InvoiceStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'amount' => 'لا يمكن تسجيل مرتجع على فاتورة ملغاة.',
                ]);
            }

            $grossPaid = round((float) $lockedInvoice->payments()
                ->where('type', PaymentType::Payment)
                ->sum('amount'), 2);

            $alreadyRefunded = round((float) $lockedInvoice->payments()
                ->where('type', PaymentType::Refund)
                ->sum('amount'), 2);

            $netPaid = round(max(0.0, $grossPaid - $alreadyRefunded), 2);

            if ($netPaid <= 0.0) {
                throw ValidationException::withMessages([
                    'amount' => 'لا يوجد رصيد مدفوع على هذه الفاتورة لاسترداده.',
                ]);
            }

            if ($normalizedAmount > $netPaid) {
                throw ValidationException::withMessages([
                    'amount' => "مبلغ المرتجع يتجاوز صافي المبلغ المدفوع للفاتورة ({$netPaid} ج.م).",
                ]);
            }

            $actorId = $processedBy ?? auth('admin')->id();
            $resolvedShiftId = $cashShiftId;

            if ($resolvedShiftId === null && $actorId !== null) {
                $resolvedShiftId = CashShift::where('user_id', $actorId)
                    ->where('status', CashShiftStatus::Open)
                    ->lockForUpdate()
                    ->latest('opened_at')
                    ->value('id');
            }

            $refund = Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'cash_shift_id' => $resolvedShiftId,
                'type' => PaymentType::Refund,
                'amount' => $normalizedAmount,
                'payment_method' => $paymentMethod,
                'paid_at' => $refundedAt ?? now(),
                'received_by' => $actorId,
                'reason' => $trimmedReason,
                'notes' => "مرتجع: {$trimmedReason}",
            ]);

            $newPaidAmount = round(max(0.0, $netPaid - $normalizedAmount), 2);
            $newRemainingAmount = round(max(0.0, (float) $lockedInvoice->total_amount - $newPaidAmount), 2);
            $newStatus = $newPaidAmount <= 0.0
                ? InvoiceStatus::Refunded
                : InvoiceStatus::PartiallyPaid;

            $lockedInvoice->update([
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
                'status' => $newStatus,
            ]);

            if ($lockedInvoice->appointment_id) {
                $lockedInvoice->appointment()->update(['is_paid' => false]);
            }

            return $refund->fresh(['invoice', 'cashShift', 'receiver']);
        });
    }
}
