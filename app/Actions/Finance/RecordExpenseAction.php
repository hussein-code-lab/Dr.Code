<?php

namespace App\Actions\Finance;

use App\Enums\CashShiftStatus;
use App\Enums\ExpenseCategory;
use App\Enums\ExpensePaymentMethod;
use App\Models\CashShift;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordExpenseAction
{
    /**
     * @param  array{
     *     category: ExpenseCategory|string,
     *     title: string,
     *     amount: float|int|string,
     *     payment_method?: ExpensePaymentMethod|string,
     *     expense_date?: Carbon|string|null,
     *     cash_shift_id?: int|null,
     *     receipt_path?: string|null,
     *     notes?: string|null,
     *     created_by?: int|null,
     * }  $data
     */
    public function execute(array $data): Expense
    {
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'يجب أن تكون قيمة المصروف أكبر من صفر.',
            ]);
        }

        $category = $data['category'] instanceof ExpenseCategory
            ? $data['category']
            : ExpenseCategory::from($data['category']);

        $paymentMethod = isset($data['payment_method'])
            ? ($data['payment_method'] instanceof ExpensePaymentMethod
                ? $data['payment_method']
                : ExpensePaymentMethod::from($data['payment_method']))
            : ExpensePaymentMethod::Cash;

        $createdBy = $data['created_by'] ?? auth('admin')->id();

        return DB::transaction(function () use ($data, $amount, $category, $paymentMethod, $createdBy): Expense {
            $cashShiftId = $data['cash_shift_id'] ?? null;

            if ($cashShiftId === null && $createdBy !== null && $paymentMethod === ExpensePaymentMethod::Cash) {
                $cashShiftId = CashShift::where('user_id', $createdBy)
                    ->where('status', CashShiftStatus::Open)
                    ->lockForUpdate()
                    ->latest('opened_at')
                    ->value('id');
            }

            return Expense::create([
                'cash_shift_id' => $cashShiftId,
                'category' => $category,
                'title' => trim((string) $data['title']),
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'expense_date' => isset($data['expense_date'])
                    ? Carbon::parse($data['expense_date'])->toDateString()
                    : today()->toDateString(),
                'receipt_path' => $data['receipt_path'] ?? null,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'created_by' => $createdBy,
            ]);
        });
    }
}
