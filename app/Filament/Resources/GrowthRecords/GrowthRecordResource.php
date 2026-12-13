<?php

namespace App\Filament\Resources\GrowthRecords;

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
use App\Models\GrowthRecord;

class GrowthRecordResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'growth';

    protected static ?string $model = GrowthRecord::class;

    protected static ?string $slug = 'tumbuh-kembang';

    protected static ?string $modelLabel = 'catatan tumbuh kembang';

    protected static ?string $pluralModelLabel = 'Tumbuh Kembang';

    protected static string|\UnitEnum|null $navigationGroup = 'Bayi & Anak';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pengukuran')->icon('heroicon-o-chart-bar')
                ->description('Grafik pertumbuhan tampil di halaman detail bayi.')
                ->columns(3)->columnSpanFull()->schema([
                Select::make('baby_id')->label('Bayi')
                    ->relationship('baby', 'name', fn (Builder $query) => $query->where('is_active', true))
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->label)
                    ->searchable(['name', 'identity_number'])
                    ->default(fn () => request()->integer('baby') ?: null)
                    ->preload()
                    ->required(),
                DatePicker::make('measured_at')->label('Tanggal ukur')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required(),
                TextInput::make('weight')->label('Berat badan')->numeric()->minValue(0.3)->maxValue(40)->step(0.01)->suffix('kg'),
                TextInput::make('length')->label('Panjang/tinggi badan')->numeric()->minValue(20)->maxValue(130)->step(0.1)->suffix('cm'),
                TextInput::make('head_circumference')->label('Lingkar kepala')->numeric()->minValue(20)->maxValue(60)->step(0.1)->suffix('cm'),
                Textarea::make('development_notes')->label('Catatan perkembangan anak')->rows(3)->columnSpanFull()
                    ->placeholder('Motorik, bicara, sosial, dll.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('measured_at', 'desc')
            ->columns([
                TextColumn::make('measured_at')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('baby.name')->label('Bayi')->description(fn ($record) => $record->baby?->identity_number)->searchable(['name', 'identity_number']),
                TextColumn::make('age_months')->label('Usia')->suffix(' bln')->sortable(),
                TextColumn::make('weight')->label('BB')->suffix(' kg'),
                TextColumn::make('length')->label('PB/TB')->suffix(' cm'),
                TextColumn::make('head_circumference')->label('LK')->suffix(' cm'),
                TextColumn::make('development_notes')->label('Perkembangan')->limit(30)->toggleable(),
                TextColumn::make('baby_checkup_id')->label('Sumber')->formatStateUsing(fn ($state) => $state ? 'Pemeriksaan bayi' : 'Input manual')->badge()->color('gray')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('baby_id')->label('Bayi')->relationship('baby', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                \Filament\Actions\Action::make('chart')->label('Grafik')->icon('heroicon-o-chart-bar')->color('gray')
                    ->url(fn ($record) => \App\Filament\Resources\Babies\BabyResource::getUrl('view', ['record' => $record->baby_id])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGrowthRecords::route('/'),
            'create' => Pages\CreateGrowthRecord::route('/create'),
            'edit' => Pages\EditGrowthRecord::route('/{record}/edit'),
        ];
    }
}
