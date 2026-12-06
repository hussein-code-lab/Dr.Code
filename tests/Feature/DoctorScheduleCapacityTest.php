<?php

use App\Actions\BookAppointmentAction;
use App\Actions\UpdateAppointmentAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\DayOfWeek;
use App\Enums\DoctorExceptionType;
use App\Enums\Gender;
use App\Models\Admin;
use App\Models\DoctorException;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    foreach (DayOfWeek::cases() as $day) {
        DoctorSchedule::create([
            'doctor_id' => null,
            'day_of_week' => $day->value,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'max_bookings' => $day === DayOfWeek::Friday ? 0 : 2,
            'slot_duration_minutes' => 15,
            'is_working_day' => $day !== DayOfWeek::Friday,
        ]);
    }
});

it('rejects bookings on weekly non-working days and on doctor holiday exceptions', function (): void {
    $nextFriday = Carbon::parse('next friday')->toDateString();
    $nextMonday = Carbon::parse('next monday')->toDateString();

    DoctorException::create([
        'doctor_id' => null,
        'exception_date' => $nextMonday,
        'type' => DoctorExceptionType::Holiday,
        'reason' => 'مؤتمر طبي سنوي',
    ]);

    // Online booking on weekly off-day (Friday) must fail
    $this->post(route('appointments.book'), [
        'name' => 'رامي عادل',
        'phone' => '01010101010',
        'gender' => Gender::Male->value,
        'appointment_date' => $nextFriday,
        'type' => AppointmentType::Examination->value,
    ])->assertSessionHasErrors('appointment_date');

    // Online booking on holiday exception (Monday) must fail
    $this->post(route('appointments.book'), [
        'name' => 'هبة الله',
        'phone' => '01020202020',
        'gender' => Gender::Female->value,
        'appointment_date' => $nextMonday,
        'type' => AppointmentType::Examination->value,
    ])->assertSessionHasErrors('appointment_date');
});

it('enforces max_bookings capacity and allows emergency override only for authorized users', function (): void {
    $targetDate = Carbon::parse('next tuesday')->toDateString();

    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $doctor = Admin::factory()->create(['name' => 'دكتور طوارئ']);
    $doctor->assignRole('doctor');

    $patients = collect([1, 2, 3, 4])->map(fn (int $i): Patient => Patient::create([
        'name' => "مريض رقم {$i}",
        'phone' => "0100000000{$i}",
        'gender' => Gender::Male,
    ]));

    $bookAction = app(BookAppointmentAction::class);

    // Fill capacity (2 / 2)
    $first = $bookAction->execute($patients[0]->id, $targetDate, AppointmentType::Examination, 300, AppointmentSource::Reception, actor: $receptionist);
    $bookAction->execute($patients[1]->id, $targetDate, AppointmentType::Examination, 300, AppointmentSource::Reception, actor: $receptionist);

    // 3rd normal booking must be rejected
    expect(fn () => $bookAction->execute(
        patientId: $patients[2]->id,
        date: $targetDate,
        type: AppointmentType::Examination,
        fee: 300,
        source: AppointmentSource::Reception,
        isEmergency: false,
        actor: $receptionist,
    ))->toThrow(ValidationException::class);

    // Emergency booking by receptionist WITHOUT override_booking_capacity must also be rejected
    expect(fn () => $bookAction->execute(
        patientId: $patients[2]->id,
        date: $targetDate,
        type: AppointmentType::Examination,
        fee: 300,
        source: AppointmentSource::Reception,
        isEmergency: true,
        actor: $receptionist,
    ))->toThrow(ValidationException::class);

    // Emergency booking by doctor WITH override_booking_capacity must succeed
    $emergencyAppointment = $bookAction->execute(
        patientId: $patients[2]->id,
        date: $targetDate,
        type: AppointmentType::Examination,
        fee: 300,
        source: AppointmentSource::Reception,
        isEmergency: true,
        actor: $doctor,
    );

    expect($emergencyAppointment->is_emergency)->toBeTrue()
        ->and($emergencyAppointment->queue_number)->toBe(3);

    // Cancelling an appointment frees capacity once active count drops below max_bookings
    $first->update(['status' => AppointmentStatus::Cancelled]);
    $emergencyAppointment->update(['status' => AppointmentStatus::Cancelled]);

    $recovered = $bookAction->execute(
        patientId: $patients[3]->id,
        date: $targetDate,
        type: AppointmentType::Examination,
        fee: 300,
        source: AppointmentSource::Online,
    );

    expect($recovered->status)->toBe(AppointmentStatus::Booked);
});

it('applies custom_hours exception capacity override for a specific date', function (): void {
    $targetDate = Carbon::parse('next wednesday')->toDateString();

    DoctorException::create([
        'doctor_id' => null,
        'exception_date' => $targetDate,
        'type' => DoctorExceptionType::CustomHours,
        'start_time' => '18:00:00',
        'end_time' => '20:00:00',
        'max_bookings' => 1,
        'reason' => 'عيادة مسائية مختصرة',
    ]);

    $p1 = Patient::create(['name' => 'مريض 1', 'phone' => '01200000001', 'gender' => Gender::Male]);
    $p2 = Patient::create(['name' => 'مريض 2', 'phone' => '01200000002', 'gender' => Gender::Female]);

    $bookAction = app(BookAppointmentAction::class);

    $bookAction->execute($p1->id, $targetDate, AppointmentType::Examination, 300);

    expect(fn () => $bookAction->execute($p2->id, $targetDate, AppointmentType::Examination, 300))
        ->toThrow(ValidationException::class);
});

it('reassigns queue number automatically without duplicate key error when rescheduling an appointment to another date', function (): void {
    $dateA = Carbon::parse('next sunday')->toDateString();
    $dateB = Carbon::parse('next monday')->toDateString();

    $p1 = Patient::create(['name' => 'مريض أ', 'phone' => '01210000001', 'gender' => Gender::Male]);
    $p2 = Patient::create(['name' => 'مريض ب', 'phone' => '01210000002', 'gender' => Gender::Female]);

    $bookAction = app(BookAppointmentAction::class);
    $updateAction = app(UpdateAppointmentAction::class);

    // Queue #1 on dateA and Queue #1 on dateB
    $appointmentA = $bookAction->execute($p1->id, $dateA, AppointmentType::Examination, 300);
    $appointmentB = $bookAction->execute($p2->id, $dateB, AppointmentType::Examination, 300);

    expect($appointmentA->queue_number)->toBe(1)
        ->and($appointmentB->queue_number)->toBe(1);

    // Reschedule appointmentA from dateA to dateB -> must become Queue #2 on dateB without SQL duplicate error
    $rescheduled = $updateAction->execute($appointmentA, [
        'appointment_date' => $dateB,
        'notes' => 'تم ترحيل الموعد لليوم التالي',
    ]);

    expect($rescheduled->appointment_date->toDateString())->toBe($dateB)
        ->and($rescheduled->queue_number)->toBe(2)
        ->and($rescheduled->notes)->toBe('تم ترحيل الموعد لليوم التالي');

    // Editing notes on the same date keeps queue_number unchanged
    $sameDayUpdate = $updateAction->execute($rescheduled, [
        'appointment_date' => $dateB,
        'notes' => 'تحديث ملاحظة فقط',
    ]);

    expect($sameDayUpdate->queue_number)->toBe(2)
        ->and($sameDayUpdate->notes)->toBe('تحديث ملاحظة فقط');
});
