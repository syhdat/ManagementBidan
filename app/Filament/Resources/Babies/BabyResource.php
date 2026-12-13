<?php

namespace App\Filament\Resources\Babies;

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
use App\Models\Baby;
use Filament\Infolists\Components\IconEntry;

class BabyResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'babies';

    protected static ?string $model = Baby::class;

    protected static ?string $slug = 'bayi';

    protected static ?string $modelLabel = 'bayi';

    protected static ?string $pluralModelLabel = 'Data Bayi';

    protected static string|\UnitEnum|null $navigationGroup = 'Bayi & Anak';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-face-smile';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'identity_number'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas bayi')->icon('heroicon-o-identification')
                ->description('Nomor identitas bayi dibuat otomatis.')
                ->columns(3)->columnSpanFull()->schema([
                    TextInput::make('identity_number')->label('No. identitas bayi')->disabled()->dehydrated(false)->visibleOn(['edit', 'view']),
                    TextInput::make('name')->label('Nama bayi')->required()->maxLength(255),
                    Fields::patient('mother_id', 'Nama ibu', 'mother'),
                    DateTimePicker::make('birth_date')->label('Tanggal & jam lahir')->native(false)->seconds(false)->displayFormat('d M Y H:i')->maxDate(now())->required(),
                    ToggleButtons::make('gender')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])->inline()->required(),
                    Toggle::make('is_active')->label('Aktif dipantau')->default(true)->inline(false),
                ]),
            Section::make('Kondisi lahir')->icon('heroicon-o-scale')->columns(3)->columnSpanFull()->schema([
                TextInput::make('birth_weight')->label('Berat badan lahir')->numeric()->minValue(300)->maxValue(7000)->suffix('gram')
                    ->helperText('< 2500 g: BBLR'),
                TextInput::make('birth_length')->label('Panjang badan lahir')->numeric()->minValue(20)->maxValue(70)->step(0.1)->suffix('cm'),
                TextInput::make('head_circumference')->label('Lingkar kepala')->numeric()->minValue(20)->maxValue(50)->step(0.1)->suffix('cm'),
                Textarea::make('birth_condition')->label('Kondisi saat lahir')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profil bayi')->icon('heroicon-o-face-smile')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('identity_number')->label('No. identitas')->weight('bold')->color('primary')->copyable(),
                TextEntry::make('name')->label('Nama'),
                TextEntry::make('mother.name')->label('Ibu')
                    ->url(fn (Baby $r) => \App\Filament\Resources\Patients\PatientResource::getUrl('view', ['record' => $r->mother_id])),
                TextEntry::make('gender')->label('Jenis kelamin')->formatStateUsing(fn ($state) => $state === 'L' ? 'Laki-laki' : 'Perempuan'),
                TextEntry::make('birth_date')->label('Lahir')->dateTime('d M Y, H:i'),
                TextEntry::make('age_label')->label('Usia sekarang'),
                TextEntry::make('birth_weight')->label('BB lahir')->suffix(' g')
                    ->color(fn ($state) => $state && $state < 2500 ? 'danger' : null)
                    ->helperText(fn ($state) => $state && $state < 2500 ? 'BBLR' : null),
                TextEntry::make('birth_length')->label('PB lahir')->suffix(' cm'),
                TextEntry::make('head_circumference')->label('Lingkar kepala lahir')->suffix(' cm'),
                TextEntry::make('birth_condition')->label('Kondisi lahir')->columnSpan(2)->placeholder('—'),
                IconEntry::make('is_active')->label('Aktif dipantau')->boolean(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('birth_date', 'desc')
            ->columns([
                TextColumn::make('identity_number')->label('No. identitas')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('name')->label('Nama bayi')->searchable()->sortable(),
                TextColumn::make('mother.name')->label('Ibu')->searchable(),
                TextColumn::make('gender')->label('JK')->badge()->color(fn ($state) => $state === 'L' ? 'info' : 'primary'),
                TextColumn::make('birth_date')->label('Lahir')->date('d M Y')->sortable(),
                TextColumn::make('age_label')->label('Usia'),
                TextColumn::make('birth_weight')->label('BB lahir')->suffix(' g')->color(fn ($state) => $state && $state < 2500 ? 'danger' : null),
                TextColumn::make('immunizations_count')->label('Imunisasi')->counts(['immunizations' => fn ($query) => $query->where('status', 'diberikan')])->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('gender')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                Filter::make('under1')->label('Usia < 1 tahun')->query(fn (Builder $query) => $query->where('birth_date', '>=', now()->subYear())),
                Filter::make('lbw')->label('BBLR (< 2500 g)')->query(fn (Builder $query) => $query->where('birth_weight', '<', 2500)),
                TrashedFilter::make()->visible(fn () => auth()->user()?->isSuperAdmin()),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), ActionGroup::make([DeleteAction::make(), RestoreAction::make()])])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\ImmunizationsRelationManager::class, RelationManagers\GrowthRecordsRelationManager::class];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBabies::route('/'),
            'create' => Pages\CreateBaby::route('/create'),
            'view' => Pages\ViewBaby::route('/{record}'),
            'edit' => Pages\EditBaby::route('/{record}/edit'),
        ];
    }
}
