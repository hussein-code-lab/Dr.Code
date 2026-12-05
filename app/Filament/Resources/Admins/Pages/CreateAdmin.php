<?php

namespace App\Filament\Resources\Admins\Pages;

use App\Filament\Resources\Admins\AdminResource;
use App\Models\Admin;
use Filament\Resources\Pages\CreateRecord;

class CreateAdmin extends CreateRecord
{
    protected static string $resource = AdminResource::class;

    protected function afterCreate(): void
    {
        $role = $this->data['role'] ?? null;

        if (filled($role) && $this->record instanceof Admin) {
            $this->record->syncRoles([(string) $role]);
        }
    }
}
