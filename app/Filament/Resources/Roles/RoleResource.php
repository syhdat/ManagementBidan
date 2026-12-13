<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Concerns\HasModuleAccess;
use App\Support\Access;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'users';

    protected static ?string $model = Role::class;

    protected static ?string $slug = 'role';

    protected static ?string $modelLabel = 'role';

    protected static ?string $pluralModelLabel = 'Role & Hak Akses';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen User';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?int $navigationSort = 2;

    /** Hanya Super Admin yang boleh mengatur role & permission (SRS 10.1). */
    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny() && $record->name !== 'Super Admin';
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny() && ! in_array($record->name, array_keys(Access::defaultRoles())) && $record->users()->doesntExist();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (Access::MODULES as $module => $label) {
            $sections[] = CheckboxList::make("perm_$module")
                ->label($label)
                ->options(collect(Access::ACTIONS)->mapWithKeys(fn ($l, $a) => ["$module.$a" => $l])->all())
                ->columns(4)
                ->bulkToggleable()
                ->afterStateHydrated(fn ($component, ?Role $record) => $component->state(
                    $record ? $record->permissions->pluck('name')->filter(fn ($p) => str_starts_with($p, "$module."))->values()->all() : []
                ))
                ->dehydrated(false);
        }

        return $schema->components([
            Section::make('Role')->icon('heroicon-o-key')->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama role')->required()->maxLength(100)->unique(ignoreRecord: true),
            ]),
            Section::make('Hak akses per modul')->icon('heroicon-o-shield-check')
                ->description('Centang aksi yang boleh dilakukan role ini. Super Admin selalu memiliki semua akses.')
                ->columns(2)->columnSpanFull()->schema($sections),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Role')->weight('semibold')->searchable(),
                TextColumn::make('permissions_count')->label('Jumlah hak akses')->counts('permissions')
                    ->formatStateUsing(fn ($state, $record) => $record->name === 'Super Admin' ? 'Semua' : $state),
                TextColumn::make('users_count')->label('Pengguna')->counts('users'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
