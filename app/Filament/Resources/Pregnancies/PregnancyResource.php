<?php

namespace App\Filament\Resources\Pregnancies;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Models\Pregnancy;
use App\Support\Obstetrics;
use Illuminate\Support\Carbon;

class PregnancyResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'anc';

    protected static ?string $model = Pregnancy::class;

    protected static ?string $slug = 'kehamilan';

    protected static ?string $modelLabel = 'data kehamilan';

    protected static ?string $pluralModelLabel = 'Data Kehamilan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static ?int $navigationSort = 3;

    /** Field kehamilan, dipakai juga di relation manager pasien dan form ANC. */
    public static function formFields(bool $withPatient = true): array
    {
        return array_values(array_filter([
            $withPatient ? Fields::patient()->columnSpanFull() : null,
            Grid::make(3)->columnSpanFull()->schema([
                TextInput::make('gravida')->label('Gravida (G)')->numeric()->minValue(1)->maxValue(20)->default(1)->required(),
                TextInput::make('para')->label('Para (P)')->numeric()->minValue(0)->maxValue(20)->default(0)->required(),
                TextInput::make('abortus')->label('Abortus (A)')->numeric()->minValue(0)->maxValue(20)->default(0)->required(),
            ]),
            DatePicker::make('lmp_date')->label('HPHT (hari pertama haid terakhir)')
                ->native(false)->displayFormat('d M Y')->required()->maxDate(today())->minDate(today()->subDays(320))
                ->live()
                ->afterStateUpdated(fn ($state, Set $set) => $set('edd_preview', $state ? Obstetrics::eddFromLmp($state)->translatedFormat('d F Y') : null)),
            TextInput::make('edd_preview')->label('HPL (otomatis, rumus Naegele)')
                ->disabled()->dehydrated(false)
                ->formatStateUsing(fn ($record) => $record?->edd_date?->translatedFormat('d F Y'))
                ->helperText(fn (Get $get) => $get('lmp_date') ? 'Usia kehamilan hari ini: '.Obstetrics::format(Obstetrics::gestationalAgeDays($get('lmp_date'))) : 'Isi HPHT untuk menghitung HPL dan usia kehamilan.'),
            Select::make('status')->options(['aktif' => 'Aktif', 'bersalin' => 'Sudah bersalin', 'keguguran' => 'Keguguran', 'dirujuk' => 'Dirujuk'])->default('aktif')->required(),
            Select::make('risk_level')->label('Tingkat risiko')->options(['rendah' => 'Risiko rendah', 'tinggi' => 'Risiko tinggi', 'sangat_tinggi' => 'Risiko sangat tinggi'])->default('rendah')->required(),
            Textarea::make('history_notes')->label('Riwayat kehamilan & persalinan sebelumnya')->rows(3)->columnSpanFull(),
        ]));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data kehamilan')->icon('heroicon-o-heart')->columns(2)->columnSpanFull()->schema(static::formFields()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('lmp_date', 'desc')
            ->columns([
                Fields::patientColumn(),
                TextColumn::make('gpa')->label('G/P/A')->state(fn (Pregnancy $r) => "G{$r->gravida} P{$r->para} A{$r->abortus}"),
                TextColumn::make('lmp_date')->label('HPHT')->date('d M Y')->sortable(),
                TextColumn::make('edd_date')->label('HPL')->date('d M Y')->sortable()->weight('semibold'),
                TextColumn::make('usia')->label('Usia kehamilan')
                    ->state(fn (Pregnancy $r) => $r->status === 'aktif' ? Obstetrics::format($r->gestational_age_days) : '—')
                    ->description(fn (Pregnancy $r) => $r->status === 'aktif' && $r->gestational_age_days ? 'Trimester '.Obstetrics::trimester($r->gestational_age_days) : null),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state) { 'aktif' => 'primary', 'bersalin' => 'success', default => 'gray' }),
                TextColumn::make('risk_level')->label('Risiko')->badge()
                    ->formatStateUsing(fn ($state) => str($state)->replace('_', ' ')->title())
                    ->color(fn ($state) => $state === 'rendah' ? 'success' : 'danger'),
                TextColumn::make('anc_visits_count')->label('ANC')->counts('ancVisits')->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['aktif' => 'Aktif', 'bersalin' => 'Sudah bersalin', 'keguguran' => 'Keguguran', 'dirujuk' => 'Dirujuk'])->default('aktif'),
                SelectFilter::make('risk_level')->label('Risiko')->options(['rendah' => 'Rendah', 'tinggi' => 'Tinggi', 'sangat_tinggi' => 'Sangat tinggi']),
                Filter::make('due_soon')->label('HPL dalam 30 hari')->query(fn (Builder $query) => $query->whereBetween('edd_date', [today(), today()->addDays(30)])),
                TrashedFilter::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), Fields::medicalRecordAction()])
            ->toolbarActions([]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPregnancies::route('/'),
            'create' => Pages\CreatePregnancy::route('/create'),
            'view' => Pages\ViewPregnancy::route('/{record}'),
            'edit' => Pages\EditPregnancy::route('/{record}/edit'),
        ];
    }
}
