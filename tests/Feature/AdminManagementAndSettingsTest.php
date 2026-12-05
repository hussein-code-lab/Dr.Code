<?php

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\DayOfWeek;
use App\Enums\Gender;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Prescription;
use App\Services\Settings\ClinicSettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    app(ClinicSettingsService::class)->clearCache();
});

it('allows only super_admin to access AdminResource and ManageClinicSettings and enforces delete safety', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'المدير الأول']);
    $superAdmin->assignRole('super_admin');

    $doctor = Admin::factory()->create(['name' => 'دكتور']);
    $doctor->assignRole('doctor');

    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    // Only super_admin can access staff management and clinic settings
    $this->actingAs($superAdmin, 'admin')
        ->get('/admin/admins')
        ->assertSuccessful();

    $this->actingAs($superAdmin, 'admin')
        ->get('/admin/manage-clinic-settings')
        ->assertSuccessful();

    $this->actingAs($doctor, 'admin')
        ->get('/admin/admins')
        ->assertForbidden();

    $this->actingAs($doctor, 'admin')
        ->get('/admin/manage-clinic-settings')
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/admins')
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/manage-clinic-settings')
        ->assertForbidden();

    // Self-deletion and deleting the last super_admin must be denied
    expect($superAdmin->can('delete', $superAdmin))->toBeFalse()
        ->and($superAdmin->can('delete', $receptionist))->toBeTrue();

    // Add a second super_admin: first still cannot delete self, but can delete second
    $secondAdmin = Admin::factory()->create(['name' => 'المدير الثاني']);
    $secondAdmin->assignRole('super_admin');

    expect($superAdmin->can('delete', $superAdmin))->toBeFalse()
        ->and($superAdmin->can('delete', $secondAdmin))->toBeTrue();

    // Activity log tracks name/email changes on Admin WITHOUT logging password
    $this->actingAs($superAdmin, 'admin');
    $receptionist->update([
        'name' => 'موظف استقبال محدث',
        'password' => 'new-secret-password-999',
    ]);

    $adminLog = Activity::query()
        ->where('subject_type', Admin::class)
        ->where('subject_id', $receptionist->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($adminLog)->not->toBeNull()
        ->and(data_get($adminLog->attribute_changes, 'attributes.name'))->toBe('موظف استقبال محدث')
        ->and(data_get($adminLog->attribute_changes, 'attributes.password'))->toBeNull();
});

it('persists ClinicSettings and reflects them dynamically in booking portal, fees, and prescription template', function (): void {
    DoctorSchedule::create([
        'doctor_id' => null,
        'day_of_week' => DayOfWeek::Saturday->value,
        'start_time' => '17:00:00',
        'end_time' => '21:00:00',
        'max_bookings' => 20,
        'slot_duration_minutes' => 15,
        'is_working_day' => true,
    ]);

    $settingsService = app(ClinicSettingsService::class);

    $settings = $settingsService->update([
        'clinic_name' => 'عيادة الشفاء التخصصية',
        'doctor_name' => 'أ.د. محمد الشافعي',
        'doctor_specialty' => 'أستاذ أمراض القلب والأوعية الدموية',
        'doctor_qualifications' => 'زمالة الكلية الملكية البريطانية',
        'phone' => '01099887755',
        'address' => 'المعادي — شارع 9، برج الأطباء',
        'consultation_fee' => 450.00,
        'follow_up_fee' => 200.00,
        'urgent_consultation_fee' => 300.00,
        'working_hours_label' => null,
    ]);

    expect(AppointmentType::Examination->defaultFee())->toBe(450.00)
        ->and(AppointmentType::FollowUp->defaultFee())->toBe(200.00)
        ->and(AppointmentType::Consultation->defaultFee())->toBe(300.00);

    // Public booking page renders dynamic clinic name, doctor name, specialty, working hours, and updated fees
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('عيادة الشفاء التخصصية')
        ->assertSee('أ.د. محمد الشافعي')
        ->assertSee('أستاذ أمراض القلب والأوعية الدموية')
        ->assertSee('450 ج.م')
        ->assertSee('السبت | 05:00 م – 09:00 م');

    // Prescription print template uses dynamic ClinicSettings instead of placeholder dots
    $patient = Patient::create([
        'name' => 'أحمد حسن',
        'phone' => '01011223344',
        'gender' => Gender::Male,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Completed,
        'source' => AppointmentSource::Reception,
        'fee' => 450,
    ]);

    $consultation = Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'ألم بالصدر',
        'diagnosis' => 'ارتفاع ضغط',
    ]);

    $prescription = Prescription::create([
        'consultation_id' => $consultation->id,
        'patient_id' => $patient->id,
        'general_advice' => 'الالتزام بالجرعة',
    ]);

    $renderedHtml = view('prescriptions.print', [
        'prescription' => $prescription->load(['patient', 'consultation.appointment', 'items']),
        'settings' => $settings,
    ])->render();

    expect($renderedHtml)
        ->toContain('أ.د. محمد الشافعي')
        ->toContain('أستاذ أمراض القلب والأوعية الدموية')
        ->toContain('زمالة الكلية الملكية البريطانية')
        ->toContain('المعادي — شارع 9، برج الأطباء')
        ->toContain('01099887755')
        ->not->toContain('........................');
});
