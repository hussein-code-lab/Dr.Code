<?php

namespace App\Filament\Resources\DoctorExceptions\Pages;

use App\Filament\Resources\DoctorExceptions\DoctorExceptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDoctorExceptions extends ListRecords
{
    protected static string $resource = DoctorExceptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('إضافة إجازة / استثناء'),
        ];
    }
}
