<?php

use App\Actions\Billing\CreateOrUpdateInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Finance\CloseCashShiftAction;
use App\Actions\Finance\OpenCashShiftAction;
use App\Actions\Finance\RecordExpenseAction;
use App\Enums\CashShiftStatus;
use App\Enums\ExpenseCategory;
use App\Enums\ExpensePaymentMethod;
use App\Enums\Gender;
use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Patient;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('calculates expected cash and shortage accurately when closing a cash shift', function (): void {
    $receptionist = Admin::factory()->create(['name' => 'منى استقبال']);
    $receptionist->assignRole('receptionist');
    $this->actingAs($receptionist, 'admin');

    $shift = app(OpenCashShiftAction::class)->execute($receptionist, 500.00);

    // Cannot open two simultaneous shifts for the same employee
    expect(fn () => app(OpenCashShiftAction::class)->execute($receptionist, 100.00))
        ->toThrow(ValidationException::class);

    $patient = Patient::create([
        'name' => 'حسام الدين',
        'phone' => '01112223334',
        'gender' => Gender::Male,
    ]);

    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'items' => [
            ['description' => 'باقة فحص شامل', 'quantity' => 1, 'unit_price' => 1150.00],
        ],
    ]);

    // Cash payments: 300 + 250 = 550
    app(RecordPaymentAction::class)->execute($invoice, 300.00, PaymentMethod::Cash, $receptionist->id);
    app(RecordPaymentAction::class)->execute($invoice, 250.00, PaymentMethod::Cash, $receptionist->id);

    // Non-cash payments: Card 400 + InstaPay 200 = 600 (must NOT affect expected_cash)
    app(RecordPaymentAction::class)->execute($invoice, 400.00, PaymentMethod::Card, $receptionist->id);
    app(RecordPaymentAction::class)->execute($invoice, 200.00, PaymentMethod::Instapay, $receptionist->id);

    // Cash expenses: 120 + 30 = 150
    app(RecordExpenseAction::class)->execute([
        'category' => ExpenseCategory::MedicalSupplies,
        'title' => 'شاش ومطهرات',
        'amount' => 120.00,
        'payment_method' => ExpensePaymentMethod::Cash,
    ]);

    app(RecordExpenseAction::class)->execute([
        'category' => ExpenseCategory::Hospitality,
        'title' => 'ضيافة ومياه',
        'amount' => 30.00,
        'payment_method' => ExpensePaymentMethod::Cash,
    ]);

    // Transfer expense: 200 (must NOT deduct from cash drawer)
    app(RecordExpenseAction::class)->execute([
        'category' => ExpenseCategory::Utilities,
        'title' => 'فاتورة إنترنت العيادة',
        'amount' => 200.00,
        'payment_method' => ExpensePaymentMethod::Transfer,
        'cash_shift_id' => $shift->id,
    ]);

    // Expected cash = 500 (opening) + 550 (cash payments) - 150 (cash expenses) = 900.00
    // Actual cash counted = 880.00 => Difference = -20.00 (shortage)
    $closedShift = app(CloseCashShiftAction::class)->execute(
        shift: $shift,
        actualCash: 880.00,
        closingNotes: 'عجز 20 ج.م فكة غير مسجلة',
    );

    expect($closedShift->status)->toBe(CashShiftStatus::Closed)
        ->and($closedShift->closed_at)->not->toBeNull()
        ->and((float) $closedShift->expected_cash)->toBe(900.00)
        ->and((float) $closedShift->actual_cash)->toBe(880.00)
        ->and((float) $closedShift->difference)->toBe(-20.00)
        ->and($closedShift->closing_notes)->toBe('عجز 20 ج.م فكة غير مسجلة');

    // Verify Z-Report PDF generation
    $this->actingAs($receptionist, 'admin')
        ->get(route('cash-shifts.print', $closedShift))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('records positive cash overage accurately when actual cash exceeds expected cash', function (): void {
    $receptionist = Admin::factory()->create(['name' => 'سمر استقبال']);
    $receptionist->assignRole('receptionist');
    $this->actingAs($receptionist, 'admin');

    $shift = app(OpenCashShiftAction::class)->execute($receptionist, 100.00);

    $closedShift = app(CloseCashShiftAction::class)->execute(
        shift: $shift,
        actualCash: 135.50,
    );

    expect((float) $closedShift->expected_cash)->toBe(100.00)
        ->and((float) $closedShift->actual_cash)->toBe(135.50)
        ->and((float) $closedShift->difference)->toBe(35.50);
});
