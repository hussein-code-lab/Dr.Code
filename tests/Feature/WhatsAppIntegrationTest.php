<?php

use App\Actions\BookAppointmentAction;
use App\Actions\Communication\RetryWhatsappLogAction;
use App\Actions\Communication\SendPrescriptionWhatsAppAction;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentType;
use App\Enums\Gender;
use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappMessageType;
use App\Filament\Resources\WhatsappLogs\WhatsappLogResource;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\WhatsappLog;
use App\Services\WhatsApp\MetaWhatsAppService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('formats Egyptian phone numbers into E.164 international format without plus sign', function (): void {
    $service = app(MetaWhatsAppService::class);

    expect($service->formatEgyptianPhone('01012345678'))->toBe('201012345678')
        ->and($service->formatEgyptianPhone('011 2233-4455'))->toBe('201122334455')
        ->and($service->formatEgyptianPhone('+20 12 3456 7890'))->toBe('201234567890')
        ->and($service->formatEgyptianPhone('00201555666777'))->toBe('201555666777')
        ->and($service->formatEgyptianPhone('1098765432'))->toBe('201098765432');
});

it('logs skipped status without errors when WhatsApp integration is disabled', function (): void {
    config()->set('services.whatsapp.enabled', false);

    $patient = Patient::create([
        'name' => 'أحمد سامي',
        'phone' => '01012345678',
        'gender' => Gender::Male,
    ]);

    app(BookAppointmentAction::class)->execute(
        patientId: $patient->id,
        date: today()->addDay(),
        type: AppointmentType::Examination,
        fee: 300,
        source: AppointmentSource::Online,
    );

    $log = WhatsappLog::where('patient_id', $patient->id)
        ->where('message_type', WhatsappMessageType::BookingConfirmation)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->status)->toBe(WhatsappLogStatus::Skipped)
        ->and($log->recipient_phone)->toBe('201012345678');
});

