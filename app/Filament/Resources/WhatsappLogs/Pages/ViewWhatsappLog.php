<?php

namespace App\Filament\Resources\WhatsappLogs\Pages;

use App\Filament\Resources\WhatsappLogs\WhatsappLogResource;
use Filament\Resources\Pages\ViewRecord;

class ViewWhatsappLog extends ViewRecord
{
    protected static string $resource = WhatsappLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
