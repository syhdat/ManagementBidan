<?php

namespace App\Filament\Resources\AncVisits;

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
use App\Filament\Resources\Pregnancies\PregnancyResource;
use App\Models\AncVisit;
use App\Models\Pregnancy;
use App\Support\Obstetrics;

class AncVisitResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'anc';

    protected static ?string $model = AncVisit::class;

    protected static ?string $slug = 'anc';

    protected static ?string $modelLabel = 'pemeriksaan ANC';

    protected static ?string $pluralModelLabel = 'Pemeriksaan Kehamilan (ANC)';

    protected static ?string $navigationLabel = 'Pemeriksaan Kehamilan (ANC)';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kehamilan')
                ->icon('heroicon-o-heart')
                ->description('Usia kehamilan dan HPL dihitung otomatis dari HPHT.')
                ->columns(3)->columnSpanFull()
                ->schema([
                    Select::make('pregnancy_id')
                        ->label('Ibu hamil (kehamilan aktif)')
                        ->relationship('pregnancy', 'id', fn (Builder $query) => $query->where('status', 'aktif')->with('patient'))
                        ->getOptionLabelFromRecordUsing(fn (Pregnancy $r) => "{$r->patient->medical_record_number} · {$r->patient->name} · {$r->label}")
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search) => Pregnancy::where('status', 'aktif')
                            ->whereHas('patient', fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('medical_record_number', 'like', "%{$search}%"))
                            ->with('patient')->limit(30)->get()
                            ->mapWithKeys(fn ($record) => [$record->id => "{$record->patient->medical_record_number} · {$record->patient->name} · {$record->label}"]))
                        ->preload()
                        ->live()
                        ->required()
                        ->createOptionForm(PregnancyResource::formFields())
                        ->createOptionModalHeading('Catat kehamilan baru')
                        ->columnSpan(2),
                    DatePicker::make('visit_date')->label('Tanggal periksa')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required()->live(),
                    TextEntry::make('ga_info')->label('Usia kehamilan saat periksa')
                        ->state(function (Get $get) {
                            $p = Pregnancy::find($get('pregnancy_id'));
                            if (! $p) {
                                return 'Pilih kehamilan';
                            }
                            $days = Obstetrics::gestationalAgeDays($p->lmp_date, $get('visit_date'));

                            return Obstetrics::format($days).' · trimester '.Obstetrics::trimester($days);
                        })
                        ->weight('bold')->color('primary'),
                    TextEntry::make('edd_info')->label('HPL')
                        ->state(fn (Get $get) => Pregnancy::find($get('pregnancy_id'))?->edd_date?->translatedFormat('d F Y') ?? '—'),
                    Fields::midwife(),
                ]),
            Section::make('Pemeriksaan fisik')
                ->icon('heroicon-o-clipboard-document-check')
                ->columns(4)->columnSpanFull()
                ->schema([
                    Fields::bloodPressure()->columnSpan(2),
                    TextInput::make('weight')->label('Berat badan')->numeric()->minValue(25)->maxValue(200)->step(0.1)->suffix('kg'),
                    TextInput::make('muac')->label('LILA')->numeric()->minValue(10)->maxValue(60)->step(0.1)->suffix('cm')
                        ->helperText('< 23,5 cm: risiko KEK'),
                    TextInput::make('fundal_height')->label('Tinggi fundus uteri')->numeric()->minValue(0)->maxValue(50)->step(0.1)->suffix('cm'),
                    TextInput::make('fetal_heart_rate')->label('Denyut jantung janin')->numeric()->minValue(60)->maxValue(220)->suffix('x/mnt')
                        ->helperText('Normal 120 sampai 160'),
                    Select::make('fetal_presentation')->label('Presentasi janin')->options([
                        'Kepala' => 'Kepala', 'Sungsang' => 'Bokong (sungsang)', 'Lintang' => 'Lintang', 'Belum teraba' => 'Belum teraba',
                    ])->columnSpan(2),
                ]),
            Section::make('Anamnesis & penatalaksanaan')
                ->icon('heroicon-o-pencil-square')
                ->columns(2)->columnSpanFull()
                ->schema([...Fields::soap(), Fields::nextVisit()]),
            Fields::medicineUsages()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('visit_date')->label('Tanggal')->date('d M Y')->sortable(),
                Fields::patientColumn(),
                TextColumn::make('gestational_age_days')->label('Usia kehamilan')->formatStateUsing(fn ($state) => Obstetrics::format($state))->sortable(),
                Fields::bpColumn(),
                TextColumn::make('weight')->label('BB')->suffix(' kg')->toggleable(),
                TextColumn::make('fundal_height')->label('TFU')->suffix(' cm')->toggleable(),
                TextColumn::make('muac')->label('LILA')->suffix(' cm')->color(fn ($state) => $state && $state < 23.5 ? 'danger' : null)->toggleable(),
                TextColumn::make('fetal_heart_rate')->label('DJJ')->color(fn ($state) => $state && ($state < 120 || $state > 160) ? 'danger' : null)->toggleable(),
                TextColumn::make('fetal_presentation')->label('Presentasi')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('next_visit_date')->label('Kontrol')->date('d M Y')->sortable()->toggleable(),
                TextColumn::make('midwife.name')->label('Bidan')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('visit_date')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('visit_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('visit_date', '<=', $v))),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('visit_date', today())),
                Filter::make('hypertension')->label('TD ≥ 140/90')->query(fn (Builder $query) => $query->where(fn ($query) => $query->where('systolic', '>=', 140)->orWhere('diastolic', '>=', 90))),
                TrashedFilter::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), ActionGroup::make([Fields::medicalRecordAction(), DeleteAction::make(), RestoreAction::make()])])
            ->toolbarActions([]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAncVisits::route('/'),
            'create' => Pages\CreateAncVisit::route('/create'),
            'view' => Pages\ViewAncVisit::route('/{record}'),
            'edit' => Pages\EditAncVisit::route('/{record}/edit'),
        ];
    }
}
