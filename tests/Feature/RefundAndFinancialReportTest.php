<?php

use App\Actions\Billing\CreateOrUpdateInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Billing\RefundPaymentAction;
use App\Actions\Finance\CloseCashShiftAction;
use App\Actions\Finance\GenerateFinancialReportAction;
use App\Actions\Finance\OpenCashShiftAction;
use App\Actions\Finance\RecordExpenseAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ExpenseCategory;
use App\Enums\ExpensePaymentMethod;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('processes partial and full refunds, deducts cash refunds from cash shift expected_cash, and blocks over-refunds', function (): void {
    $accountant = Admin::factory()->create(['name' => 'المحاسب']);
    $accountant->assignRole('accountant');

    $superAdmin = Admin::factory()->create(['name' => 'المدير']);
    $superAdmin->assignRole('super_admin');
    $this->actingAs($superAdmin, 'admin');

    $shift = app(OpenCashShiftAction::class)->execute($superAdmin, 500.00);

    $patient = Patient::create([
        'name' => 'وليد محمود',
        'phone' => '01066778899',
        'gender' => Gender::Male,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'fee' => 600,
    ]);

    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'appointment_id' => $appointment->id,
        'items' => [
            ['description' => 'كشف وسونار', 'quantity' => 1, 'unit_price' => 600.00],
        ],
    ]);

    // Pay 400 cash + 200 card => total paid 600 (Paid)
    app(RecordPaymentAction::class)->execute($invoice, 400.00, PaymentMethod::Cash, $superAdmin->id);
    app(RecordPaymentAction::class)->execute($invoice, 200.00, PaymentMethod::Card, $superAdmin->id);

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($appointment->fresh()->is_paid)->toBeTrue();

    // Partial cash refund of 150 EGP
    $partialRefund = app(RefundPaymentAction::class)->execute(
        invoice: $invoice,
        amount: 150.00,
        paymentMethod: PaymentMethod::Cash,
        reason: 'إلغاء فحص السونار',
        processedBy: $superAdmin->id,
    );

    $invoice->refresh();

    expect($partialRefund->type)->toBe(PaymentType::Refund)
        ->and($partialRefund->cash_shift_id)->toBe($shift->id)
        ->and((float) $invoice->paid_amount)->toBe(450.00)
        ->and((float) $invoice->remaining_amount)->toBe(150.00)
        ->and($invoice->status)->toBe(InvoiceStatus::PartiallyPaid)
        ->and($appointment->fresh()->is_paid)->toBeFalse();

    // Over-refund exceeding net paid (450) must be rejected
    expect(fn () => app(RefundPaymentAction::class)->execute(
        invoice: $invoice,
        amount: 500.00,
        paymentMethod: PaymentMethod::Cash,
        reason: 'مبلغ زائد',
        processedBy: $superAdmin->id,
    ))->toThrow(ValidationException::class);

    // Refund remaining 450 via BankTransfer => invoice becomes Refunded
    app(RefundPaymentAction::class)->execute(
        invoice: $invoice,
        amount: 450.00,
        paymentMethod: PaymentMethod::BankTransfer,
        reason: 'استرداد كامل',
        processedBy: $superAdmin->id,
    );

    $invoice->refresh();
    expect((float) $invoice->paid_amount)->toBe(0.00)
        ->and($invoice->status)->toBe(InvoiceStatus::Refunded);

    // Close cash shift: opening 500 + cash in 400 - cash refund 150 = 750.00 expected
    $closedShift = app(CloseCashShiftAction::class)->execute($shift, 750.00);

    expect((float) $closedShift->expected_cash)->toBe(750.00)
        ->and((float) $closedShift->difference)->toBe(0.00);

    // Refund activity logged
    expect(
        Activity::query()
            ->where('subject_type', Payment::class)
            ->where('subject_id', $partialRefund->id)
            ->where('event', 'created')
            ->exists()
    )->toBeTrue();
});

it('generates accurate financial period reports and restricts access to super_admin and accountant only', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'مدير']);
    $superAdmin->assignRole('super_admin');

    $accountant = Admin::factory()->create(['name' => 'محاسب']);
    $accountant->assignRole('accountant');

    $doctor = Admin::factory()->create(['name' => 'طبيب']);
    $doctor->assignRole('doctor');

    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $this->actingAs($superAdmin, 'admin');

    $patient = Patient::create([
        'name' => 'إيمان طارق',
        'phone' => '01122334466',
        'gender' => Gender::Female,
    ]);

    // Invoice: subtotal 1000, discount 100 => total 900
    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'discount_amount' => 100.00,
        'items' => [
            ['description' => 'باقة فحوصات', 'quantity' => 1, 'unit_price' => 1000.00],
        ],
    ]);

    // Collections: 500 cash + 400 instapay = 900 gross
    app(RecordPaymentAction::class)->execute($invoice, 500.00, PaymentMethod::Cash, $superAdmin->id);
    app(RecordPaymentAction::class)->execute($invoice, 400.00, PaymentMethod::Instapay, $superAdmin->id);

    // Refund: 100 cash => net collections = 800
    app(RefundPaymentAction::class)->execute($invoice, 100.00, PaymentMethod::Cash, 'تعديل باقة', $superAdmin->id);

    // Expenses: 150 medical supplies + 100 utilities = 250
    app(RecordExpenseAction::class)->execute([
        'category' => ExpenseCategory::MedicalSupplies,
        'title' => 'مستلزمات',
        'amount' => 150.00,
        'payment_method' => ExpensePaymentMethod::Cash,
        'expense_date' => today(),
    ]);

    app(RecordExpenseAction::class)->execute([
        'category' => ExpenseCategory::Utilities,
        'title' => 'كهرباء ومياه',
        'amount' => 100.00,
        'payment_method' => ExpensePaymentMethod::Transfer,
        'expense_date' => today(),
    ]);

    // Net operating profit = 800 - 250 = 550.00
    $report = app(GenerateFinancialReportAction::class)->execute(today()->startOfMonth(), today());

    expect($report['invoices_count'])->toBe(1)
        ->and($report['gross_invoiced'])->toBe(1000.00)
        ->and($report['total_discounts'])->toBe(100.00)
        ->and($report['net_invoiced'])->toBe(900.00)
        ->and($report['gross_collections'])->toBe(900.00)
        ->and($report['total_refunds'])->toBe(100.00)
        ->and($report['net_collections'])->toBe(800.00)
        ->and($report['collections_by_method']['cash']['total'])->toBe(500.00)
        ->and($report['collections_by_method']['instapay']['total'])->toBe(400.00)
        ->and($report['total_expenses'])->toBe(250.00)
        ->and($report['expenses_by_category']['medical_supplies']['total'])->toBe(150.00)
        ->and($report['net_operating_profit'])->toBe(550.00);

    // Access control on Filament page and PDF route
    $this->actingAs($superAdmin, 'admin')
        ->get('/admin/financial-report-page')
        ->assertSuccessful();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/financial-report-page')
        ->assertSuccessful();

    $this->actingAs($accountant, 'admin')
        ->get(route('reports.financial.print', ['start_date' => today()->toDateString(), 'end_date' => today()->toDateString()]))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($doctor, 'admin')
        ->get('/admin/financial-report-page')
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/financial-report-page')
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get(route('reports.financial.print'))
        ->assertForbidden();
});
