<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Settings\ClinicSettingsService;
use Illuminate\Support\Facades\Gate;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class PrintInvoiceController extends Controller
{
    public function __invoke(Invoice $invoice, ClinicSettingsService $settingsService): Response
    {
        Gate::forUser(auth('admin')->user())->authorize('print', $invoice);

        $invoice->load([
            'patient',
            'appointment',
            'items.service',
            'payments.receiver',
            'creator',
        ]);

        $html = view('invoices.print', [
            'invoice' => $invoice,
            'settings' => $settingsService->get(),
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A5',
            'orientation' => 'P',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'autoArabic' => true,
        ]);

        $mpdf->WriteHTML($html);

        $fileName = "invoice-{$invoice->invoice_number}.pdf";
        $pdfContent = $mpdf->Output('', Destination::STRING_RETURN);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
        ]);
    }
}
