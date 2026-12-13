<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Concerns\HasModuleAccess;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/** Audit log aktivitas pengguna: baca-saja, tidak bisa diubah/dihapus dari aplikasi. */
class ActivityLogResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'audit';

    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'audit-log';

    protected static ?string $modelLabel = 'aktivitas';

    protected static ?string $pluralModelLabel = 'Audit Log';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected static ?int $navigationSort = 5;

    public const EVENTS = ['created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus', 'restored' => 'Dipulihkan', 'printed' => 'Dicetak'];

    public const LOGS = ['pasien' => 'Pasien', 'rekam_medis' => 'Rekam medis', 'jadwal' => 'Jadwal', 'obat' => 'Obat', 'keuangan' => 'Keuangan', 'pengguna' => 'Pengguna', 'sistem' => 'Sistem'];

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

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail aktivitas')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s'),
                TextEntry::make('causer.name')->label('Pengguna')->placeholder('Sistem'),
                TextEntry::make('event')->label('Aksi')->badge()->formatStateUsing(fn ($state) => self::EVENTS[$state] ?? $state),
                TextEntry::make('log_name')->label('Modul')->formatStateUsing(fn ($state) => self::LOGS[$state] ?? $state),
                TextEntry::make('subject_type')->label('Data')->formatStateUsing(fn ($state, $record) => class_basename($state).' #'.$record->subject_id),
                TextEntry::make('description')->label('Deskripsi'),
                KeyValueEntry::make('properties.old')->label('Nilai lama')->columnSpanFull()
                    ->state(fn ($record) => collect($record->properties['old'] ?? [])->map(fn ($v) => is_scalar($v) || is_null($v) ? (string) $v : json_encode($v))->all()),
                KeyValueEntry::make('properties.attributes')->label('Nilai baru')->columnSpanFull()
                    ->state(fn ($record) => collect($record->properties['attributes'] ?? [])->map(fn ($v) => is_scalar($v) || is_null($v) ? (string) $v : json_encode($v))->all()),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('causer'))
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('causer.name')->label('Pengguna')->placeholder('Sistem')->searchable(),
                TextColumn::make('event')->label('Aksi')->badge()
                    ->formatStateUsing(fn ($state) => self::EVENTS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'created' => 'success', 'updated' => 'info', 'deleted' => 'danger', default => 'gray' }),
                TextColumn::make('log_name')->label('Modul')->formatStateUsing(fn ($state) => self::LOGS[$state] ?? $state),
                TextColumn::make('subject_type')->label('Data')->formatStateUsing(fn ($state, $record) => class_basename($state).' #'.$record->subject_id),
                TextColumn::make('changes_count')->label('Field berubah')
                    ->state(fn ($record) => count($record->properties['attributes'] ?? [])),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Modul')->options(self::LOGS),
                SelectFilter::make('event')->label('Aksi')->options(self::EVENTS),
                SelectFilter::make('causer_id')->label('Pengguna')->options(fn () => \App\Models\User::pluck('name', 'id')),
                Filter::make('period')->label('Periode')->schema([
                    DatePicker::make('from')->label('Dari')->native(false),
                    DatePicker::make('until')->label('Sampai')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
            ])
            ->recordActions([ViewAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
            'view' => Pages\ViewActivityLog::route('/{record}'),
        ];
    }
}
