<?php

namespace App\Filament\Resources\DoctorExceptions\Pages;

use App\Filament\Resources\DoctorExceptions\DoctorExceptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDoctorException extends EditRecord
{
    protected static string $resource = DoctorExceptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
