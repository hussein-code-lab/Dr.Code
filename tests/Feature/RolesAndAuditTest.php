<?php

use App\Actions\Billing\CreateOrUpdateInvoiceAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\CashShift;
use App\Models\Consultation;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Prescription;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('prevents receptionist from accessing EMR consultations, prescriptions, and activity logs', function (): void {
    $receptionist = Admin::factory()->create(['name' => 'موظف استقبال']);
    $receptionist->assignRole('receptionist');

    $patient = Patient::create([
        'name' => 'محمود سعيد',
        'phone' => '01011223344',
        'gender' => Gender::Male,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::InConsultation,
        'source' => AppointmentSource::Reception,
        'fee' => 300,
    ]);

    $consultation = Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'ألم في الصدر',
        'diagnosis' => 'التهاب شعبي حاد',
        'internal_notes' => 'ملاحظة طبية سرية للغاية',
    ]);

    $prescription = Prescription::create([
        'consultation_id' => $consultation->id,
        'patient_id' => $patient->id,
        'general_advice' => 'راحة تامة لمدة أسبوع',
    ]);

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/consultations')
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get("/admin/consultations/{$consultation->id}")
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get(route('prescriptions.print', $prescription))
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/activity-logs')
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/appointments')
        ->assertSuccessful();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/invoices')
        ->assertSuccessful();
});

it('allows doctor access to EMR and prescriptions but forbids deleting invoices or editing cash shifts', function (): void {
    $doctor = Admin::factory()->create(['name' => 'د. كريم']);
    $doctor->assignRole('doctor');

    $patient = Patient::create([
        'name' => 'سلمى حسن',
        'phone' => '01099001122',
        'gender' => Gender::Female,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Completed,
        'source' => AppointmentSource::Reception,
        'fee' => 300,
    ]);

    $consultation = Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'صداع نصفي',
        'diagnosis' => 'شقيقة مزمنة',
    ]);

    $prescription = Prescription::create([
        'consultation_id' => $consultation->id,
        'patient_id' => $patient->id,
        'general_advice' => 'تجنب الإضاءة القوية',
    ]);

    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'items' => [
            ['description' => 'كشف جديد', 'quantity' => 1, 'unit_price' => 300],
        ],
    ]);

    $this->actingAs($doctor, 'admin')
        ->get('/admin/consultations')
        ->assertSuccessful();

    $this->actingAs($doctor, 'admin')
        ->get(route('prescriptions.print', $prescription))
        ->assertSuccessful();

    expect($doctor->can('delete', $invoice))->toBeFalse()
        ->and($doctor->can('update', $invoice))->toBeFalse()
        ->and($doctor->can('create', CashShift::class))->toBeFalse();
});

it('restricts accountant to financial modules and blocks EMR access', function (): void {
    $accountant = Admin::factory()->create(['name' => 'أ. طارق المحاسب']);
    $accountant->assignRole('accountant');

    $this->actingAs($accountant, 'admin')
        ->get('/admin/invoices')
        ->assertSuccessful();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/cash-shifts')
        ->assertSuccessful();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/expenses')
        ->assertSuccessful();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/consultations')
        ->assertForbidden();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/activity-logs')
        ->assertForbidden();
});

it('logs invoice creation, dirty updates, and deletion in activity_log with causer and exposes read-only log to super_admin', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'المدير العام']);
    $superAdmin->assignRole('super_admin');

    $patient = Patient::create([
        'name' => 'عمر خالد',
        'phone' => '01222334455',
        'gender' => Gender::Male,
    ]);

    $this->actingAs($superAdmin, 'admin');

    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'items' => [
            ['description' => 'كشف جديد', 'quantity' => 1, 'unit_price' => 300],
        ],
    ]);

    $invoice = app(CreateOrUpdateInvoiceAction::class)->execute([
        'patient_id' => $patient->id,
        'discount_amount' => 50,
        'discount_reason' => 'خصم خاص',
        'items' => [
            ['description' => 'كشف جديد', 'quantity' => 1, 'unit_price' => 300],
        ],
    ], $invoice);

    $invoiceId = $invoice->id;
    $invoice->delete();

    $invoiceActivities = Activity::query()
        ->where('subject_type', Invoice::class)
        ->where('subject_id', $invoiceId)
        ->orderBy('id')
        ->get();

    expect($invoiceActivities->pluck('event')->all())->toContain('created', 'updated', 'deleted');

    $updatedLog = $invoiceActivities->firstWhere('event', 'updated');
    expect($updatedLog)->not->toBeNull()
        ->and($updatedLog->causer_id)->toBe($superAdmin->id)
        ->and($updatedLog->causer_type)->toBe(Admin::class)
        ->and((float) data_get($updatedLog->attribute_changes, 'old.discount_amount'))->toBe(0.0)
        ->and((float) data_get($updatedLog->attribute_changes, 'attributes.discount_amount'))->toBe(50.0);

    $deletedLog = $invoiceActivities->firstWhere('event', 'deleted');
    expect($deletedLog)->not->toBeNull()
        ->and($deletedLog->causer_id)->toBe($superAdmin->id);

    $this->actingAs($superAdmin, 'admin')
        ->get('/admin/activity-logs')
        ->assertSuccessful();

    expect(ActivityLogResource::canCreate())->toBeFalse()
        ->and(ActivityLogResource::canEdit($updatedLog))->toBeFalse()
        ->and(ActivityLogResource::canDelete($updatedLog))->toBeFalse();
});

it('renders dashboard widgets and all phase 1 Filament pages cleanly for super_admin', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'مدير النظام']);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin, 'admin')->get('/admin')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/services')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/invoices/create')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/cash-shifts')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/expenses')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/doctor-schedules')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/doctor-exceptions')->assertSuccessful();
    $this->actingAs($superAdmin, 'admin')->get('/admin/activity-logs')->assertSuccessful();
});
