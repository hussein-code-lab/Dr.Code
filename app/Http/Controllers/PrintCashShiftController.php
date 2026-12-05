<?php

namespace App\Http\Controllers;

use App\Enums\ExpensePaymentMethod;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\CashShift;
use Illuminate\Support\Facades\Gate;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class PrintCashShiftController extends Controller
{
    public function __invoke(CashShift $cashShift): Response
    {
        Gate::forUser(auth('admin')->user())->authorize('print', $cashShift);

        $cashShift->load([
            'user',
            'verifier',
            'payments.invoice.patient',
            'expenses',
        ]);

        $paymentsByMethod = collect(PaymentMethod::cases())->mapWithKeys(function (PaymentMethod $method) use ($cashShift): array {
            $gross = (float) $cashShift->payments
                ->where('type', PaymentType::Payment)
                ->where('payment_method', $method)
                ->sum('amount');

            $refunds = (float) $cashShift->payments
                ->where('type', PaymentType::Refund)
                ->where('payment_method', $method)
                ->sum('amount');

            return [
                $method->value => [
                    'label' => $method->getLabel(),
                    'total' => round($gross - $refunds, 2),
                    'count' => $cashShift->payments
                        ->where('payment_method', $method)
                        ->count(),
                ],
            ];
        });

        $cashExpensesTotal = (float) $cashShift->expenses
            ->where('payment_method', ExpensePaymentMethod::Cash)
            ->sum('amount');

        $transferExpensesTotal = (float) $cashShift->expenses
            ->where('payment_method', ExpensePaymentMethod::Transfer)
            ->sum('amount');

        $html = view('cash-shifts.print', [
            'shift' => $cashShift,
            'paymentsByMethod' => $paymentsByMethod,
            'totalPayments' => round(
                (float) $cashShift->payments->where('type', PaymentType::Payment)->sum('amount')
                - (float) $cashShift->payments->where('type', PaymentType::Refund)->sum('amount'),
                2
            ),
            'cashExpensesTotal' => $cashExpensesTotal,
            'transferExpensesTotal' => $transferExpensesTotal,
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

        $fileName = "cash-shift-{$cashShift->id}.pdf";
        $pdfContent = $mpdf->Output('', Destination::STRING_RETURN);

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
        ]);
    }
}
