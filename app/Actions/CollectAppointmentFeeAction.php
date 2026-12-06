<?php

namespace App\Actions;

use App\Actions\Billing\CreateOrUpdateInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Invoice;
use DomainException;
use Illuminate\Support\Facades\DB;

final class CollectAppointmentFeeAction
{
    public function __construct(
        public CreateOrUpdateInvoiceAction $createOrUpdateInvoiceAction,
        public RecordPaymentAction $recordPaymentAction,
    ) {}

    public function execute(
        Appointment $appointment,
        PaymentMethod $paymentMethod,
        ?int $collectedBy = null,
    ): Invoice {
        if ($appointment->is_paid) {
            throw new DomainException('تم سداد رسوم هذا الموعد مسبقاً.');
        }

        return DB::transaction(function () use ($appointment, $paymentMethod, $collectedBy): Invoice {
            $actorId = $collectedBy ?? auth('admin')->id();

            $appointment->loadMissing('service');

            $invoice = $this->createOrUpdateInvoiceAction->execute([
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->id,
                'created_by' => $actorId,
                'items' => [
                    [
                        'service_id' => $appointment->service_id,
                        'description' => $appointment->bookingLabel(),
                        'quantity' => 1,
                        'unit_price' => (float) $appointment->fee,
                    ],
                ],
            ]);

            if ((float) $invoice->remaining_amount > 0.0) {
                $this->recordPaymentAction->execute(
                    invoice: $invoice,
                    amount: (float) $invoice->remaining_amount,
                    paymentMethod: $paymentMethod,
                    receivedBy: $actorId,
                );
            }

            $appointment->update([
                'is_paid' => true,
            ]);

            return $invoice->fresh(['items', 'payments', 'patient', 'appointment']);
        });
    }
}
