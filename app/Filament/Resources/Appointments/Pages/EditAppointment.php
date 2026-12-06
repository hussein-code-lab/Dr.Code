<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Actions\UpdateAppointmentAction;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Admin;
use App\Models\Appointment;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAppointment extends EditRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Appointment $record */
        $actor = auth('admin')->user();

        return app(UpdateAppointmentAction::class)->execute(
            appointment: $record,
            data: $data,
            actor: $actor instanceof Admin ? $actor : null,
        );
    }
}
