<?php

use App\Actions\Queue\CallNextPatientAction;
use App\Actions\Queue\GetLiveWaitingRoomStateAction;
use App\Actions\Queue\MarkPatientNoShowAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Enums\WhatsappMessageType;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\WhatsappLog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    config()->set('services.waiting_room.token', 'secret-clinic-tv-token');
});

it('prioritizes emergency appointments in CallNextPatientAction and notifies upcoming queue patients', function (): void {
    config()->set('services.whatsapp.enabled', true);
    config()->set('services.whatsapp.phone_number_id', '999888777');
    config()->set('services.whatsapp.access_token', 'test-token');

    Http::fake([
        'https://graph.facebook.com/*' => Http::response([
            'messages' => [['id' => 'wamid.QUEUE_ALERT']],
        ], 200),
    ]);

    $patients = collect([
        ['name' => 'أحمد محمد علي', 'phone' => '01010000001'],
        ['name' => 'سارة حسن كامل', 'phone' => '01010000002'],
        ['name' => 'محمود طارق سعيد', 'phone' => '01010000003'],
        ['name' => 'هند إبراهيم', 'phone' => '01010000004'],
    ])->map(fn (array $data): Patient => Patient::create([
        'name' => $data['name'],
        'phone' => $data['phone'],
        'gender' => Gender::Male,
    ]));

    // Normal patients #1, #2, #4 and Emergency patient #3
    $normal1 = Appointment::create([
        'patient_id' => $patients[0]->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $normal2 = Appointment::create([
        'patient_id' => $patients[1]->id,
        'appointment_date' => today(),
        'queue_number' => 2,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $emergency3 = Appointment::create([
        'patient_id' => $patients[2]->id,
        'appointment_date' => today(),
        'queue_number' => 3,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => true,
        'fee' => 300,
    ]);

    $normal4 = Appointment::create([
        'patient_id' => $patients[3]->id,
        'appointment_date' => today(),
        'queue_number' => 4,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    // Emergency #3 must be called first despite having a higher queue_number
    $called = app(CallNextPatientAction::class)->execute();

    expect($called)->not->toBeNull()
        ->and($called->id)->toBe($emergency3->id)
        ->and($called->status)->toBe(AppointmentStatus::InConsultation)
        ->and($called->consultation)->not->toBeNull();

    // Remaining waiting queue order: normal1 (1st), normal2 (2nd), normal4 (3rd)
    // 2nd & 3rd waiting patients (normal2 & normal4) must receive queue_turn_alert
    $alertedIds = WhatsappLog::where('message_type', WhatsappMessageType::QueueTurnAlert)
        ->pluck('appointment_id')
        ->all();

    expect($alertedIds)->toContain($normal2->id, $normal4->id)
        ->and($alertedIds)->not->toContain($normal1->id);

    // Marking normal1 as no_show must not alter other queue numbers
    app(MarkPatientNoShowAction::class)->execute($normal1);

    expect($normal1->fresh()->status)->toBe(AppointmentStatus::NoShow)
        ->and($normal2->fresh()->queue_number)->toBe(2)
        ->and($normal4->fresh()->queue_number)->toBe(4);
});

it('protects waiting room display and state endpoint with WAITING_ROOM_TOKEN and strips all sensitive medical and financial data', function (): void {
    $patient = Patient::create([
        'name' => 'أحمد محمود الشريف',
        'phone' => '01099887766',
        'gender' => Gender::Male,
        'drug_allergies' => ['بنسلين حساس جداً'],
        'clinical_alert_notes' => 'ملاحظة طبية سرية للغاية',
    ]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'appointment_date' => today(),
        'queue_number' => 7,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::InConsultation,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 450,
        'is_paid' => false,
        'notes' => 'شكوى طبية سرية',
    ]);

    Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'ألم صدري سري',
        'diagnosis' => 'تشخيص سري لا يجوز عرضه على التلفزيون',
    ]);

    // Unauthorized without token or with wrong token
    $this->get(route('waiting-room.display'))->assertForbidden();
    $this->get(route('waiting-room.state'))->assertForbidden();
    $this->get(route('waiting-room.state', ['token' => 'wrong-token']))->assertForbidden();

    // Authorized with valid WAITING_ROOM_TOKEN
    $this->get(route('waiting-room.display', ['token' => 'secret-clinic-tv-token']))
        ->assertSuccessful()
        ->assertSee('#7')
        ->assertSee('أحمد ا.')
        ->assertDontSee('01099887766')
        ->assertDontSee('تشخيص سري لا يجوز عرضه على التلفزيون')
        ->assertDontSee('بنسلين حساس جداً');

    $jsonResponse = $this->getJson(route('waiting-room.state', ['token' => 'secret-clinic-tv-token']))
        ->assertSuccessful()
        ->assertJsonPath('current_patient.queue_number', 7)
        ->assertJsonPath('current_patient.display_name', 'أحمد ا.')
        ->assertJsonPath('current_patient.announcement_text', 'تفضل بالدخول إلى غرفة الكشف، الدور رقم 7، أحمد محمود');

    $rawJson = $jsonResponse->getContent();

    expect($rawJson)
        ->not->toContain('01099887766')
        ->not->toContain('تشخيص سري')
        ->not->toContain('بنسلين')
        ->not->toContain('450')
        ->not->toContain('شكوى طبية سرية');

    // Authorized logged-in receptionist can also access without query token
    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $this->actingAs($receptionist, 'admin')
        ->get(route('waiting-room.display'))
        ->assertSuccessful();
});

it('matches AppointmentsTable queue ordering identically with GetLiveWaitingRoomStateAction and supports quick emergency toggle', function (): void {
    $receptionist = Admin::factory()->create(['name' => 'موظف استقبال']);
    $receptionist->assignRole('receptionist');

    $patients = collect(range(1, 8))->map(fn (int $i): Patient => Patient::create([
        'name' => "مريض اختبار {$i}",
        'phone' => '0105500000'.$i,
        'gender' => Gender::Male,
    ]));

    // Seed mixed dates & statuses intentionally out of order
    $yesterdayCompleted = Appointment::create([
        'patient_id' => $patients[0]->id,
        'appointment_date' => today()->subDay(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Completed,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $tomorrowBooked = Appointment::create([
        'patient_id' => $patients[1]->id,
        'appointment_date' => today()->addDay(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Booked,
        'source' => AppointmentSource::Online,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $todayCompleted1 = Appointment::create([
        'patient_id' => $patients[2]->id,
        'appointment_date' => today(),
        'queue_number' => 1,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Completed,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $todayInConsultation2 = Appointment::create([
        'patient_id' => $patients[3]->id,
        'appointment_date' => today(),
        'queue_number' => 2,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::InConsultation,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $todayWaitingNormal3 = Appointment::create([
        'patient_id' => $patients[4]->id,
        'appointment_date' => today(),
        'queue_number' => 3,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $todayWaitingNormal4 = Appointment::create([
        'patient_id' => $patients[5]->id,
        'appointment_date' => today(),
        'queue_number' => 4,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    $todayWaitingEmergency5 = Appointment::create([
        'patient_id' => $patients[6]->id,
        'appointment_date' => today(),
        'queue_number' => 5,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Waiting,
        'source' => AppointmentSource::Reception,
        'is_emergency' => true,
        'fee' => 300,
    ]);

    $todayBooked6 = Appointment::create([
        'patient_id' => $patients[7]->id,
        'appointment_date' => today(),
        'queue_number' => 6,
        'type' => AppointmentType::Examination,
        'status' => AppointmentStatus::Booked,
        'source' => AppointmentSource::Online,
        'is_emergency' => false,
        'fee' => 300,
    ]);

    // 1. Live Waiting Room TV state order: current = #2, next = [#5 (emergency), #3, #4]
    $tvState = app(GetLiveWaitingRoomStateAction::class)->execute();
    expect($tvState['current_patient']['queue_number'])->toBe(2)
        ->and(collect($tvState['next_patients'])->pluck('queue_number')->all())->toBe([5, 3, 4]);

    // 2. Filament ListAppointments default ("all") order must place today's TV queue first, then booked/completed, then future, then past
    $this->actingAs($receptionist, 'admin');

    Livewire::test(ListAppointments::class)
        ->assertCanSeeTableRecords([
            $todayInConsultation2,
            $todayWaitingEmergency5,
            $todayWaitingNormal3,
            $todayWaitingNormal4,
            $todayBooked6,
            $todayCompleted1,
            $tomorrowBooked,
            $yesterdayCompleted,
        ], inOrder: true);

    // 3. "طابور اليوم النشط" (active_today) tab must match the exact TV screen order (current + waiting)
    Livewire::test(ListAppointments::class)
        ->set('activeTab', 'active_today')
        ->assertCanSeeTableRecords([
            $todayInConsultation2,
            $todayWaitingEmergency5,
            $todayWaitingNormal3,
            $todayWaitingNormal4,
        ], inOrder: true)
        ->assertCanNotSeeTableRecords([
            $todayBooked6,
            $todayCompleted1,
            $tomorrowBooked,
            $yesterdayCompleted,
        ]);

    // 4. Quick toggleEmergency action promotes #4 to emergency -> updates both table and TV state immediately
    Livewire::test(ListAppointments::class)
        ->set('activeTab', 'active_today')
        ->callAction(TestAction::make('toggleEmergency')->table($todayWaitingNormal4))
        ->assertCanSeeTableRecords([
            $todayInConsultation2,
            $todayWaitingNormal4,
            $todayWaitingEmergency5,
            $todayWaitingNormal3,
        ], inOrder: true);

    expect($todayWaitingNormal4->fresh()->is_emergency)->toBeTrue();

    $updatedTvState = app(GetLiveWaitingRoomStateAction::class)->execute();
    expect(collect($updatedTvState['next_patients'])->pluck('queue_number')->all())->toBe([4, 5, 3]);

    // 5. Toggling emergency off restores #4 back to normal queue position (#5, #3, #4)
    Livewire::test(ListAppointments::class)
        ->set('activeTab', 'active_today')
        ->callAction(TestAction::make('toggleEmergency')->table($todayWaitingNormal4));

    expect($todayWaitingNormal4->fresh()->is_emergency)->toBeFalse();

    $restoredTvState = app(GetLiveWaitingRoomStateAction::class)->execute();
    expect(collect($restoredTvState['next_patients'])->pluck('queue_number')->all())->toBe([5, 3, 4]);
});
