<?php

use App\Actions\Billing\CreateOrUpdateInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Finance\OpenCashShiftAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\ServiceCategory;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Service;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('creates a multi-service invoice with discount and tracks partial then full payments accurately', function (): void {
    $receptionist = Admin::factory()->create(['name' => 'أحمد استقبال']);
    $receptionist->assignRole('receptionist');
    $this->actingAs($receptionist, 'admin');

    $shift = app(OpenCashShiftAction::class)->execute($receptionist, 200.00);

    $patient = Patient::create([
        'name' => 'نادية محمد',
        'phone' => '01055443322',
        'gender' => Gender::Female,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'fee' => 300,
    ]);

    $examService = Service::create([
        'name' => 'كشف طبي جديد',
        'code' => 'SRV-EXAM',
        'category' => ServiceCategory::Consultation,
        'default_price' => 300.00,
        'is_active' => true,
    ]);

    $ecgService = Service::create([
        'name' => 'رسم قلب',
        'code' => 'SRV-ECG',
        'category' => ServiceCategory::Procedure,
        'default_price' => 180.00,
        'is_active' => true,
    ]);

    $glucoseService = Service::create([
        'name' => 'قياس سكر',
        'code' => 'SRV-GLU',
        'category' => ServiceCategory::Lab,
        'default_price' => 40.00,
        'is_active' => true,
    ]);

    // Subtotal = 300 + 180 + (2 * 40) = 560, Discount = 60 => Total = 500
    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'appointment_id' => $appointment->id,
        'discount_amount' => 60.00,
        'discount_reason' => 'خصم متابعة دورية',
        'items' => [
            [
                'service_id' => $examService->id,
                'description' => $examService->name,
                'quantity' => 1,
                'unit_price' => 300.00,
            ],
            [
                'service_id' => $ecgService->id,
                'description' => $ecgService->name,
                'quantity' => 1,
                'unit_price' => 180.00,
            ],
            [
                'service_id' => $glucoseService->id,
                'description' => $glucoseService->name,
                'quantity' => 2,
                'unit_price' => 40.00,
            ],
        ],
    ]);

    expect($invoice->invoice_number)->toStartWith('INV-')
        ->and($invoice->items)->toHaveCount(3)
        ->and((float) $invoice->subtotal)->toBe(560.00)
        ->and((float) $invoice->discount_amount)->toBe(60.00)
        ->and((float) $invoice->total_amount)->toBe(500.00)
        ->and((float) $invoice->paid_amount)->toBe(0.00)
        ->and((float) $invoice->remaining_amount)->toBe(500.00)
        ->and($invoice->status)->toBe(InvoiceStatus::Unpaid)
        ->and($patient->outstandingBalance())->toBe(500.00);

    // First partial payment: 200 EGP cash
    $firstPayment = app(RecordPaymentAction::class)->execute(
        invoice: $invoice,
        amount: 200.00,
        paymentMethod: PaymentMethod::Cash,
        receivedBy: $receptionist->id,
    );

    $invoice->refresh();

    expect($firstPayment->cash_shift_id)->toBe($shift->id)
        ->and((float) $invoice->paid_amount)->toBe(200.00)
        ->and((float) $invoice->remaining_amount)->toBe(300.00)
        ->and($invoice->status)->toBe(InvoiceStatus::PartiallyPaid)
        ->and($patient->outstandingBalance())->toBe(300.00)
        ->and($appointment->fresh()->is_paid)->toBeFalse();

    // Reject overpayment exceeding remaining balance
    expect(fn () => app(RecordPaymentAction::class)->execute(
        invoice: $invoice,
        amount: 350.00,
        paymentMethod: PaymentMethod::Instapay,
        receivedBy: $receptionist->id,
    ))->toThrow(ValidationException::class);

    // Second partial payment settling the remaining 300 EGP via InstaPay
    $secondPayment = app(RecordPaymentAction::class)->execute(
        invoice: $invoice,
        amount: 300.00,
        paymentMethod: PaymentMethod::Instapay,
        receivedBy: $receptionist->id,
        referenceNumber: 'IPN-998877',
    );

    $invoice->refresh();

    expect($secondPayment->cash_shift_id)->toBe($shift->id)
        ->and($secondPayment->reference_number)->toBe('IPN-998877')
        ->and((float) $invoice->paid_amount)->toBe(500.00)
        ->and((float) $invoice->remaining_amount)->toBe(0.00)
        ->and($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($patient->outstandingBalance())->toBe(0.00)
        ->and($appointment->fresh()->is_paid)->toBeTrue();

    // Verify PDF receipt generation
    $this->actingAs($receptionist, 'admin')
        ->get(route('invoices.print', $invoice))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');
});
