<?php

namespace App\Filament\Resources\Users;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'users';

    protected static ?string $model = User::class;

    protected static ?string $slug = 'pengguna';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen User';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    /** Akun tidak dihapus (jejak audit), cukup dinonaktifkan. */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Akun')->icon('heroicon-o-user')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nama lengkap')->required()->maxLength(255),
                TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('phone')->label('Telepon')->tel()->maxLength(20),
                Select::make('roles')->label('Role')->relationship('roles', 'name')->multiple()->preload()->required(),
                TextInput::make('password')->label('Kata sandi')->password()->revealable()
                    ->rule(Password::min(8)->letters()->numbers())
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak diganti.' : 'Minimal 8 karakter, huruf dan angka.'),
                Toggle::make('is_active')->label('Akun aktif')->default(true)->inline(false)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                    ->helperText('Akun nonaktif tidak bisa login.'),
            ]),
            Section::make('Data bidan')->icon('heroicon-o-identification')->description('Diisi untuk pengguna dengan role Bidan.')->columns(2)->columnSpanFull()->schema([
                TextInput::make('str_number')->label('Nomor STR')->maxLength(50),
                TextInput::make('sip_number')->label('Nomor SIPB')->maxLength(50),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->weight('semibold')->description(fn (User $r) => $r->email),
                TextColumn::make('roles.name')->label('Role')->badge()->color(fn ($state) => $state === 'Super Admin' ? 'danger' : 'primary'),
                TextColumn::make('phone')->label('Telepon')->toggleable(),
                TextColumn::make('str_number')->label('STR')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('updated_at')->label('Diubah')->since()->toggleable(),
            ])
            ->filters([SelectFilter::make('roles')->label('Role')->relationship('roles', 'name')])
            ->recordActions([EditAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
