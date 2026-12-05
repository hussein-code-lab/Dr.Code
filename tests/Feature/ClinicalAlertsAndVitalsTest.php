<?php

use App\Actions\Medical\RecordPatientVitalsAction;
use App\Actions\Medical\UpdatePatientClinicalAlertsAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Filament\Resources\Patients\RelationManagers\VitalsRelationManager;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\PatientVitals;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('saves and updates patient clinical alerts and vitals with activity logging', function (): void {
    $doctor = Admin::factory()->create(['name' => 'د. سارة']);
    $doctor->assignRole('doctor');
    $this->actingAs($doctor, 'admin');

    $patient = Patient::create([
        'name' => 'مريم علي',
        'phone' => '01033445566',
        'gender' => Gender::Female,
    ]);

    $updatedPatient = app(UpdatePatientClinicalAlertsAction::class)->execute($patient, [
        'drug_allergies' => ['بنسلين', 'سلفا'],
        'chronic_diseases' => ['السكري', 'ارتفاع ضغط الدم'],
        'clinical_alert_notes' => 'حساسية شديدة من البنسلين — تجنب جميع مشتقاته',
        'is_pregnant_or_lactating' => true,
        'blood_type' => 'O+',
    ]);

    expect($updatedPatient->drug_allergies)->toBe(['بنسلين', 'سلفا'])
        ->and($updatedPatient->chronic_diseases)->toBe(['السكري', 'ارتفاع ضغط الدم'])
        ->and($updatedPatient->clinical_alert_notes)->toBe('حساسية شديدة من البنسلين — تجنب جميع مشتقاته')
        ->and($updatedPatient->is_pregnant_or_lactating)->toBeTrue()
        ->and($updatedPatient->blood_type)->toBe('O+')
        ->and($updatedPatient->hasClinicalAlerts())->toBeTrue();

    $patientActivity = Activity::query()
        ->where('subject_type', Patient::class)
        ->where('subject_id', $patient->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($patientActivity)->not->toBeNull()
        ->and($patientActivity->causer_id)->toBe($doctor->id)
        ->and(data_get($patientActivity->attribute_changes, 'attributes.blood_type'))->toBe('O+');

    $vitals = app(RecordPatientVitalsAction::class)->execute($updatedPatient, [
        'blood_pressure_systolic' => 135,
        'blood_pressure_diastolic' => 85,
        'heart_rate' => 78,
        'temperature' => 37.2,
        'weight_kg' => 68.5,
        'blood_sugar' => 145,
        'oxygen_saturation' => 98,
    ]);

    expect($vitals->formattedBloodPressure())->toBe('135/85')
        ->and((float) $vitals->temperature)->toBe(37.2)
        ->and((float) $vitals->weight_kg)->toBe(68.5)
        ->and($vitals->blood_sugar)->toBe(145)
        ->and($vitals->oxygen_saturation)->toBe(98)
        ->and($vitals->recorded_by)->toBe($doctor->id);

    $vitalsActivity = Activity::query()
        ->where('subject_type', PatientVitals::class)
        ->where('subject_id', $vitals->id)
        ->where('event', 'created')
        ->first();

    expect($vitalsActivity)->not->toBeNull()
        ->and($vitalsActivity->causer_id)->toBe($doctor->id);

    // Doctor can view clinical alert banner on Patient view and Consultation edit pages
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
        'chief_complaint' => 'دوخة وصداع',
        'diagnosis' => 'ارتفاع ضغط حمل',
    ]);

    $this->actingAs($doctor, 'admin')
        ->get("/admin/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertSee('حساسية شديدة من البنسلين')
        ->assertSee('بنسلين')
        ->assertSee('تنبيه هام: المريضة في فترة حمل أو رضاعة');

    $this->actingAs($doctor, 'admin')
        ->get("/admin/consultations/{$consultation->id}/edit")
        ->assertSuccessful()
        ->assertSee('حساسية شديدة من البنسلين');
});

it('prevents receptionist and accountant from viewing or modifying clinical alerts and vitals', function (): void {
    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $accountant = Admin::factory()->create(['name' => 'محاسب']);
    $accountant->assignRole('accountant');

    $patient = Patient::create([
        'name' => 'خالد منصور',
        'phone' => '01077665544',
        'gender' => Gender::Male,
        'drug_allergies' => ['سلفا سرية'],
        'chronic_diseases' => ['ربو مزمن سري'],
        'clinical_alert_notes' => 'تحذير سريري خاص جداً لا يراه الاستقبال',
        'is_pregnant_or_lactating' => false,
        'blood_type' => 'AB-',
    ]);

    $vital = PatientVitals::create([
        'patient_id' => $patient->id,
        'blood_pressure_systolic' => 140,
        'blood_pressure_diastolic' => 90,
        'recorded_at' => now(),
    ]);

    // Receptionist can open patient basic profile, but clinical alerts and vitals must be completely hidden
    $this->actingAs($receptionist, 'admin')
        ->get("/admin/patients/{$patient->id}")
        ->assertSuccessful()
        ->assertSee('خالد منصور')
        ->assertDontSee('تحذير سريري خاص جداً لا يراه الاستقبال')
        ->assertDontSee('سلفا سرية')
        ->assertDontSee('ربو مزمن سري');

    expect($receptionist->can('viewAny', PatientVitals::class))->toBeFalse()
        ->and($receptionist->can('view', $vital))->toBeFalse()
        ->and($receptionist->can('create', PatientVitals::class))->toBeFalse()
        ->and($receptionist->can('update', $vital))->toBeFalse()
        ->and(VitalsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse();

    $this->actingAs($accountant, 'admin');

    expect($accountant->can('viewAny', PatientVitals::class))->toBeFalse()
        ->and($accountant->can('create', PatientVitals::class))->toBeFalse()
        ->and(VitalsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse();
});
