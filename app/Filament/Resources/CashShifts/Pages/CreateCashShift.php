<?php

namespace App\Filament\Resources\CashShifts\Pages;

use App\Actions\Finance\OpenCashShiftAction;
use App\Filament\Resources\CashShifts\CashShiftResource;
use App\Models\Admin;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCashShift extends CreateRecord
{
    protected static string $resource = CashShiftResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var Admin $admin */
        $admin = auth('admin')->user();

        return app(OpenCashShiftAction::class)->execute(
            user: $admin,
            openingBalance: (float) ($data['opening_balance'] ?? 0),
        );
    }
}
