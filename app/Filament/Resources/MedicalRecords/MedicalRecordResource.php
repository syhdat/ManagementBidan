<?php

namespace App\Filament\Resources\MedicalRecords;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\Patient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Rekam medis terintegrasi: tampilan baca-saja atas seluruh pelayanan pasien.
 * Perubahan dilakukan di modul pelayanan masing-masing (tercatat di audit log).
 */
class MedicalRecordResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'medical_records';

    protected static ?string $model = Patient::class;

    protected static ?string $slug = 'rekam-medis';

    protected static ?string $modelLabel = 'rekam medis';

    protected static ?string $pluralModelLabel = 'Rekam Medis';

    protected static string|\UnitEnum|null $navigationGroup = 'Rekam Medis';

    protected static ?string $navigationLabel = 'Rekam Medis';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 1;

    protected static bool $isGloballySearchable = false;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['ancVisits', 'generalExaminations', 'deliveries', 'postnatalVisits', 'familyPlanningVisits'])
                ->withMax('generalExaminations', 'exam_date')->withMax('ancVisits', 'visit_date'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('medical_record_number')->label('No. RM')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('name')->label('Nama pasien')->searchable()->sortable(),
                TextColumn::make('nik')->label('NIK')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('visits')->label('Total pelayanan')
                    ->state(fn ($record) => $record->anc_visits_count + $record->general_examinations_count + $record->deliveries_count + $record->postnatal_visits_count + $record->family_planning_visits_count)
                    ->alignCenter(),
                TextColumn::make('anc_visits_count')->label('ANC')->alignCenter()->toggleable(),
                TextColumn::make('deliveries_count')->label('Persalinan')->alignCenter()->toggleable(),
                TextColumn::make('family_planning_visits_count')->label('KB')->alignCenter()->toggleable(),
                TextColumn::make('last')->label('Kunjungan terakhir')
                    ->state(fn ($record) => collect([$record->general_examinations_max_exam_date, $record->anc_visits_max_visit_date])->filter()->max())
                    ->date('d M Y')->placeholder('—'),
            ])
            ->filters([
                Filter::make('has_records')->label('Punya riwayat pelayanan')->default()
                    ->query(fn (Builder $query) => $query->where(fn ($query) => $query->has('ancVisits')->orHas('generalExaminations')->orHas('deliveries')->orHas('postnatalVisits')->orHas('familyPlanningVisits'))),
            ])
            ->recordActions([
                ViewAction::make()->label('Buka rekam medis'),
                Action::make('print')->label('Cetak')->icon('heroicon-o-printer')->color('gray')
                    ->url(fn (Patient $r) => route('print.medical-record', $r), shouldOpenInNewTab: true),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMedicalRecords::route('/'),
            'view' => Pages\ViewMedicalRecord::route('/{record}'),
        ];
    }
}
