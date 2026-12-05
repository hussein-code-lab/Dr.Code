<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentType;
use App\Models\Admin;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateOrUpdateInvoiceAction
{
    /**
     * @param  array{
     *     patient_id: int,
     *     appointment_id?: int|null,
     *     cash_shift_id?: int|null,
     *     discount_amount?: float|int|string|null,
     *     discount_reason?: string|null,
     *     status?: InvoiceStatus|string|null,
     *     created_by?: int|null,
     *     items: array<int, array{
     *         service_id?: int|null,
     *         description: string,
     *         quantity?: int|string,
     *         unit_price: float|int|string,
     *     }>
     * }  $data
     */
    public function execute(array $data, ?Invoice $invoice = null): Invoice
    {
        $items = array_values(array_filter($data['items'] ?? [], fn (array $item): bool => filled($item['description'] ?? null)));

        if (count($items) === 0) {
            throw ValidationException::withMessages([
                'items' => 'يجب إضافة بند خدمة واحد على الأقل للفاتورة.',
            ]);
        }

        return DB::transaction(function () use ($data, $items, $invoice): Invoice {
            $lockedInvoice = $invoice
                ? Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail()
                : null;

            $normalizedItems = [];
            $subtotal = 0.0;

            foreach ($items as $item) {
                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                $unitPrice = round(max(0, (float) ($item['unit_price'] ?? 0)), 2);
                $totalPrice = round($quantity * $unitPrice, 2);
                $subtotal = round($subtotal + $totalPrice, 2);

                $normalizedItems[] = [
                    'service_id' => filled($item['service_id'] ?? null) ? (int) $item['service_id'] : null,
                    'description' => trim((string) $item['description']),
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice,
                ];
            }

            $discountAmount = round(max(0, (float) ($data['discount_amount'] ?? 0)), 2);

            if ($discountAmount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'قيمة الخصم لا يمكن أن تتجاوز المجموع الفرعي للفاتورة.',
                ]);
            }

            $totalAmount = round(max(0, $subtotal - $discountAmount), 2);
            $paidAmount = $lockedInvoice
                ? round(max(
                    0.0,
                    (float) $lockedInvoice->payments()->where('type', PaymentType::Payment)->sum('amount')
                    - (float) $lockedInvoice->payments()->where('type', PaymentType::Refund)->sum('amount')
                ), 2)
                : 0.0;

            if ($paidAmount > $totalAmount) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'إجمالي الفاتورة بعد الخصم أقل من المبلغ المسدد بالفعل.',
                ]);
            }

            $remainingAmount = round(max(0, $totalAmount - $paidAmount), 2);

            $requestedStatus = isset($data['status'])
                ? ($data['status'] instanceof InvoiceStatus ? $data['status'] : InvoiceStatus::from($data['status']))
                : null;

            if (in_array($requestedStatus, [InvoiceStatus::Draft, InvoiceStatus::Cancelled, InvoiceStatus::Refunded], true)) {
                $status = $requestedStatus;
            } elseif ($remainingAmount <= 0.0 && $totalAmount >= 0.0 && ($paidAmount > 0.0 || $totalAmount === 0.0)) {
                $status = InvoiceStatus::Paid;
            } elseif ($paidAmount > 0.0) {
                $status = InvoiceStatus::PartiallyPaid;
            } else {
                $status = InvoiceStatus::Unpaid;
            }

            $createdBy = $data['created_by'] ?? auth('admin')->id();
            $cashShiftId = $data['cash_shift_id'] ?? $lockedInvoice?->cash_shift_id;

            if ($cashShiftId === null && $createdBy !== null) {
                $cashShiftId = Admin::find($createdBy)?->activeCashShift()?->id;
            }

            $attributes = [
                'patient_id' => (int) $data['patient_id'],
                'appointment_id' => filled($data['appointment_id'] ?? null) ? (int) $data['appointment_id'] : null,
                'cash_shift_id' => $cashShiftId,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'discount_reason' => filled($data['discount_reason'] ?? null) ? trim((string) $data['discount_reason']) : null,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'amount' => $totalAmount,
                'status' => $status,
                'paid_at' => $status === InvoiceStatus::Paid ? ($lockedInvoice?->paid_at ?? now()) : $lockedInvoice?->paid_at,
                'created_by' => $lockedInvoice?->created_by ?? $createdBy,
            ];

            if ($lockedInvoice) {
                $lockedInvoice->update($attributes);
                $lockedInvoice->items()->delete();
                $targetInvoice = $lockedInvoice;
            } else {
                $targetInvoice = Invoice::create($attributes);
            }

            foreach ($normalizedItems as $itemData) {
                $targetInvoice->items()->create($itemData);
            }

            if ($targetInvoice->appointment_id && $status === InvoiceStatus::Paid) {
                $targetInvoice->appointment()->update(['is_paid' => true]);
            }

            return $targetInvoice->fresh(['items.service', 'payments', 'patient', 'appointment']);
        });
    }
}
