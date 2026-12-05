<?php

namespace App\Filament\Resources\Admins\Pages;

use App\Filament\Resources\Admins\AdminResource;
use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditAdmin extends EditRecord
{
    protected static string $resource = AdminResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(function (): bool {
                    $actor = auth('admin')->user();

                    return $actor instanceof Admin
                        && $this->record instanceof Admin
                        && $actor->can('delete', $this->record);
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record instanceof Admin) {
            $data['role'] = $this->record->roles->first()?->name;
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $newRole = $this->data['role'] ?? null;

        if (
            $this->record instanceof Admin
            && $this->record->hasRole('super_admin')
            && $newRole !== 'super_admin'
            && Admin::role('super_admin', 'admin')->count() <= 1
        ) {
            throw ValidationException::withMessages([
                'data.role' => 'لا يمكن إزالة صلاحية مدير العيادة عن آخر حساب مدير متبقٍ في النظام.',
            ]);
        }
    }

    protected function afterSave(): void
    {
        $role = $this->data['role'] ?? null;

        if (filled($role) && $this->record instanceof Admin) {
            $this->record->syncRoles([(string) $role]);
        }
    }
}
