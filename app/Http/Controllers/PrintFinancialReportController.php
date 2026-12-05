<?php

namespace App\Http\Controllers;

use App\Actions\Finance\GenerateFinancialReportAction;
use App\Models\Admin;
use App\Services\Settings\ClinicSettingsService;
use Illuminate\Http\Request;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class PrintFinancialReportController extends Controller
{
    public function __invoke(
        Request $request,
        GenerateFinancialReportAction $reportAction,
        ClinicSettingsService $settingsService,
    ): Response {
        $user = auth('admin')->user();

        abort_unless(
            $user instanceof Admin && ($user->hasRole('super_admin') || $user->can('view_financial_stats')),
            403
        );

        $startDate = (string) $request->query('start_date', today()->startOfMonth()->toDateString());
        $endDate = (string) $request->query('end_date', today()->toDateString());

        $report = $reportAction->execute($startDate, $endDate);
        $settings = $settingsService->get();

        $html = view('reports.financial-print', [
            'report' => $report,
            'settings' => $settings,
            'generatedBy' => $user->name,
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'autoArabic' => true,
        ]);

        $mpdf->WriteHTML($html);

        $fileName = "financial-report-{$report['start_date']}-to-{$report['end_date']}.pdf";
        $pdfContent = $mpdf->Output('', Destination::STRING_RETURN);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
        ]);
    }
}
