<?php

use App\Actions\Billing\CreateOrUpdateInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\BookAppointmentAction;
use App\Actions\CompleteConsultationAction;
use App\Actions\Finance\CloseCashShiftAction;
use App\Actions\Finance\GenerateFinancialReportAction;
use App\Actions\Finance\RecordExpenseAction;
use App\Actions\Medical\ApplyPrescriptionTemplateAction;
use App\Actions\Queue\CallNextPatientAction;
use App\Actions\Scheduling\ScheduleFollowUpAppointmentAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\CashShiftStatus;
use App\Enums\ExpenseCategory;
use App\Enums\ExpensePaymentMethod;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\CashShift;
use App\Models\Consultation;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\MedicalAttachment;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientVitals;
use App\Models\PrescriptionTemplate;
use App\Models\Service;
use App\Models\WhatsappLog;
use App\Services\Settings\ClinicSettingsService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('seeds rich idempotent Arabic demo clinic data with accurate financial totals and zero queue collisions', function (): void {
    $this->seed(DatabaseSeeder::class);

    $settings = app(ClinicSettingsService::class)->get();
    expect($settings->clinic_name)->toBe('عيادة د. أحمد المنصوري')
        ->and((float) $settings->consultation_fee)->toBe(350.00);

    expect(Service::count())->toBeGreaterThanOrEqual(8)
        ->and(Medicine::count())->toBeGreaterThanOrEqual(25)
        ->and(PrescriptionTemplate::count())->toBeGreaterThanOrEqual(6)
        ->and(Patient::count())->toBe(120)
        ->and(Patient::whereNotNull('drug_allergies')->count())->toBe(25)
        ->and(Patient::whereNotNull('chronic_diseases')->count())->toBe(40)
        ->and(PatientVitals::count())->toBe(320)
        ->and(MedicalAttachment::count())->toBe(45)
        ->and(MedicalAttachment::where('is_abnormal', true)->count())->toBe(15)
        ->and(Invoice::where('status', InvoiceStatus::Paid)->count())->toBe(225)
        ->and(Invoice::where('status', InvoiceStatus::PartiallyPaid)->count())->toBe(15)
        ->and(Invoice::where('status', InvoiceStatus::Refunded)->count())->toBe(5)
        ->and(Expense::count())->toBe(65)
        ->and(WhatsappLog::count())->toBe(80)
        ->and(CashShift::where('status', CashShiftStatus::Closed)->count())->toBe(30)
        ->and(CashShift::where('status', CashShiftStatus::Open)->count())->toBe(1);

    // Today (Africa/Cairo) has 18 appointments in exact demo distribution
    $todayAppointments = Appointment::whereDate('appointment_date', today())->get();
    expect($todayAppointments)->toHaveCount(18)
        ->and($todayAppointments->where('status', AppointmentStatus::Completed)->count())->toBe(6)
        ->and($todayAppointments->where('status', AppointmentStatus::InConsultation)->count())->toBe(1)
        ->and($todayAppointments->where('status', AppointmentStatus::Waiting)->count())->toBe(9)
        ->and($todayAppointments->where('status', AppointmentStatus::Waiting)->where('is_emergency', true)->count())->toBe(2)
        ->and($todayAppointments->where('status', AppointmentStatus::NoShow)->count())->toBe(1)
        ->and($todayAppointments->where('status', AppointmentStatus::Cancelled)->count())->toBe(1);

    // Every closed shift expected_cash matches its payments & expenses accurately
    CashShift::where('status', CashShiftStatus::Closed)->get()->each(function (CashShift $shift): void {
        expect((float) $shift->expected_cash)->toBe($shift->calculateExpectedCash());
    });

    // Private medical attachment PDF files physically exist on local disk
    $firstAttachment = MedicalAttachment::firstOrFail();
    expect(Storage::disk('local')->exists($firstAttachment->file_path))->toBeTrue();

    // Running DatabaseSeeder a second time must be 100% idempotent (no duplicates!)
    $appointmentCountBefore = Appointment::count();
    $invoiceCountBefore = Invoice::count();
    $expenseCountBefore = Expense::count();
    $whatsappCountBefore = WhatsappLog::count();

    $this->seed(DatabaseSeeder::class);

    expect(Patient::count())->toBe(120)
        ->and(Appointment::count())->toBe($appointmentCountBefore)
        ->and(Invoice::count())->toBe($invoiceCountBefore)
        ->and(Expense::count())->toBe($expenseCountBefore)
        ->and(WhatsappLog::count())->toBe($whatsappCountBefore);
});

