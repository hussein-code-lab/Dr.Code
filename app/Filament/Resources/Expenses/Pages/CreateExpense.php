<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Actions\Finance\RecordExpenseAction;
use App\Filament\Resources\Expenses\ExpenseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(RecordExpenseAction::class)->execute($data);
    }
}
