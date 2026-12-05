<?php

namespace App\Filament\Resources\PrescriptionTemplates\Pages;

use App\Filament\Resources\PrescriptionTemplates\PrescriptionTemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePrescriptionTemplate extends CreateRecord
{
    protected static string $resource = PrescriptionTemplateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth('admin')->id();

        return $data;
    }
}
