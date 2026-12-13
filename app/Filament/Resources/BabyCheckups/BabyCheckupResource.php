<?php

namespace App\Filament\Resources\BabyCheckups;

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
use App\Models\BabyCheckup;

class BabyCheckupResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'baby_checkups';

    protected static ?string $model = BabyCheckup::class;

    protected static ?string $slug = 'pemeriksaan-bayi';

    protected static ?string $modelLabel = 'pemeriksaan bayi';

    protected static ?string $pluralModelLabel = 'Pemeriksaan Bayi';

    protected static string|\UnitEnum|null $navigationGroup = 'Bayi & Anak';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pemeriksaan')->icon('heroicon-o-face-smile')
                ->description('Hasil pengukuran otomatis masuk ke riwayat tumbuh kembang.')
                ->columns(3)->columnSpanFull()->schema([
                Select::make('baby_id')->label('Bayi')
                    ->relationship('baby', 'name', fn (Builder $query) => $query->where('is_active', true))
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->label)
                    ->searchable(['name', 'identity_number'])
                    ->default(fn () => request()->integer('baby') ?: null)
                    ->preload()
                    ->required(),
                DatePicker::make('checkup_date')->label('Tanggal pemeriksaan')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                Fields::midwife(),
                TextInput::make('weight')->label('Berat badan')->numeric()->minValue(0.3)->maxValue(40)->step(0.01)->suffix('kg'),
                TextInput::make('length')->label('Panjang/tinggi badan')->numeric()->minValue(20)->maxValue(130)->step(0.1)->suffix('cm'),
                TextInput::make('head_circumference')->label('Lingkar kepala')->numeric()->minValue(20)->maxValue(60)->step(0.1)->suffix('cm'),
                TextInput::make('health_condition')->label('Kondisi kesehatan')->default('Sehat'),
                Textarea::make('complaint')->label('Keluhan')->rows(2),
                Textarea::make('notes')->label('Catatan pemeriksaan')->rows(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('checkup_date', 'desc')
            ->columns([
                TextColumn::make('checkup_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('baby.name')->label('Bayi')->description(fn ($record) => $record->baby?->identity_number)->searchable(['name', 'identity_number']),
                TextColumn::make('weight')->label('BB')->suffix(' kg'),
                TextColumn::make('length')->label('PB/TB')->suffix(' cm'),
                TextColumn::make('head_circumference')->label('LK')->suffix(' cm'),
                TextColumn::make('health_condition')->label('Kondisi')->badge()->color(fn ($state) => str($state)->lower()->contains('sehat') ? 'success' : 'warning'),
                TextColumn::make('complaint')->label('Keluhan')->limit(25)->toggleable(),
            ])
            ->filters([
                Filter::make('checkup_date')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('checkup_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('checkup_date', '<=', $v))),
                TrashedFilter::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), ActionGroup::make([DeleteAction::make(), RestoreAction::make()])])
            ->toolbarActions([]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBabyCheckups::route('/'),
            'create' => Pages\CreateBabyCheckup::route('/create'),
            'view' => Pages\ViewBabyCheckup::route('/{record}'),
            'edit' => Pages\EditBabyCheckup::route('/{record}/edit'),
        ];
    }
}
