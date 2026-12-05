<?php

namespace App\Actions\Medical;

use App\Enums\MedicalAttachmentType;
use App\Models\MedicalAttachment;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class UploadMedicalAttachmentAction
{
    public const int MAX_FILE_SIZE_BYTES = 10485760; // 10 MB

    /** @var array<int, string> */
    public const array ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * @param  array{
     *     consultation_id?: int|null,
     *     type: MedicalAttachmentType|string,
     *     title: string,
     *     test_date?: Carbon|string|null,
     *     lab_or_center_name?: string|null,
     *     result_summary?: string|null,
     *     is_abnormal?: bool,
     *     uploaded_by?: int|null,
     * }  $data
     */
    public function execute(Patient $patient, UploadedFile|string $file, array $data): MedicalAttachment
    {
        $type = $data['type'] instanceof MedicalAttachmentType
            ? $data['type']
            : MedicalAttachmentType::from($data['type']);

        $disk = Storage::disk('local');
        $directory = "medical-attachments/{$patient->id}";

        if ($file instanceof UploadedFile) {
            $mimeType = (string) ($file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream');
            $fileSize = (int) ($file->getSize() ?? 0);

            $this->validateFileConstraints($mimeType, $fileSize);

            $storedPath = $file->store($directory, 'local');

            if (! is_string($storedPath) || $storedPath === '') {
                throw ValidationException::withMessages([
                    'file_path' => 'تعذر حفظ الملف الطبي على الخادم.',
                ]);
            }

            $fileName = $file->getClientOriginalName();
        } else {
            $storedPath = $file;

            if (! $disk->exists($storedPath)) {
                throw ValidationException::withMessages([
                    'file_path' => 'الملف المرفوع غير موجود على القرص الخاص.',
                ]);
            }

            $mimeType = (string) ($disk->mimeType($storedPath) ?: 'application/octet-stream');
            $fileSize = (int) $disk->size($storedPath);

            $this->validateFileConstraints($mimeType, $fileSize);

            $fileName = basename($storedPath);
        }

        return DB::transaction(function () use ($patient, $data, $type, $storedPath, $fileName, $mimeType, $fileSize): MedicalAttachment {
            return MedicalAttachment::create([
                'patient_id' => $patient->id,
                'consultation_id' => filled($data['consultation_id'] ?? null) ? (int) $data['consultation_id'] : null,
                'type' => $type,
                'title' => trim((string) $data['title']),
                'test_date' => isset($data['test_date'])
                    ? Carbon::parse($data['test_date'])->toDateString()
                    : today()->toDateString(),
                'lab_or_center_name' => filled($data['lab_or_center_name'] ?? null)
                    ? trim((string) $data['lab_or_center_name'])
                    : null,
                'result_summary' => filled($data['result_summary'] ?? null)
                    ? trim((string) $data['result_summary'])
                    : null,
                'is_abnormal' => (bool) ($data['is_abnormal'] ?? false),
                'file_path' => $storedPath,
                'file_name' => $fileName,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'uploaded_by' => $data['uploaded_by'] ?? auth('admin')->id(),
            ]);
        });
    }

    private function validateFileConstraints(string $mimeType, int $fileSize): void
    {
        if (! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw ValidationException::withMessages([
                'file_path' => 'نوع الملف غير مدعوم. يُسمح فقط بملفات PDF وJPG وPNG وWebP.',
            ]);
        }

        if ($fileSize <= 0 || $fileSize > self::MAX_FILE_SIZE_BYTES) {
            throw ValidationException::withMessages([
                'file_path' => 'حجم الملف يجب ألا يتجاوز 10 ميجابايت.',
            ]);
        }
    }
}
