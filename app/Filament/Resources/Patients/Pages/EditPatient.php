<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPatient extends EditRecord
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth('admin')->user();
        $canManageClinicalData = $user instanceof Admin && $user->can('view_any_patient_vitals');

        if (! $canManageClinicalData) {
            unset(
                $data['drug_allergies'],
                $data['chronic_diseases'],
                $data['clinical_alert_notes'],
                $data['is_pregnant_or_lactating'],
                $data['blood_type'],
                $data['blood_group'],
                $data['medical_history'],
            );
        }

        return $data;
    }
}
