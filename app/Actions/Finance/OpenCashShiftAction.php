<?php

namespace App\Actions\Finance;

use App\Enums\CashShiftStatus;
use App\Models\Admin;
use App\Models\CashShift;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OpenCashShiftAction
{
    public function execute(Admin $user, float $openingBalance = 0.00): CashShift
    {
        $normalizedOpeningBalance = round($openingBalance, 2);

        if ($normalizedOpeningBalance < 0.0) {
            throw ValidationException::withMessages([
                'opening_balance' => 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.',
            ]);
        }

        return DB::transaction(function () use ($user, $normalizedOpeningBalance): CashShift {
            $hasOpenShift = CashShift::where('user_id', $user->id)
                ->where('status', CashShiftStatus::Open)
                ->lockForUpdate()
                ->exists();

            if ($hasOpenShift) {
                throw ValidationException::withMessages([
                    'opening_balance' => 'لديك وردية خزينة مفتوحة بالفعل. يرجى إغلاقها قبل فتح وردية جديدة.',
                ]);
            }

            return CashShift::create([
                'user_id' => $user->id,
                'opened_at' => now(),
                'opening_balance' => $normalizedOpeningBalance,
                'expected_cash' => $normalizedOpeningBalance,
                'status' => CashShiftStatus::Open,
            ]);
        });
    }
}
