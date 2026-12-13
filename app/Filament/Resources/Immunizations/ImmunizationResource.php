<?php

namespace App\Filament\Resources\Immunizations;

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
use App\Models\Immunization;
use App\Models\Vaccine;
use Filament\Actions\Action;

class ImmunizationResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'immunizations';

    protected static ?string $model = Immunization::class;

    protected static ?string $slug = 'imunisasi';

    protected static ?string $modelLabel = 'imunisasi';

    protected static ?string $pluralModelLabel = 'Imunisasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Bayi & Anak';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-eye-dropper';

    protected static ?int $navigationSort = 3;

    public const STATUSES = ['terjadwal' => 'Terjadwal', 'diberikan' => 'Diberikan', 'ditunda' => 'Ditunda', 'terlewat' => 'Terlewat'];

    public const STATUS_COLORS = ['terjadwal' => 'info', 'diberikan' => 'success', 'ditunda' => 'warning', 'terlewat' => 'danger'];

    public static function getNavigationBadge(): ?string
    {
        $n = Immunization::where('status', 'terjadwal')->whereBetween('scheduled_date', [today()->subDays(30), today()->addDays(7)])->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Jatuh tempo dalam 7 hari atau sudah lewat';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function formFields(bool $withBaby = true): array
    {
        return array_values(array_filter([
            $withBaby ? Select::make('baby_id')->label('Bayi')
                    ->relationship('baby', 'name', fn (Builder $query) => $query->where('is_active', true))
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->label)
                    ->searchable(['name', 'identity_number'])
                    ->default(fn () => request()->integer('baby') ?: null)
                    ->preload()
                    ->required() : null,
            Select::make('vaccine_id')->label('Jenis imunisasi')->relationship('vaccine', 'name', fn ($query) => $query->where('is_active', true)->orderBy('recommended_age_months'))
                ->getOptionLabelFromRecordUsing(fn (Vaccine $v) => "{$v->name} (usia {$v->recommended_age_months} bln, {$v->total_doses} dosis)")
                ->preload()->required(),
            TextInput::make('dose_number')->label('Dosis ke')->numeric()->minValue(1)->maxValue(10)->default(1)->required(),
            Select::make('status')->label('Status imunisasi')->options(self::STATUSES)->default('diberikan')->required()->live(),
            DatePicker::make('scheduled_date')->label('Tanggal jadwal')->native(false)->displayFormat('d M Y'),
            DatePicker::make('given_date')->label('Tanggal pemberian')->native(false)->displayFormat('d M Y')->maxDate(today())
                ->default(today())
                ->required(fn (Get $get) => $get('status') === 'diberikan')
                ->visible(fn (Get $get) => $get('status') === 'diberikan'),
            Select::make('administered_by')->label('Petugas pemberi')->relationship('administeredBy', 'name')->default(fn () => auth()->id())
                ->visible(fn (Get $get) => $get('status') === 'diberikan'),
            TextInput::make('batch_number')->label('No. batch vaksin')->maxLength(50)->visible(fn (Get $get) => $get('status') === 'diberikan'),
            DatePicker::make('next_schedule_date')->label('Jadwal imunisasi selanjutnya')->native(false)->displayFormat('d M Y')->minDate(today())
                ->helperText('Jika diisi, jadwal dosis berikutnya dibuat otomatis sebagai pengingat.'),
            Textarea::make('notes')->label('Catatan (KIPI, dll.)')->rows(2)->columnSpanFull(),
        ]));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Imunisasi')->icon('heroicon-o-eye-dropper')->columns(3)->columnSpanFull()->schema(static::formFields()),
        ]);
    }

    public static function giveAction(): Action
    {
        return Action::make('give')->label('Tandai diberikan')->icon('heroicon-o-check-circle')->color('success')
            ->visible(fn (Immunization $r) => $r->status !== 'diberikan' && static::canEdit($r))
            ->schema([
                DatePicker::make('given_date')->label('Tanggal pemberian')->native(false)->default(today())->maxDate(today())->required(),
                TextInput::make('batch_number')->label('No. batch'),
                DatePicker::make('next_schedule_date')->label('Jadwal dosis berikutnya')->native(false)->minDate(today()),
            ])
            ->action(fn (Immunization $r, array $data) => $r->update([...$data, 'status' => 'diberikan', 'administered_by' => auth()->id()]))
            ->successNotificationTitle('Imunisasi dicatat sebagai diberikan');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->orderByRaw("FIELD(status, 'terjadwal', 'ditunda', 'terlewat', 'diberikan')")->orderBy('scheduled_date'))
            ->columns([
                TextColumn::make('baby.name')->label('Bayi')->description(fn ($record) => $record->baby?->identity_number)->searchable(['name', 'identity_number']),
                TextColumn::make('vaccine.name')->label('Imunisasi')->description(fn ($record) => 'Dosis '.$record->dose_number),
                TextColumn::make('scheduled_date')->label('Jadwal')->date('d M Y')->sortable()
                    ->color(fn ($record) => $record->status === 'terjadwal' && $record->scheduled_date?->isPast() ? 'danger' : null),
                TextColumn::make('given_date')->label('Diberikan')->date('d M Y')->sortable()->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)->color(fn ($state) => self::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('administeredBy.name')->label('Petugas')->toggleable(),
                TextColumn::make('next_schedule_date')->label('Berikutnya')->date('d M Y')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(self::STATUSES),
                SelectFilter::make('vaccine_id')->label('Jenis imunisasi')->relationship('vaccine', 'name'),
                Filter::make('due')->label('Jatuh tempo 7 hari')->query(fn (Builder $query) => $query->where('status', 'terjadwal')->whereBetween('scheduled_date', [today(), today()->addDays(7)])),
                Filter::make('overdue')->label('Terlewat')->query(fn (Builder $query) => $query->where('status', 'terjadwal')->whereDate('scheduled_date', '<', today())),
                TrashedFilter::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ])
            ->recordActions([static::giveAction(), ViewAction::make(), EditAction::make(), ActionGroup::make([DeleteAction::make(), RestoreAction::make()])])
            ->toolbarActions([]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImmunizations::route('/'),
            'create' => Pages\CreateImmunization::route('/create'),
            'view' => Pages\ViewImmunization::route('/{record}'),
            'edit' => Pages\EditImmunization::route('/{record}/edit'),
        ];
    }
}
