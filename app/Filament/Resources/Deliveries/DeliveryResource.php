<?php

namespace App\Filament\Resources\Deliveries;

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
use App\Models\Pregnancy;
use App\Support\Obstetrics;
use Filament\Forms\Components\Repeater;

class DeliveryResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'deliveries';

    protected static ?string $model = Delivery::class;

    protected static ?string $slug = 'persalinan';

    protected static ?string $modelLabel = 'persalinan';

    protected static ?string $pluralModelLabel = 'Persalinan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pelayanan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-gift';

    protected static ?int $navigationSort = 4;

    public const TYPES = ['spontan' => 'Spontan (normal)', 'sungsang' => 'Sungsang pervaginam', 'vakum' => 'Vakum', 'rujuk_sc' => 'Dirujuk (SC)', 'lainnya' => 'Lainnya'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data ibu & kehamilan')->icon('heroicon-o-user')->columns(3)->columnSpanFull()->schema([
                Fields::patient()->live()->afterStateUpdated(fn (Set $set) => $set('pregnancy_id', null))->columnSpan(1),
                Select::make('pregnancy_id')->label('Kehamilan terkait')
                    ->options(fn (Get $get) => Pregnancy::where('patient_id', $get('patient_id'))->whereIn('status', ['aktif', 'bersalin'])->get()->pluck('label', 'id'))
                    ->helperText('Status kehamilan otomatis menjadi "bersalin".')
                    ->live(),
                DateTimePicker::make('delivered_at')->label('Tanggal & waktu persalinan')->native(false)->seconds(false)->displayFormat('d M Y H:i')->default(now())->maxDate(now()->addHour())->required()->live(),
                TextEntry::make('ga')->label('Usia kehamilan saat bersalin')
                    ->state(fn (Get $get) => ($p = Pregnancy::find($get('pregnancy_id'))) ? Obstetrics::format(Obstetrics::gestationalAgeDays($p->lmp_date, $get('delivered_at'))) : '—'),
                Select::make('delivery_type')->label('Jenis persalinan')->options(self::TYPES)->default('spontan')->required(),
                TextInput::make('birth_attendant')->label('Penolong persalinan')->default(fn () => auth()->user()?->name)->required()->maxLength(255),
                Fields::midwife('midwife_id', 'Bidan penanggung jawab'),
            ]),
            Section::make('Kondisi & tindakan')->icon('heroicon-o-clipboard-document-check')->columns(2)->columnSpanFull()->schema([
                Textarea::make('mother_condition')->label('Kondisi ibu')->rows(2),
                Textarea::make('baby_condition')->label('Kondisi bayi')->rows(2),
                Textarea::make('complications')->label('Komplikasi')->rows(2),
                Textarea::make('medical_actions')->label('Tindakan medis')->rows(2),
                Textarea::make('notes')->label('Catatan persalinan')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Bayi yang dilahirkan')
                ->description('Data bayi tersimpan ke modul Bayi & Anak dengan nomor identitas otomatis.')
                ->icon('heroicon-o-face-smile')->columnSpanFull()
                ->schema([
                    Repeater::make('babies')->hiddenLabel()->relationship()->defaultItems(1)->addActionLabel('Tambah bayi (kembar)')
                        ->columns(6)
                        ->mutateRelationshipDataBeforeCreateUsing(function (array $data, Get $get) {
                            $data['mother_id'] = $get('patient_id');
                            $data['birth_date'] = $get('delivered_at');

                            return $data;
                        })
                        ->schema([
                            TextInput::make('name')->label('Nama bayi')->required()->placeholder('By. Ny. ...')->columnSpan(2),
                            ToggleButtons::make('gender')->label('Jenis kelamin')->options(['L' => 'L', 'P' => 'P'])->inline()->required(),
                            TextInput::make('birth_weight')->label('Berat lahir')->numeric()->minValue(300)->maxValue(7000)->suffix('g')->required(),
                            TextInput::make('birth_length')->label('Panjang')->numeric()->minValue(20)->maxValue(70)->step(0.1)->suffix('cm'),
                            TextInput::make('head_circumference')->label('Lingkar kepala')->numeric()->minValue(20)->maxValue(50)->step(0.1)->suffix('cm'),
                            Textarea::make('birth_condition')->label('Kondisi saat lahir (APGAR, dll.)')->rows(1)->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('delivered_at', 'desc')
            ->columns([
                TextColumn::make('delivered_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                Fields::patientColumn(),
                TextColumn::make('delivery_type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'spontan' ? 'success' : 'warning'),
                TextColumn::make('gestational_age_days')->label('UK')->formatStateUsing(fn ($state) => Obstetrics::format($state)),
                TextColumn::make('babies_count')->label('Bayi')->counts('babies')->alignCenter(),
                TextColumn::make('birth_attendant')->label('Penolong')->toggleable(),
                TextColumn::make('complications')->label('Komplikasi')->limit(25)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('delivery_type')->label('Jenis persalinan')->options(self::TYPES),
                Filter::make('delivered_at')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('delivered_at', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('delivered_at', '<=', $v))),
                Filter::make('today')->label('Hari ini')->query(fn (Builder $query) => $query->whereDate('delivered_at', today())),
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
            'index' => Pages\ListDeliveries::route('/'),
            'create' => Pages\CreateDelivery::route('/create'),
            'view' => Pages\ViewDelivery::route('/{record}'),
            'edit' => Pages\EditDelivery::route('/{record}/edit'),
        ];
    }
}
