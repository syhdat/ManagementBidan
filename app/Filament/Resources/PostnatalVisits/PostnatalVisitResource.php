<?php

namespace App\Filament\Resources\PostnatalVisits;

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
use App\Models\Delivery;
use App\Models\PostnatalVisit;

class PostnatalVisitResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'postnatal';

    protected static ?string $model = PostnatalVisit::class;

    protected static ?string $slug = 'nifas';

    protected static ?string $modelLabel = 'kunjungan nifas';

    protected static ?string $pluralModelLabel = 'Nifas';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-hand-raised';

    protected static ?int $navigationSort = 5;

    public const STAGES = ['KF1' => 'KF1 (6 jam sampai 2 hari)', 'KF2' => 'KF2 (3 sampai 7 hari)', 'KF3' => 'KF3 (8 sampai 28 hari)', 'KF4' => 'KF4 (29 sampai 42 hari)'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kunjungan')->icon('heroicon-o-user')->columns(3)->columnSpanFull()->schema([
                Fields::patient()->live(),
                Select::make('delivery_id')->label('Persalinan terkait')
                    ->options(fn (Get $get) => Delivery::where('patient_id', $get('patient_id'))->latest('delivered_at')->get()
                        ->mapWithKeys(fn ($d) => [$d->id => 'Bersalin '.$d->delivered_at->translatedFormat('d M Y')])),
                DatePicker::make('visit_date')->label('Tanggal kunjungan')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                Select::make('visit_stage')->label('Kunjungan ke')->options(self::STAGES)->default('KF1')->required(),
                Fields::midwife(),
            ]),
            Section::make('Pemeriksaan ibu')->icon('heroicon-o-clipboard-document-check')->columns(4)->columnSpanFull()->schema([
                Fields::bloodPressure()->columnSpan(2),
                TextInput::make('temperature')->label('Suhu')->numeric()->minValue(30)->maxValue(43)->step(0.1)->suffix('°C'),
                Textarea::make('general_condition')->label('Kondisi umum')->rows(1),
                TextInput::make('wound_condition')->label('Kondisi luka (perineum/jahitan)')->columnSpan(2),
                TextInput::make('uterine_involution')->label('Involusi uterus (TFU, kontraksi)')->columnSpan(2),
                TextInput::make('bleeding')->label('Perdarahan / lokia')->columnSpan(2),
                Toggle::make('breastfeeding_counseling')->label('Konseling menyusui diberikan')->inline(false)->live(),
                Textarea::make('counseling_notes')->label('Catatan konseling')->rows(1)->visible(fn (Get $get) => $get('breastfeeding_counseling')),
            ]),
            Section::make('Tindak lanjut')->icon('heroicon-o-calendar')->columns(2)->columnSpanFull()->schema([
                Fields::nextVisit('next_control_date', 'Jadwal kontrol nifas'),
                Textarea::make('midwife_notes')->label('Catatan bidan')->rows(2),
            ]),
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
                TextColumn::make('visit_stage')->label('Kunjungan')->badge(),
                Fields::bpColumn(),
                TextColumn::make('wound_condition')->label('Luka')->limit(25)->toggleable(),
                TextColumn::make('bleeding')->label('Perdarahan')->limit(25)->toggleable(),
                IconColumn::make('breastfeeding_counseling')->label('Konseling ASI')->boolean(),
                TextColumn::make('next_control_date')->label('Kontrol')->date('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('visit_stage')->label('Kunjungan')->options(self::STAGES),
                Filter::make('visit_date')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('visit_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('visit_date', '<=', $v))),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('visit_date', today())),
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
            'index' => Pages\ListPostnatalVisits::route('/'),
            'create' => Pages\CreatePostnatalVisit::route('/create'),
            'view' => Pages\ViewPostnatalVisit::route('/{record}'),
            'edit' => Pages\EditPostnatalVisit::route('/{record}/edit'),
        ];
    }
}
