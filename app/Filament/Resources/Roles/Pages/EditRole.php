<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function syncPermissions(): void
    {
        $permissions = collect($this->data)
            ->filter(fn ($v, $k) => str_starts_with($k, 'perm_'))
            ->flatten()->filter()->values()->all();
        $this->getRecord()->syncPermissions($permissions);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function afterSave(): void
    {
        $this->syncPermissions();
    }

    protected function afterCreate(): void
    {
        $this->syncPermissions();
    }
}
