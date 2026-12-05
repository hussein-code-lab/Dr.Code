<?php

use App\Actions\Medical\UploadMedicalAttachmentAction;
use App\Enums\Gender;
use App\Enums\MedicalAttachmentType;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Filament\Resources\Shared\RelationManagers\MedicalAttachmentsRelationManager;
use App\Models\Admin;
use App\Models\MedicalAttachment;
use App\Models\Patient;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

it('uploads medical attachments privately to local disk, enforces role privacy, and logs activity', function (): void {
    $superAdmin = Admin::factory()->create(['name' => 'مدير العيادة']);
    $superAdmin->assignRole('super_admin');

    $doctor = Admin::factory()->create(['name' => 'د. طارق']);
    $doctor->assignRole('doctor');

    $receptionist = Admin::factory()->create(['name' => 'استقبال']);
    $receptionist->assignRole('receptionist');

    $accountant = Admin::factory()->create(['name' => 'محاسب']);
    $accountant->assignRole('accountant');

    $patient = Patient::create([
        'name' => 'ندى إبراهيم',
        'phone' => '01299887766',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($doctor, 'admin');

    $pdfFile = UploadedFile::fake()->create('cbc-report.pdf', 512, 'application/pdf');

    $attachment = app(UploadMedicalAttachmentAction::class)->execute($patient, $pdfFile, [
        'type' => MedicalAttachmentType::LabTest,
        'title' => 'صورة دم كاملة CBC',
        'test_date' => today()->toDateString(),
        'lab_or_center_name' => 'معمل المختبر',
        'result_summary' => 'الهيموجلوبين 9.8 — أنيميا متوسطة',
        'is_abnormal' => true,
    ]);

    expect($attachment->file_path)->toStartWith("medical-attachments/{$patient->id}/")
        ->and($attachment->file_name)->toBe('cbc-report.pdf')
        ->and($attachment->mime_type)->toBe('application/pdf')
        ->and($attachment->is_abnormal)->toBeTrue()
        ->and($attachment->uploaded_by)->toBe($doctor->id);

    Storage::disk('local')->assertExists($attachment->file_path);

    // Activity log entry must be recorded with doctor as causer
    $activity = Activity::query()
        ->where('subject_type', MedicalAttachment::class)
        ->where('subject_id', $attachment->id)
        ->where('event', 'created')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->log_name)->toBe('medical_attachment')
        ->and($activity->causer_id)->toBe($doctor->id);

    // Doctor & super_admin can view and download the private medical file
    $this->actingAs($doctor, 'admin')
        ->get(route('medical-attachments.view', $attachment))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($doctor, 'admin')
        ->get(route('medical-attachments.download', $attachment))
        ->assertSuccessful();

    $this->actingAs($superAdmin, 'admin')
        ->get(route('medical-attachments.view', $attachment))
        ->assertSuccessful();

    // Receptionist & accountant are strictly forbidden (403) from viewing or downloading
    $this->actingAs($receptionist, 'admin')
        ->get(route('medical-attachments.view', $attachment))
        ->assertForbidden();

    $this->actingAs($receptionist, 'admin')
        ->get(route('medical-attachments.download', $attachment))
        ->assertForbidden();

    expect(MedicalAttachmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse();

    $this->actingAs($accountant, 'admin')
        ->get(route('medical-attachments.view', $attachment))
        ->assertForbidden();

    $this->actingAs($accountant, 'admin')
        ->get(route('medical-attachments.download', $attachment))
        ->assertForbidden();

    expect(MedicalAttachmentsRelationManager::canViewForRecord($patient, ViewPatient::class))->toBeFalse();
});

it('rejects disallowed file types and oversized medical attachments', function (): void {
    $doctor = Admin::factory()->create(['name' => 'د. أمنية']);
    $doctor->assignRole('doctor');
    $this->actingAs($doctor, 'admin');

    $patient = Patient::create([
        'name' => 'سامي فتحي',
        'phone' => '01511223344',
        'gender' => Gender::Male,
    ]);

    $badMimeFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');

    expect(fn () => app(UploadMedicalAttachmentAction::class)->execute($patient, $badMimeFile, [
        'type' => MedicalAttachmentType::Other,
        'title' => 'ملف غير مدعوم',
    ]))->toThrow(ValidationException::class);

    $oversizedFile = UploadedFile::fake()->create('huge-scan.pdf', 11000, 'application/pdf');

    expect(fn () => app(UploadMedicalAttachmentAction::class)->execute($patient, $oversizedFile, [
        'type' => MedicalAttachmentType::Radiology,
        'title' => 'ملف كبير جداً',
    ]))->toThrow(ValidationException::class);
});
