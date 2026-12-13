<?php

namespace App\Filament\Resources\Patients;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Resources\Patients\Pages;
use App\Models\Patient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Unique;

class PatientResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'patients';

    protected static ?string $model = Patient::class;

    protected static ?string $slug = 'pasien';

    protected static ?string $modelLabel = 'pasien';

    protected static ?string $pluralModelLabel = 'Daftar Pasien';

    protected static string|\UnitEnum|null $navigationGroup = 'Data Pasien';

    protected static ?string $navigationLabel = 'Daftar Pasien';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'medical_record_number', 'nik', 'phone'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return ['No. RM' => $record->medical_record_number, 'Telp' => $record->phone];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')
                ->description('Nomor rekam medis dibuat otomatis saat data disimpan.')
                ->icon('heroicon-o-identification')
                ->columns(3)
                ->schema([
                    TextInput::make('medical_record_number')->label('No. rekam medis')
                        ->disabled()->dehydrated(false)
                        ->placeholder('Otomatis')
                        ->visibleOn(['edit', 'view']),
                    TextInput::make('nik')->label('NIK')
                        ->length(16)->numeric()->rule('regex:/^\d{16}$/')
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->withoutTrashed())
                        ->validationMessages(['regex' => 'NIK harus 16 digit angka.']),
                    TextInput::make('name')->label('Nama lengkap')->required()->maxLength(255)->columnSpan(fn ($operation) => $operation === 'create' ? 2 : 1),
                    TextInput::make('birth_place')->label('Tempat lahir')->maxLength(100),
                    DatePicker::make('birth_date')->label('Tanggal lahir')->native(false)->displayFormat('d M Y')->maxDate(today()),
                    ToggleButtons::make('gender')->label('Jenis kelamin')->inline()->default('P')->required()
                        ->options(['P' => 'Perempuan', 'L' => 'Laki-laki']),
                    Select::make('blood_type')->label('Golongan darah')->default('-')
                        ->options(['A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O', '-' => 'Belum diketahui']),
                    TextInput::make('occupation')->label('Pekerjaan')->maxLength(100),
                ]),
            Section::make('Kontak & keluarga')
                ->icon('heroicon-o-phone')
                ->columns(3)
                ->schema([
                    Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                    TextInput::make('phone')->label('Nomor telepon')->tel()->maxLength(20)->rule('regex:/^[0-9+\-\s]{8,20}$/'),
                    TextInput::make('family_name')->label('Nama suami/keluarga')->maxLength(255),
                    Grid::make(2)->columnSpan(1)->schema([
                        TextInput::make('emergency_contact_name')->label('Kontak darurat')->maxLength(255),
                        TextInput::make('emergency_contact_phone')->label('Telp. darurat')->tel()->maxLength(20),
                    ]),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpan(2),
                    Toggle::make('is_active')->label('Pasien aktif')->default(true)->inline(false)
                        ->helperText('Nonaktifkan bila pasien pindah. Riwayat tetap tersimpan.'),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Profil pasien')
                    ->icon('heroicon-o-identification')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('medical_record_number')->label('No. rekam medis')->weight('bold')->copyable()->color('primary'),
                        TextEntry::make('nik')->label('NIK')->placeholder('—')->copyable(),
                        TextEntry::make('birth_date')->label('Tempat, tanggal lahir')
                            ->formatStateUsing(fn ($record) => trim(($record->birth_place ? $record->birth_place.', ' : '').$record->birth_date?->translatedFormat('d F Y')).($record->age !== null ? " ({$record->age} th)" : ''))
                            ->placeholder('—'),
                        Grid::make(2)->schema([
                            TextEntry::make('gender')->label('Jenis kelamin')->formatStateUsing(fn ($state) => $state === 'P' ? 'Perempuan' : 'Laki-laki'),
                            TextEntry::make('blood_type')->label('Gol. darah')->badge()->color('danger'),
                        ]),
                        TextEntry::make('occupation')->label('Pekerjaan')->placeholder('—'),
                        TextEntry::make('address')->label('Alamat')->placeholder('—'),
                        TextEntry::make('phone')->label('Telepon')->placeholder('—')->url(fn ($state) => $state ? 'tel:'.$state : null),
                        TextEntry::make('family_name')->label('Suami/keluarga')->placeholder('—'),
                        TextEntry::make('emergency_contact_name')->label('Kontak darurat')
                            ->formatStateUsing(fn ($record) => $record->emergency_contact_name.($record->emergency_contact_phone ? " · {$record->emergency_contact_phone}" : ''))
                            ->placeholder('—'),
                        IconEntry::make('is_active')->label('Status aktif')->boolean(),
                    ]),
                Section::make('Riwayat pemeriksaan')
                    ->description('Semua pelayanan pasien ini, terbaru di atas.')
                    ->icon('heroicon-o-clock')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        ViewEntry::make('timeline')->hiddenLabel()->view('filament.components.patient-timeline'),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('medical_record_number')->label('No. RM')->searchable()->sortable()->weight('semibold')->copyable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable()
                    ->description(fn (Patient $r) => $r->family_name ? 'Kel. '.$r->family_name : null),
                TextColumn::make('nik')->label('NIK')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('birth_date')->label('Usia')->formatStateUsing(fn (Patient $r) => $r->age !== null ? $r->age.' th' : '—')->sortable(),
                TextColumn::make('phone')->label('Telepon')->searchable()->toggleable(),
                TextColumn::make('blood_type')->label('Gol.')->badge()->color('gray')->toggleable(),
                TextColumn::make('address')->label('Alamat')->limit(30)->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')->label('Aktif')->boolean()->toggleable(),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable()->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif')->default(true),
                SelectFilter::make('blood_type')->label('Golongan darah')->options(['A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O', '-' => 'Belum diketahui']),
                Filter::make('new')->label('Pasien baru bulan ini')->query(fn (Builder $query) => $query->where('created_at', '>=', now()->startOfMonth())),
                Filter::make('pregnant')->label('Sedang hamil')->query(fn (Builder $query) => $query->whereHas('pregnancies', fn ($p) => $p->where('status', 'aktif'))),
                TrashedFilter::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('toggleActive')
                        ->label(fn (Patient $r) => $r->is_active ? 'Nonaktifkan' : 'Aktifkan')
                        ->icon(fn (Patient $r) => $r->is_active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                        ->color(fn (Patient $r) => $r->is_active ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->modalDescription('Data dan riwayat medis tetap tersimpan.')
                        ->action(fn (Patient $r) => $r->update(['is_active' => ! $r->is_active]))
                        ->visible(fn () => static::canEdit(new Patient)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Hapus (arsipkan)'),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PregnanciesRelationManager::class,
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPatients::route('/'),
            'create' => Pages\CreatePatient::route('/create'),
            'view' => Pages\ViewPatient::route('/{record}'),
            'edit' => Pages\EditPatient::route('/{record}/edit'),
        ];
    }
}