it('satisfies RTL accessibility semantics across patient booking, tracking, and waiting room TV display', function (): void {
    $this->seed(DatabaseSeeder::class);
    config()->set('services.waiting_room.token', 'demo-a11y-token');

    // 1. Landing & Booking Portal accessibility check
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('تخطّي إلى المحتوى الرئيسي')
        ->assertSee('aria-label="التنقل الرئيسي"', false)
        ->assertSee('<fieldset>', false)
        ->assertSee('autocomplete="name"', false)
        ->assertSee('autocomplete="tel"', false)
        ->assertSee('احجز هذه الخدمة')
        ->assertSee('سونار بطن وحوض')
        ->assertSee('sticky-book-btn', false)
        ->assertSee('د. أحمد المنصوري');

    // 2. Booking Tracker accessibility check
    $this->get(route('appointments.track'))
        ->assertSuccessful()
        ->assertSee('role="search"', false)
        ->assertSee('for="track-query"', false);

    // 3. End-to-end patient booking -> confirmation -> track -> cancel
    $targetDate = Carbon::parse('next tuesday')->toDateString();

    $bookResponse = $this->post(route('appointments.book'), [
        'name' => 'رامي شريف عبد الله',
        'phone' => '01088776655',
        'gender' => Gender::Male->value,
        'appointment_date' => $targetDate,
        'type' => AppointmentType::Examination->value,
        'notes' => 'فحص شامل للباطنة',
    ]);

    $bookResponse->assertRedirect();

    $confirmationUrl = $bookResponse->headers->get('Location');
    $this->get($confirmationUrl)
        ->assertSuccessful()
        ->assertSee('role="status"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('رامي شريف عبد الله');

    $appointment = Appointment::whereHas('patient', fn ($q) => $q->where('phone', '01088776655'))->firstOrFail();

    $this->get(route('appointments.track', ['query' => '01088776655']))
        ->assertSuccessful()
        ->assertSee('رامي شريف عبد الله');

    $cancelUrl = URL::temporarySignedRoute('appointments.cancel', now()->addDay(), ['appointment' => $appointment]);
    $this->post($cancelUrl)->assertRedirect();

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);

    // 4. Waiting Room TV display accessibility check
    $this->get(route('waiting-room.display', ['token' => 'demo-a11y-token']))
        ->assertSuccessful()
        ->assertSee('aria-live="polite"', false)
        ->assertSee('aria-atomic="true"', false)
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('role="region"', false);
});

