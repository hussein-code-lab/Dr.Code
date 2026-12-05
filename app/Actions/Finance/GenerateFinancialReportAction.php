<?php

namespace App\Actions\Finance;

use App\Enums\ExpenseCategory;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;

final class GenerateFinancialReportAction
{
    /**
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     invoices_count: int,
     *     gross_invoiced: float,
     *     total_discounts: float,
     *     net_invoiced: float,
     *     collections_by_method: array<string, array{label: string, total: float, count: int}>,
     *     gross_collections: float,
     *     refunds_by_method: array<string, array{label: string, total: float, count: int}>,
     *     total_refunds: float,
     *     net_collections: float,
     *     expenses_by_category: array<string, array{label: string, total: float, count: int}>,
     *     total_expenses: float,
     *     net_operating_profit: float,
     * }
     */
    public function execute(Carbon|string $startDate, Carbon|string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $invoicesQuery = Invoice::query()
            ->whereBetween('created_at', [$start, $end])
            ->where('status', '!=', InvoiceStatus::Cancelled);

        $invoicesCount = (clone $invoicesQuery)->count();
        $grossInvoiced = round((float) (clone $invoicesQuery)->sum('subtotal'), 2);
        $totalDiscounts = round((float) (clone $invoicesQuery)->sum('discount_amount'), 2);
        $netInvoiced = round((float) (clone $invoicesQuery)->sum('total_amount'), 2);

        $payments = Payment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->get();

        $collectionsByMethod = [];
        $refundsByMethod = [];

        foreach (PaymentMethod::cases() as $method) {
            $methodPayments = $payments->filter(
                fn (Payment $payment): bool => $payment->type === PaymentType::Payment && $payment->payment_method === $method
            );
            $collectionsByMethod[$method->value] = [
                'label' => $method->getLabel(),
                'total' => round((float) $methodPayments->sum('amount'), 2),
                'count' => $methodPayments->count(),
            ];

            $methodRefunds = $payments->filter(
                fn (Payment $payment): bool => $payment->type === PaymentType::Refund && $payment->payment_method === $method
            );
            $refundsByMethod[$method->value] = [
                'label' => $method->getLabel(),
                'total' => round((float) $methodRefunds->sum('amount'), 2),
                'count' => $methodRefunds->count(),
            ];
        }

        $grossCollections = round(
            (float) $payments->where('type', PaymentType::Payment)->sum('amount'),
            2
        );
        $totalRefunds = round(
            (float) $payments->where('type', PaymentType::Refund)->sum('amount'),
            2
        );
        $netCollections = round($grossCollections - $totalRefunds, 2);

        $expenses = Expense::query()
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->get();

        $expensesByCategory = [];

        foreach (ExpenseCategory::cases() as $category) {
            $categoryExpenses = $expenses->where('category', $category);
            $expensesByCategory[$category->value] = [
                'label' => $category->getLabel(),
                'total' => round((float) $categoryExpenses->sum('amount'), 2),
                'count' => $categoryExpenses->count(),
            ];
        }

        $totalExpenses = round((float) $expenses->sum('amount'), 2);
        $netOperatingProfit = round($netCollections - $totalExpenses, 2);

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'invoices_count' => $invoicesCount,
            'gross_invoiced' => $grossInvoiced,
            'total_discounts' => $totalDiscounts,
            'net_invoiced' => $netInvoiced,
            'collections_by_method' => $collectionsByMethod,
            'gross_collections' => $grossCollections,
            'refunds_by_method' => $refundsByMethod,
            'total_refunds' => $totalRefunds,
            'net_collections' => $netCollections,
            'expenses_by_category' => $expensesByCategory,
            'total_expenses' => $totalExpenses,
            'net_operating_profit' => $netOperatingProfit,
        ];
    }
}
