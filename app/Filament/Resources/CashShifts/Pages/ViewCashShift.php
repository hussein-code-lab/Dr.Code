<?php

namespace App\Filament\Resources\CashShifts\Pages;

use App\Filament\Resources\CashShifts\CashShiftResource;
use App\Models\CashShift;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewCashShift extends ViewRecord
{
    protected static string $resource = CashShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('طباعة تقرير إغلاق الوردية PDF')
                ->icon('heroicon-o-printer')
                ->url(fn (CashShift $record): string => route('cash-shifts.print', $record))
                ->openUrlInNewTab(),
        ];
    }
}
