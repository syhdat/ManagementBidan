<?php

namespace App\Filament\Resources\GeneralExaminations;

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
use App\Models\GeneralExamination;

class GeneralExaminationResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'general_exams';

    protected static ?string $model = GeneralExamination::class;

    protected static ?string $slug = 'pemeriksaan-umum';

    protected static ?string $modelLabel = 'pemeriksaan umum';

    protected static ?string $pluralModelLabel = 'Pemeriksaan Umum';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kunjungan')->icon('heroicon-o-user')->columns(3)->columnSpanFull()->schema([
                Fields::patient()->columnSpan(2),
                DatePicker::make('exam_date')->label('Tanggal pemeriksaan')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                Fields::midwife(),
            ]),
            Section::make('Tanda vital')->icon('heroicon-o-heart')->columns(6)->columnSpanFull()->schema([
                Fields::bloodPressure()->columnSpan(2),
                TextInput::make('pulse')->label('Nadi')->numeric()->minValue(30)->maxValue(220)->suffix('x/mnt'),
                TextInput::make('respiration')->label('Napas')->numeric()->minValue(5)->maxValue(80)->suffix('x/mnt'),
                TextInput::make('temperature')->label('Suhu')->numeric()->minValue(30)->maxValue(43)->step(0.1)->suffix('°C'),
                TextInput::make('weight')->label('Berat badan')->numeric()->minValue(1)->maxValue(250)->step(0.1)->suffix('kg'),
            ]),
            Section::make('Anamnesis & penatalaksanaan')->icon('heroicon-o-pencil-square')->columns(2)->columnSpanFull()
                ->schema([...Fields::soap(), Fields::nextVisit()]),
            Fields::medicineUsages()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('exam_date', 'desc')
            ->columns([
                TextColumn::make('exam_date')->label('Tanggal')->date('d M Y')->sortable(),
                Fields::patientColumn(),
                TextColumn::make('complaint')->label('Keluhan')->limit(30)->searchable(),
                Fields::bpColumn(),
                TextColumn::make('temperature')->label('Suhu')->suffix('°C')->color(fn ($state) => $state >= 37.5 ? 'danger' : null),
                TextColumn::make('diagnosis')->label('Diagnosis')->limit(30)->searchable(),
                TextColumn::make('medicine_usages_count')->label('Obat')->counts('medicineUsages')->alignCenter()->toggleable(),
                TextColumn::make('midwife.name')->label('Bidan')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('exam_date')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('exam_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('exam_date', '<=', $v))),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('exam_date', today())),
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
            'index' => Pages\ListGeneralExaminations::route('/'),
            'create' => Pages\CreateGeneralExamination::route('/create'),
            'view' => Pages\ViewGeneralExamination::route('/{record}'),
            'edit' => Pages\EditGeneralExamination::route('/{record}/edit'),
        ];
    }
}
