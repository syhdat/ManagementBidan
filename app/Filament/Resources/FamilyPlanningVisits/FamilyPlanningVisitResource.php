<?php

namespace App\Filament\Resources\FamilyPlanningVisits;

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
use App\Models\FamilyPlanningVisit;
use Illuminate\Support\Carbon;

class FamilyPlanningVisitResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'family_planning';

    protected static ?string $model = FamilyPlanningVisit::class;

    protected static ?string $slug = 'kb';

    protected static ?string $modelLabel = 'pelayanan KB';

    protected static ?string $pluralModelLabel = 'Keluarga Berencana (KB)';

    protected static ?string $navigationLabel = 'Keluarga Berencana (KB)';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 6;

    public const METHODS = ['pil' => 'Pil', 'suntik_1_bulan' => 'Suntik 1 bulan', 'suntik_3_bulan' => 'Suntik 3 bulan', 'implan' => 'Implan', 'iud' => 'IUD / AKDR', 'kondom' => 'Kondom', 'lainnya' => 'Lainnya'];

    public const SERVICES = ['pemasangan' => 'Pemasangan / pemberian', 'kunjungan_ulang' => 'Kunjungan ulang', 'pelepasan' => 'Pelepasan', 'ganti_cara' => 'Ganti cara'];

    /** Saran tanggal kontrol berdasarkan metode (dapat diubah bidan). */
    public static function suggestControl(?string $method, ?string $date): ?string
    {
        if (! $method || ! $date) {
            return null;
        }
        $d = Carbon::parse($date);

        $next = match ($method) {
            'suntik_1_bulan', 'pil' => $d->addDays(28),
            'suntik_3_bulan' => $d->addDays(84),
            'implan', 'iud' => $d->addMonth(),
            default => null,
        };

        return $next?->toDateString();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pelayanan KB')->icon('heroicon-o-shield-check')->columns(3)->columnSpanFull()->schema([
                Fields::patient(),
                Select::make('contraception_type')->label('Jenis kontrasepsi')->options(self::METHODS)->required()->live()
                    ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('next_control_date', self::suggestControl($state, $get('service_date')))),
                Select::make('service_type')->label('Jenis layanan')->options(self::SERVICES)->default('pemasangan')->required()->live(),
                DatePicker::make('service_date')->label('Tanggal pemasangan/pemberian')->native(false)->displayFormat('d M Y')->default(today())->maxDate(today())->required()->live()
                    ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('next_control_date', self::suggestControl($get('contraception_type'), $state))),
                Fields::nextVisit('next_control_date', 'Tanggal kontrol berikutnya')->helperText('Terisi otomatis sesuai metode, bisa diubah.'),
                DatePicker::make('removal_date')->label('Tanggal pelepasan')->native(false)->displayFormat('d M Y')
                    ->visible(fn (Get $get) => in_array($get('service_type'), ['pelepasan', 'ganti_cara']) || in_array($get('contraception_type'), ['implan', 'iud'])),
                Fields::midwife(),
            ]),
            Section::make('Keluhan & catatan')->icon('heroicon-o-pencil-square')->columns(3)->columnSpanFull()->schema([
                Textarea::make('complaint')->label('Keluhan')->rows(2),
                Textarea::make('side_effects')->label('Efek samping')->rows(2),
                Textarea::make('midwife_notes')->label('Catatan bidan')->rows(2),
            ]),
            Fields::medicineUsages()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('service_date', 'desc')
            ->columns([
                TextColumn::make('service_date')->label('Tanggal')->date('d M Y')->sortable(),
                Fields::patientColumn(),
                TextColumn::make('contraception_type')->label('Metode')->badge()->formatStateUsing(fn ($state) => self::METHODS[$state] ?? $state),
                TextColumn::make('service_type')->label('Layanan')->formatStateUsing(fn ($state) => self::SERVICES[$state] ?? $state),
                TextColumn::make('next_control_date')->label('Kontrol berikutnya')->date('d M Y')->sortable()
                    ->color(fn ($state) => $state && Carbon::parse($state)->isPast() ? 'danger' : null)
                    ->description(fn ($record) => $record->next_control_date?->isPast() ? 'Terlewat' : null),
                TextColumn::make('side_effects')->label('Efek samping')->limit(25)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('contraception_type')->label('Metode')->options(self::METHODS),
                SelectFilter::make('service_type')->label('Layanan')->options(self::SERVICES),
                Filter::make('due')->label('Kontrol 7 hari ke depan')->query(fn (Builder $query) => $query->whereBetween('next_control_date', [today(), today()->addDays(7)])),
                Filter::make('service_date')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('service_date', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('service_date', '<=', $v))),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('service_date', today())),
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
            'index' => Pages\ListFamilyPlanningVisits::route('/'),
            'create' => Pages\CreateFamilyPlanningVisit::route('/create'),
            'view' => Pages\ViewFamilyPlanningVisit::route('/{record}'),
            'edit' => Pages\EditFamilyPlanningVisit::route('/{record}/edit'),
        ];
    }
}
