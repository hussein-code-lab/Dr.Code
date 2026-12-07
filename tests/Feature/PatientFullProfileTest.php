<?php

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\MedicalAttachmentType;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Filament\Resources\Patients\RelationManagers\AppointmentsRelationManager;
use App\Filament\Resources\Patients\RelationManagers\InvoicesRelationManager;
use App\Filament\Resources\Patients\RelationManagers\VitalsRelationManager;
use App\Filament\Resources\Shared\RelationManagers\MedicalAttachmentsRelationManager;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Invoice;
use App\Models\MedicalAttachment;
use App\Models\Patient;
use App\Models\PatientVitals;
use App\Models\Prescription;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createRichTestPatient(): array
{
    $patient = Patient::create([
        'name' => 'عماد الدين فاروق',
        'phone' => '01022334455',
        'national_id' => '28504121200451',
        'birth_date' => now()->subYears(41)->toDateString(),
        'gender' => Gender::Male,
        'blood_type' => 'A+',
        'drug_allergies' => ['بنسلين سري للحماية'],
        'chronic_diseases' => ['السكري النوع الثاني المزمن'],
        'clinical_alert_notes' => 'تحذير سريري فائق السرية لا يراه إلا الطبيب',
        'is_pregnant_or_lactating' => false,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Completed,
        'source' => AppointmentSource::Reception,
        'fee' => 350.00,
        'is_paid' => false,
    ]);

    $consultation = Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'ارتفاع ضغط متكرر ودوخة صباحية',
        'diagnosis' => 'ارتفاع ضغط دم شرياني غير منضبط',
        'internal_notes' => 'ملاحظة داخلية خاصة بالطبيب فقط',
    ]);

    $prescription = Prescription::create([
        'consultation_id' => $consultation->id,
        'patient_id' => $patient->id,
        'general_advice' => 'تقليل الملح وقياس الضغط يومياً',
    ]);

    $prescription->items()->create([
        'medicine_name' => 'Concor 5mg Tab',
        'dosage' => 'قرص واحد',
        'frequency' => 'صباحاً',
        'duration' => '30 يوماً',
        'instructions' => 'بعد الإفطار',
    ]);

    PatientVitals::create([
        'patient_id' => $patient->id,
        'consultation_id' => $consultation->id,
        'blood_pressure_systolic' => 148,
        'blood_pressure_diastolic' => 94,
        'heart_rate' => 82,
        'temperature' => 36.8,
        'weight_kg' => 84.5,
        'blood_sugar' => 176,
        'oxygen_saturation' => 98,
        'recorded_at' => now(),
    ]);

    MedicalAttachment::create([
        'patient_id' => $patient->id,
        'consultation_id' => $consultation->id,
        'type' => MedicalAttachmentType::LabTest,
        'title' => 'تحليل سكر تراكمي HbA1c',
        'lab_or_center_name' => 'معمل المختبر',
        'test_date' => today(),
        'result_summary' => 'HbA1c 8.4% مرتفع عن المعدل الطبيعي',
        'is_abnormal' => true,
        'file_path' => 'medical-attachments/sample.pdf',
        'file_name' => 'hba1c.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
    ]);

    $invoice = Invoice::create([
        'patient_id' => $patient->id,
        'appointment_id' => $appointment->id,
        'amount' => 350.00,
        'subtotal' => 350.00,
        'discount_amount' => 0.00,
        'total_amount' => 350.00,
        'paid_amount' => 200.00,
        'remaining_amount' => 150.00,
        'status' => InvoiceStatus::PartiallyPaid,
    ]);

    return [$patient, $appointment, $consultation, $prescription, $invoice];
}

