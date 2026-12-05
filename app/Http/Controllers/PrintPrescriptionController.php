<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Services\Pdf\PrescriptionPdfGenerator;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class PrintPrescriptionController extends Controller
{
    public function __invoke(Prescription $prescription, PrescriptionPdfGenerator $pdfGenerator): Response
    {
        Gate::forUser(auth('admin')->user())->authorize('print', $prescription);

        $pdfContent = $pdfGenerator->generate($prescription);
        $fileName = $pdfGenerator->fileName($prescription);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
        ]);
    }

    public function signedDownload(Prescription $prescription, PrescriptionPdfGenerator $pdfGenerator): Response
    {
        $pdfContent = $pdfGenerator->generate($prescription);
        $fileName = $pdfGenerator->fileName($prescription);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
        ]);
    }
}