it('completes end-to-end receptionist, doctor, accountant, and director journeys with zero 500 errors across all Filament pages', function (): void {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = Admin::where('email', 'admin@admin.com')->firstOrFail();
    $doctor = Admin::where('email', 'doctor@admin.com')->firstOrFail();
    $receptionist = Admin::where('email', 'reception@admin.com')->firstOrFail();
    $accountant = Admin::where('email', 'accountant@admin.com')->firstOrFail();

    // --- 1. Receptionist E2E Journey ---
    $this->actingAs($receptionist, 'admin');

    $newPatient = Patient::create([
        'name' => 'طارق عزت منصور',
        'phone' => '01099775533',
        'gender' => Gender::Male,
    ]);

    $nextWorkingDay = Carbon::parse('next wednesday')->toDateString();
    $booked = app(BookAppointmentAction::class)->execute(
        patientId: $newPatient->id,
        date: $nextWorkingDay,
        type: AppointmentType::Examination,
        fee: 350.00,
        actor: $receptionist,
    );

    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $newPatient->id,
        'appointment_id' => $booked->id,
        'items' => [
            ['description' => 'كشف باطنة عام', 'quantity' => 1, 'unit_price' => 350.00],
            ['description' => 'رسم قلب ECG', 'quantity' => 1, 'unit_price' => 180.00],
        ],
    ]);

    app(RecordPaymentAction::class)->execute($invoice, 530.00, PaymentMethod::Cash, $receptionist->id);

    app(RecordExpenseAction::class)->execute([
        'category' => ExpenseCategory::Hospitality,
        'title' => 'مشروبات للاستقبال',
        'amount' => 45.00,
        'payment_method' => ExpensePaymentMethod::Cash,
    ]);

    // Call next patient today -> must prioritize the seeded emergency waiting patient!
    $calledNext = app(CallNextPatientAction::class)->execute(triggeredBy: $receptionist->id);
    expect($calledNext)->not->toBeNull()
        ->and($calledNext->is_emergency)->toBeTrue();

    // Close receptionist's open shift accurately
    $openShift = $receptionist->activeCashShift();
    expect($openShift)->not->toBeNull();
    $expected = $openShift->calculateExpectedCash();
    $closed = app(CloseCashShiftAction::class)->execute($openShift, $expected, 'إغلاق نهاية اليوم');
    expect((float) $closed->difference)->toBe(0.00);

    // --- 2. Doctor E2E Journey ---
    $this->actingAs($doctor, 'admin');

    $activeConsultation = Consultation::whereHas('appointment', fn ($q) => $q->whereDate('appointment_date', today())->where('status', AppointmentStatus::InConsultation))
        ->whereHas('patient', fn ($q) => $q->whereNotNull('drug_allergies'))
        ->firstOrFail();

    // Doctor sees red critical clinical alert banner inside consultation edit page
    $this->get("/admin/consultations/{$activeConsultation->id}/edit")
        ->assertSuccessful()
        ->assertSee('تنبيهات طبية حرجة')
        ->assertSee('بنسلين');

    $template = PrescriptionTemplate::firstOrFail();
    $applied = app(ApplyPrescriptionTemplateAction::class)->execute($template);
    expect($applied['items'])->not->toBeEmpty();

    $followUpDate = Carbon::parse('next thursday')->toDateString();
    $followUp = app(ScheduleFollowUpAppointmentAction::class)->execute($activeConsultation, $followUpDate);
    expect($followUp->type)->toBe(AppointmentType::FollowUp);

    app(CompleteConsultationAction::class)->execute($activeConsultation, [
        'vitals' => [
            'blood_pressure' => '130/82',
            'pulse' => 78,
            'temperature' => 37.0,
            'weight' => 83.5,
            'blood_sugar' => 142,
            'oxygen_saturation' => 98,
        ],
        'diagnosis' => $applied['diagnosis'],
        'general_advice' => $applied['general_advice'],
        'prescription_items' => $applied['items'],
    ]);

    expect($activeConsultation->appointment->fresh()->status)->toBe(AppointmentStatus::Completed)
        ->and(PatientVitals::where('consultation_id', $activeConsultation->id)->exists())->toBeTrue();

    // --- 3. Accountant E2E Journey ---
    $this->flushSession();
    $this->actingAs($accountant, 'admin');

    $report = app(GenerateFinancialReportAction::class)->execute(today()->subDays(30), today());
    expect($report['gross_collections'])->toBeGreaterThan(0)
        ->and($report['total_expenses'])->toBeGreaterThan(0);

    $closed->update(['verified_by' => $accountant->id]);
    expect($closed->fresh()->verified_by)->toBe($accountant->id);

    $this->get('/admin/financial-report-page')
        ->assertSuccessful()
        ->assertSee('drcode-fr-kpi-grid', false)
        ->assertSee('drcode-fr-tables-grid', false)
        ->assertSee('طباعة التقرير PDF');
    $this->get('/admin/consultations')->assertForbidden();
    $this->get('/admin/activity-logs')->assertForbidden();

    // --- 4. Super Admin Full Panel Smoke Test (13 Resources + 3 Pages) ---
    $this->flushSession();
    $this->actingAs($superAdmin, 'admin');

    $allSuperAdminUrls = [
        '/admin',
        '/admin/manage-clinic-settings',
        '/admin/financial-report-page',
        '/admin/patients',
        '/admin/appointments',
        '/admin/consultations',
        '/admin/medicines',
        '/admin/prescription-templates',
        '/admin/doctor-schedules',
        '/admin/doctor-exceptions',
        '/admin/services',
        '/admin/invoices',
        '/admin/cash-shifts',
        '/admin/expenses',
        '/admin/admins',
        '/admin/activity-logs',
        '/admin/whatsapp-logs',
    ];

    foreach ($allSuperAdminUrls as $url) {
        $this->get($url)->assertSuccessful();
    }
});