it('allows doctor and super_admin to view the full 360 patient profile and print the medical report PDF with activity logging', function (): void {
    [$patient, $appointment, $consultation, $prescription] = createRichTestPatient();

    $doctor = Admin::factory()->create(['name' => 'د. أحمد المنصوري']);
    $doctor->assignRole('doctor');

    $superAdmin = Admin::factory()->create(['name' => 'مدير العيادة']);
    $superAdmin->assignRole('super_admin');

    // 1. Doctor views full 360° profile with alerts, timeline, Rx link, and PDF button
    $this->actingAs($doctor, 'admin')
        ->get("/admin/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertSee('عماد الدين فاروق')
        ->assertSee('41 سنة')
        ->assertSee('28504121200451')
        ->assertSee('بنسلين سري للحماية')
        ->assertSee('السكري النوع الثاني المزمن')
        ->assertSee('تحذير سريري فائق السرية لا يراه إلا الطبيب')
        ->assertSee('ارتفاع ضغط دم شرياني غير منضبط')
        ->assertSee('Concor 5mg Tab')
        ->assertSee(route('prescriptions.print', ['prescription' => $prescription]), false)
        ->assertSee('طباعة التقرير الطبي الشامل PDF');

    expect(VitalsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue()
        ->and(MedicalAttachmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue()
        ->and(AppointmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue();

    // Doctor prints full PDF report -> 200 OK, application/pdf, logged in activity_log
    $doctorPdf = $this->actingAs($doctor, 'admin')
        ->get(route('patients.print-report', ['patient' => $patient]));

    $doctorPdf->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($doctorPdf->getContent())->toStartWith('%PDF-');

    $printLog = Activity::query()
        ->where('subject_type', Patient::class)
        ->where('subject_id', $patient->id)
        ->where('event', 'printed_medical_report')
        ->where('causer_id', $doctor->id)
        ->first();

    expect($printLog)->not->toBeNull()
        ->and($printLog->description)->toBe('طباعة التقرير الطبي الشامل للمريض');

    // 2. Super Admin also has full access to 360° profile and PDF report
    $this->flushSession();
    $this->actingAs($superAdmin, 'admin')
        ->get("/admin/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertSee('بنسلين سري للحماية')
        ->assertSee('Concor 5mg Tab')
        ->assertSee('طباعة التقرير الطبي الشامل PDF');

    expect(InvoicesRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue();

    $superAdminPdf = $this->actingAs($superAdmin, 'admin')
        ->get(route('patients.print-report', ['patient' => $patient]));

    $superAdminPdf->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('hides medical records and alerts from receptionist and accountant in ViewPatient and returns 403 on PDF medical report', function (): void {
    [$patient] = createRichTestPatient();

    $receptionist = Admin::factory()->create(['name' => 'موظف استقبال']);
    $receptionist->assignRole('receptionist');

    $accountant = Admin::factory()->create(['name' => 'محاسب العيادة']);
    $accountant->assignRole('accountant');

    // 1. Receptionist: sees basic info + financial summary + appointments & invoices tabs, NO medical data
    $this->actingAs($receptionist, 'admin')
        ->get("/admin/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertSee('عماد الدين فاروق')
        ->assertSee('01022334455')
        ->assertSee('الملخص المالي السريع')
        ->assertDontSee('بنسلين سري للحماية')
        ->assertDontSee('السكري النوع الثاني المزمن')
        ->assertDontSee('تحذير سريري فائق السرية لا يراه إلا الطبيب')
        ->assertDontSee('ارتفاع ضغط دم شرياني غير منضبط')
        ->assertDontSee('Concor 5mg Tab')
        ->assertDontSee('طباعة التقرير الطبي الشامل PDF');

    expect(AppointmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue()
        ->and(InvoicesRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue()
        ->and(VitalsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse()
        ->and(MedicalAttachmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse();

    $this->actingAs($receptionist, 'admin')
        ->get(route('patients.print-report', ['patient' => $patient]))
        ->assertForbidden();

    // 2. Accountant: sees basic info + financial summary + appointments & invoices tabs, NO medical data
    $this->flushSession();
    $this->actingAs($accountant, 'admin')
        ->get("/admin/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertSee('عماد الدين فاروق')
        ->assertSee('الملخص المالي السريع')
        ->assertDontSee('بنسلين سري للحماية')
        ->assertDontSee('السكري النوع الثاني المزمن')
        ->assertDontSee('تحذير سريري فائق السرية لا يراه إلا الطبيب')
        ->assertDontSee('ارتفاع ضغط دم شرياني غير منضبط')
        ->assertDontSee('Concor 5mg Tab')
        ->assertDontSee('طباعة التقرير الطبي الشامل PDF');

    expect(AppointmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue()
        ->and(InvoicesRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeTrue()
        ->and(VitalsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse()
        ->and(MedicalAttachmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse();

    $this->actingAs($accountant, 'admin')
        ->get(route('patients.print-report', ['patient' => $patient]))
        ->assertForbidden();
});
