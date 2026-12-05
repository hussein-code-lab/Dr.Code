<?php

use App\Actions\Medical\ApplyPrescriptionTemplateAction;
use App\Actions\Medical\SavePrescriptionAsTemplateAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionTemplate;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('creates, applies, and saves prescription templates via dedicated medical actions', function (): void {
    $doctor = Admin::factory()->create(['name' => 'د. يوسف']);
    $doctor->assignRole('doctor');
    $this->actingAs($doctor, 'admin');

    $template = PrescriptionTemplate::create([
        'name' => 'بروتوكول نزلة برد حادة',
        'diagnosis' => 'التهاب فيروسي بالجهاز التنفسي العلوي',
        'clinical_notes' => 'متابعة الحرارة بعد 48 ساعة',
        'default_instructions' => 'سوائل دافئة وراحة تامة',
        'created_by' => $doctor->id,
        'is_active' => true,
    ]);

    $template->items()->createMany([
        [
            'medicine_name' => 'Panadol Extra',
            'dosage' => 'قرصان',
            'frequency' => 'كل 8 ساعات',
            'duration' => '5 أيام',
            'notes' => 'بعد الأكل',
            'sort_order' => 1,
        ],
        [
            'medicine_name' => 'Congestal',
            'dosage' => 'قرص واحد',
            'frequency' => 'كل 12 ساعة',
            'duration' => '5 أيام',
            'notes' => 'قد يسبب النعاس',
            'sort_order' => 2,
        ],
    ]);

    $applied = app(ApplyPrescriptionTemplateAction::class)->execute($template->id);

    expect($applied['template_name'])->toBe('بروتوكول نزلة برد حادة')
        ->and($applied['diagnosis'])->toBe('التهاب فيروسي بالجهاز التنفسي العلوي')
        ->and($applied['clinical_notes'])->toBe('متابعة الحرارة بعد 48 ساعة')
        ->and($applied['general_advice'])->toBe('سوائل دافئة وراحة تامة')
        ->and($applied['items'])->toHaveCount(2)
        ->and($applied['items'][0]['medicine_name'])->toBe('Panadol Extra')
        ->and($applied['items'][1]['medicine_name'])->toBe('Congestal');

    // Now save an existing consultation prescription as a new reusable template
    $patient = Patient::create([
        'name' => 'وليد نبيل',
        'phone' => '01144556677',
        'gender' => Gender::Male,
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
        'chief_complaint' => 'حموضة شديدة وحرقان بالمعدة',
        'diagnosis' => 'ارتجاع مريئي حاد',
        'internal_notes' => 'تقييم بعد أسبوعين',
    ]);

    $prescription = Prescription::create([
        'consultation_id' => $consultation->id,
        'patient_id' => $patient->id,
        'general_advice' => 'الامتناع عن الطعام قبل النوم بساعتين',
    ]);

    $prescription->items()->createMany([
        [
            'medicine_name' => 'Controloc 40mg',
            'dosage' => 'قرص واحد',
            'frequency' => 'مرة صباحاً',
            'duration' => '14 يوماً',
            'instructions' => 'قبل الإفطار بنصف ساعة',
        ],
        [
            'medicine_name' => 'Gaviscon Advance',
            'dosage' => '10 مل',
            'frequency' => '3 مرات يومياً',
            'duration' => '10 أيام',
            'instructions' => 'بعد الوجبات',
        ],
    ]);

    $savedTemplate = app(SavePrescriptionAsTemplateAction::class)->execute(
        source: $consultation,
        name: 'روشتة قرحة وارتجاع مريء',
        createdBy: $doctor->id,
    );

    expect($savedTemplate->name)->toBe('روشتة قرحة وارتجاع مريء')
        ->and($savedTemplate->diagnosis)->toBe('ارتجاع مريئي حاد')
        ->and($savedTemplate->default_instructions)->toBe('الامتناع عن الطعام قبل النوم بساعتين')
        ->and($savedTemplate->items)->toHaveCount(2)
        ->and($savedTemplate->items->first()->medicine_name)->toBe('Controloc 40mg');

    expect(
        Activity::query()
            ->where('subject_type', PrescriptionTemplate::class)
            ->where('subject_id', $savedTemplate->id)
            ->where('event', 'created')
            ->exists()
    )->toBeTrue();
});

it('allows doctor and super_admin to manage prescription templates while blocking receptionist and accountant', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'مدير']);
    $superAdmin->assignRole('super_admin');

    $doctor = Admin::factory()->create(['name' => 'طبيب']);
    $doctor->assignRole('doctor');

    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $accountant = Admin::factory()->create(['name' => 'محاسب']);
    $accountant->assignRole('accountant');

    $this->actingAs($superAdmin, 'admin')
        ->get('/admin/prescription-templates')
        ->assertSuccessful();

    $this->actingAs($doctor, 'admin')
        ->get('/admin/prescription-templates')
        ->assertSuccessful();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/prescription-templates')
        ->assertForbidden();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/prescription-templates')
        ->assertForbidden();
});
