<?php

namespace App\Filament\Concerns;

use App\Support\Access;
use Illuminate\Database\Eloquent\Model;

/**
 * Menghubungkan Resource Filament dengan permission "{modul}.{aksi}".
 * Resource cukup mendefinisikan: protected static string $module = 'patients';
 */
trait HasModuleAccess
{
    public static function canViewAny(): bool
    {
        return Access::can(static::$module, 'view');
    }

    public static function canView(Model $record): bool
    {
        return Access::can(static::$module, 'view');
    }

    public static function canCreate(): bool
    {
        return Access::can(static::$module, 'create');
    }

    public static function canEdit(Model $record): bool
    {
        return Access::can(static::$module, 'update');
    }

    public static function canDelete(Model $record): bool
    {
        return Access::can(static::$module, 'delete');
    }

    public static function canDeleteAny(): bool
    {
        return Access::can(static::$module, 'delete');
    }

    public static function canForceDelete(Model $record): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function canForceDeleteAny(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function canRestore(Model $record): bool
    {
        return Access::can(static::$module, 'delete');
    }

    public static function canRestoreAny(): bool
    {
        return Access::can(static::$module, 'delete');
    }
}