it('sends booking confirmation, appointment reminders, and PDF prescriptions via Meta Cloud API', function (): void {
    config()->set('services.whatsapp.enabled', true);
    config()->set('services.whatsapp.api_version', 'v21.0');
    config()->set('services.whatsapp.phone_number_id', '1234567890');
    config()->set('services.whatsapp.access_token', 'test-meta-token');
    config()->set('services.whatsapp.clinic_location_url', 'https://maps.google.com/?q=30.0444,31.2357');

    Http::fake([
        'https://graph.facebook.com/v21.0/1234567890/messages' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [
                ['id' => 'wamid.HBgLMjAxMDEyMzQ1Njc4'],
            ],
        ], 200),
    ]);

    $doctor = Admin::factory()->create(['name' => 'د. كريم']);
    $doctor->assignRole('doctor');
    $this->actingAs($doctor, 'admin');

    $patient = Patient::create([
        'name' => 'ليلى محمود',
        'phone' => '01012345678',
        'gender' => Gender::Female,
    ]);

    // 1. Booking confirmation triggered automatically via BookAppointmentAction
    $appointment = app(BookAppointmentAction::class)->execute(
        patientId: $patient->id,
        date: today()->addDay(),
        type: AppointmentType::Examination,
        fee: 300,
        source: AppointmentSource::Reception,
        actor: $doctor,
    );

    $confirmationLog = WhatsappLog::where('appointment_id', $appointment->id)
        ->where('message_type', WhatsappMessageType::BookingConfirmation)
        ->first();

    expect($confirmationLog)->not->toBeNull()
        ->and($confirmationLog->status)->toBe(WhatsappLogStatus::Sent)
        ->and($confirmationLog->meta_message_id)->toBe('wamid.HBgLMjAxMDEyMzQ1Njc4')
        ->and($confirmationLog->recipient_phone)->toBe('201012345678');

    // 2. Scheduled appointment reminder command for tomorrow
    $this->artisan('appointments:send-reminders')
        ->assertSuccessful();

    $reminderLogsCount = WhatsappLog::where('appointment_id', $appointment->id)
        ->where('message_type', WhatsappMessageType::AppointmentReminder)
        ->where('status', WhatsappLogStatus::Sent)
        ->count();

    expect($reminderLogsCount)->toBe(1);

    // Running reminders again should NOT duplicate sent reminders
    $this->artisan('appointments:send-reminders')
        ->assertSuccessful();

    expect(
        WhatsappLog::where('appointment_id', $appointment->id)
            ->where('message_type', WhatsappMessageType::AppointmentReminder)
            ->count()
    )->toBe(1);

    // 3. Send Prescription PDF over WhatsApp
    $consultation = Consultation::create([
        'appointment_id' => $appointment->id,
        'patient_id' => $patient->id,
        'chief_complaint' => 'ألم في الحلق',
        'diagnosis' => 'التهاب حلق حاد',
    ]);

    $prescription = Prescription::create([
        'consultation_id' => $consultation->id,
        'patient_id' => $patient->id,
        'general_advice' => 'راحة وسوائل دافئة',
    ]);

    $prescription->items()->create([
        'medicine_name' => 'Panadol Extra',
        'dosage' => 'قرصان',
        'frequency' => 'كل 8 ساعات',
        'duration' => '5 أيام',
    ]);

    $prescriptionLog = app(SendPrescriptionWhatsAppAction::class)->execute($prescription, $doctor->id);

    expect($prescriptionLog->status)->toBe(WhatsappLogStatus::Sent)
        ->and($prescriptionLog->message_type)->toBe(WhatsappMessageType::PrescriptionReady)
        ->and($prescriptionLog->prescription_id)->toBe($prescription->id)
        ->and($prescriptionLog->payload['document_url'])->toContain('/prescriptions/');

    // Verify signed PDF download URL serves an actual PDF
    $this->get($prescriptionLog->payload['document_url'])
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('records failed status when Meta API returns error and supports retry', function (): void {
    config()->set('services.whatsapp.enabled', true);
    config()->set('services.whatsapp.api_version', 'v21.0');
    config()->set('services.whatsapp.phone_number_id', '1234567890');
    config()->set('services.whatsapp.access_token', 'invalid-token');

    $errorResponse = [
        'error' => [
            'message' => 'Invalid OAuth access token.',
            'code' => 190,
        ],
    ];

    Http::fake([
        'https://graph.facebook.com/*' => Http::sequence()
            ->push($errorResponse, 401)
            ->push($errorResponse, 401)
            ->push($errorResponse, 401)
            ->push(['messages' => [['id' => 'wamid.RETRY_SUCCESS']]], 200),
    ]);

    $patient = Patient::create([
        'name' => 'عادل رشدي',
        'phone' => '01200001111',
        'gender' => Gender::Male,
    ]);

    $appointment = app(BookAppointmentAction::class)->execute(
        patientId: $patient->id,
        date: today()->addDays(2),
        type: AppointmentType::Consultation,
        fee: 200,
    );

    $failedLog = WhatsappLog::where('appointment_id', $appointment->id)->first();

    expect($failedLog)->not->toBeNull()
        ->and($failedLog->status)->toBe(WhatsappLogStatus::Failed)
        ->and($failedLog->error_message)->toContain('Invalid OAuth access token');

    $retriedLog = app(RetryWhatsappLogAction::class)->execute($failedLog);

    expect($retriedLog->status)->toBe(WhatsappLogStatus::Sent)
        ->and($retriedLog->meta_message_id)->toBe('wamid.RETRY_SUCCESS')
        ->and($retriedLog->error_message)->toBeNull();
});

it('enforces WhatsappLogPolicy so super_admin and receptionist can view while accountant is blocked and logs are read-only', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'مدير']);
    $superAdmin->assignRole('super_admin');

    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $accountant = Admin::factory()->create(['name' => 'محاسب']);
    $accountant->assignRole('accountant');

    $log = WhatsappLog::create([
        'recipient_phone' => '201012345678',
        'template_name' => 'booking_confirmation',
        'message_type' => WhatsappMessageType::BookingConfirmation,
        'status' => WhatsappLogStatus::Sent,
    ]);

    $this->actingAs($superAdmin, 'admin')
        ->get('/admin/whatsapp-logs')
        ->assertSuccessful();

    $this->actingAs($receptionist, 'admin')
        ->get('/admin/whatsapp-logs')
        ->assertSuccessful();

    $this->actingAs($accountant, 'admin')
        ->get('/admin/whatsapp-logs')
        ->assertForbidden();

    expect(WhatsappLogResource::canCreate())->toBeFalse()
        ->and(WhatsappLogResource::canEdit($log))->toBeFalse()
        ->and(WhatsappLogResource::canDelete($log))->toBeFalse();
});
