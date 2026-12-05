<?php

use App\Actions\CompleteConsultationAction;
use App\Actions\Queue\GetLiveWaitingRoomStateAction;
use App\Actions\Scheduling\ScheduleFollowUpAppointmentAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\DayOfWeek;
use App\Enums\DoctorExceptionType;
use App\Enums\Gender;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\DoctorException;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\PatientVitals;
use App\Services\Settings\ClinicSettingsService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    app(ClinicSettingsService::class)->clearCache();
});

it('completes consultation, clears patient from waiting room current slot, and auto-syncs vitals to patient_vitals', function (): void {
    $doctor = Admin::factory()->create(['name' => 'د. أحمد']);
    $doctor->assignRole('doctor');
    $this->actingAs($doctor, 'admin');

    $patient = Patient::create([
        'name' => 'سمير عبد الله',
        'phone' => '01022334455',
        'gender' => Gender::Male,
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 5,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::InConsultation,
        'source' => AppointmentSource::Reception,
        'fee' => 300,
    ]);

    $consultation = Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'صداع وإرهاق',
        'diagnosis' => 'ارتفاع ضغط الدم',
    ]);

    // Before completion, patient is shown as current_patient on the waiting room TV
    $beforeState = app(GetLiveWaitingRoomStateAction::class)->execute();
    expect($beforeState['current_patient'])->not->toBeNull()
        ->and($beforeState['current_patient']['queue_number'])->toBe(5);

    // Complete consultation with vitals
    app(CompleteConsultationAction::class)->execute($consultation, [
        'vitals' => [
            'blood_pressure' => '135/85',
            'pulse' => 82,
            'temperature' => 37.3,
            'weight' => 78.5,
            'blood_sugar' => 132,
            'oxygen_saturation' => 98,
        ],
        'chief_complaint' => 'صداع وإرهاق مستمر',
        'diagnosis' => 'ارتفاع أولي في ضغط الدم',
        'general_advice' => 'تقليل الأملاح والراحة',
        'prescription_items' => [
            [
                'medicine_name' => 'Concor 5mg',
                'dosage' => 'قرص واحد',
                'frequency' => 'مرة صباحاً',
                'duration' => '30 يوماً',
                'instructions' => 'بعد الإفطار',
            ],
        ],
    ]);

    expect($appointment->fresh()->status)->toBe(AppointmentStatus::Completed);

    // Patient must immediately disappear from current_patient on Waiting Room TV
    $afterState = app(GetLiveWaitingRoomStateAction::class)->execute();
    expect($afterState['current_patient'])->toBeNull();

    // Vitals must be synced automatically into patient_vitals table for charts
    $syncedVital = PatientVitals::where('patient_id', $patient->id)
        ->where('consultation_id', $consultation->id)
        ->first();

    expect($syncedVital)->not->toBeNull()
        ->and($syncedVital->blood_pressure_systolic)->toBe(135)
        ->and($syncedVital->blood_pressure_diastolic)->toBe(85)
        ->and($syncedVital->heart_rate)->toBe(82)
        ->and((float) $syncedVital->temperature)->toBe(37.3)
        ->and((float) $syncedVital->weight_kg)->toBe(78.5)
        ->and($syncedVital->blood_sugar)->toBe(132)
        ->and($syncedVital->oxygen_saturation)->toBe(98)
        ->and($syncedVital->recorded_by)->toBe($doctor->id);
});

it('schedules a follow-up appointment from consultation while enforcing doctor schedule capacity', function (): void {
    $doctor = Admin::factory()->create(['name' => 'د. أحمد']);
    $doctor->assignRole('doctor');
    $this->actingAs($doctor, 'admin');

    foreach (DayOfWeek::cases() as $day) {
        DoctorSchedule::create([
            'doctor_id' => null,
            'day_of_week' => $day->value,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'max_bookings' => 1,
            'slot_duration_minutes' => 15,
            'is_working_day' => true,
        ]);
    }

    $workingDate = Carbon::parse('next tuesday')->toDateString();
    $holidayDate = Carbon::parse('next wednesday')->toDateString();

    DoctorException::create([
        'doctor_id' => null,
        'exception_date' => $holidayDate,
        'type' => DoctorExceptionType::Holiday,
        'reason' => 'إجازة رسمية',
    ]);

    $patient = Patient::create([
        'name' => 'منى عادل',
        'phone' => '01099112233',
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
        'chief_complaint' => 'متابعة',
        'diagnosis' => 'تحسن ملحوظ',
    ]);

    $action = app(ScheduleFollowUpAppointmentAction::class);

    // Follow-up on holiday must be rejected
    expect(fn () => $action->execute($consultation, $holidayDate))
        ->toThrow(ValidationException::class);

    // Follow-up on valid working day succeeds
    $followUp = $action->execute($consultation, $workingDate, AppointmentType::FollowUp, notes: 'مراجعة التحاليل');

    expect($followUp->type)->toBe(AppointmentType::FollowUp)
        ->and($followUp->appointment_date->toDateString())->toBe($workingDate)
        ->and((float) $followUp->fee)->toBe(AppointmentType::FollowUp->defaultFee())
        ->and($followUp->notes)->toBe('مراجعة التحاليل');

    // Booking a second appointment on the same date (max_bookings=1) without override fails
    expect(fn () => $action->execute($consultation, $workingDate, isEmergency: false))
        ->toThrow(ValidationException::class);
});
