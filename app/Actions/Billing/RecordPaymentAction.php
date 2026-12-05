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

final class RecordPaymentAction
{
    public function execute(
        Invoice $invoice,
        float $amount,
        PaymentMethod $paymentMethod,
        ?int $receivedBy = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?int $cashShiftId = null,
        ?Carbon $paidAt = null,
    ): Payment {
        $normalizedAmount = round($amount, 2);

        if ($normalizedAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'يجب أن يكون مبلغ الدفعة أكبر من صفر.',
            ]);
        }

        return DB::transaction(function () use (
            $invoice,
            $normalizedAmount,
            $paymentMethod,
            $receivedBy,
            $referenceNumber,
            $notes,
            $cashShiftId,
            $paidAt
        ): Payment {
            $lockedInvoice = Invoice::whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedInvoice->status, [InvoiceStatus::Cancelled, InvoiceStatus::Refunded], true)) {
                throw ValidationException::withMessages([
                    'amount' => 'لا يمكن تسجيل دفعة على فاتورة ملغاة أو مستردة.',
                ]);
            }

            $grossPaid = round((float) $lockedInvoice->payments()
                ->where('type', PaymentType::Payment)
                ->sum('amount'), 2);
            $refunded = round((float) $lockedInvoice->payments()
                ->where('type', PaymentType::Refund)
                ->sum('amount'), 2);

            $currentPaid = round(max(0.0, $grossPaid - $refunded), 2);
            $currentRemaining = round(max(0, (float) $lockedInvoice->total_amount - $currentPaid), 2);

            if ($currentRemaining <= 0.0) {
                throw ValidationException::withMessages([
                    'amount' => 'هذه الفاتورة مسددة بالكامل مسبقاً.',
                ]);
            }

            if ($normalizedAmount > $currentRemaining) {
                throw ValidationException::withMessages([
                    'amount' => "مبلغ الدفعة يتجاوز المبلغ المتبقي على الفاتورة ({$currentRemaining} ج.م).",
                ]);
            }

            $receiverId = $receivedBy ?? auth('admin')->id();
            $resolvedShiftId = $cashShiftId;

            if ($resolvedShiftId === null && $receiverId !== null) {
                $resolvedShiftId = CashShift::where('user_id', $receiverId)
                    ->where('status', CashShiftStatus::Open)
                    ->lockForUpdate()
                    ->latest('opened_at')
                    ->value('id');
            }

            $paymentTimestamp = $paidAt ?? now();

            $payment = Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'cash_shift_id' => $resolvedShiftId,
                'type' => PaymentType::Payment,
                'amount' => $normalizedAmount,
                'payment_method' => $paymentMethod,
                'reference_number' => filled($referenceNumber) ? trim($referenceNumber) : null,
                'paid_at' => $paymentTimestamp,
                'received_by' => $receiverId,
                'notes' => filled($notes) ? trim($notes) : null,
            ]);

            $newPaidAmount = round($currentPaid + $normalizedAmount, 2);
            $newRemainingAmount = round(max(0, (float) $lockedInvoice->total_amount - $newPaidAmount), 2);
            $newStatus = $newRemainingAmount <= 0.0
                ? InvoiceStatus::Paid
                : InvoiceStatus::PartiallyPaid;

            $lockedInvoice->update([
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
                'status' => $newStatus,
                'payment_method' => $paymentMethod,
                'paid_at' => $newStatus === InvoiceStatus::Paid ? $paymentTimestamp : $lockedInvoice->paid_at,
                'cash_shift_id' => $lockedInvoice->cash_shift_id ?? $resolvedShiftId,
            ]);

            if ($lockedInvoice->appointment_id && $newStatus === InvoiceStatus::Paid) {
                $lockedInvoice->appointment()->update(['is_paid' => true]);
            }

            return $payment->fresh(['invoice', 'cashShift', 'receiver']);
        });
    }
}
