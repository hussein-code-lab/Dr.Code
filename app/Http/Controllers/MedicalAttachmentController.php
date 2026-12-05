<?php

namespace App\Http\Controllers;

use App\Models\MedicalAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MedicalAttachmentController extends Controller
{
    public function view(MedicalAttachment $attachment): Response
    {
        Gate::forUser(auth('admin')->user())->authorize('view', $attachment);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->file_path), 404, 'الملف الطبي غير موجود.');

        return $disk->response($attachment->file_path, $attachment->file_name, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($attachment->file_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(MedicalAttachment $attachment): Response
    {
        Gate::forUser(auth('admin')->user())->authorize('view', $attachment);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->file_path), 404, 'الملف الطبي غير موجود.');

        return $disk->download($attachment->file_path, $attachment->file_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
