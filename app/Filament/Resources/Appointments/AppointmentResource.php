<?php

namespace App\Filament\Resources\Appointments;

use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Support\Fields;
use App\Models\Appointment;
use App\Models\Baby;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppointmentResource extends Resource
{
    use HasModuleAccess;

    protected static string $module = 'appointments';

    protected static ?string $model = Appointment::class;

    protected static ?string $slug = 'appointment';

    protected static ?string $modelLabel = 'jadwal';

    protected static ?string $pluralModelLabel = 'Appointment';

    protected static string|\UnitEnum|null $navigationGroup = 'Jadwal & Antrean';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Jadwal pemeriksaan')->icon('heroicon-o-calendar-days')->columns(2)->columnSpanFull()->schema([
                Fields::patient()->live(),
                Select::make('service_category_id')->label('Jenis pelayanan')->relationship('serviceCategory', 'name')->preload()->required()->live(),
                Select::make('baby_id')->label('Bayi (untuk imunisasi/pemeriksaan bayi)')
                    ->options(fn (Get $get) => Baby::where('mother_id', $get('patient_id'))->pluck('name', 'id'))
                    ->visible(fn (Get $get) => in_array(optional(\App\Models\ServiceCategory::find($get('service_category_id')))->code, ['BAYI'])),
                DateTimePicker::make('scheduled_at')->label('Tanggal & jam')->native(false)->seconds(false)->displayFormat('d M Y H:i')
                    ->minutesStep(15)->default(now()->addHour()->startOfHour())->required()
                    ->minDate(fn (string $operation) => $operation === 'create' ? today() : null),
                Fields::midwife(),
                Select::make('status')->options(Appointment::STATUSES)->default('scheduled')->required()->visibleOn('edit'),
                TextInput::make('queue_number')->label('No. antrean')->numeric()->disabled()->visibleOn('edit'),
                Textarea::make('notes')->label('Catatan / keperluan')->rows(2)->columnSpanFull(),
                Textarea::make('cancel_reason')->label('Alasan pembatalan')->rows(1)->columnSpanFull()
                    ->visible(fn (Get $get) => $get('status') === 'cancelled'),
            ]),
        ]);
    }

    /** Aksi alur antrean: Hadir → Periksa → Selesai, atau Batal. */
    public static function flowActions(): array
    {
        return [
            Action::make('checkIn')->label('Hadir')->icon('heroicon-o-arrow-right-end-on-rectangle')->color('warning')
                ->visible(fn (Appointment $r) => $r->status === 'scheduled' && $r->scheduled_at->isToday() && static::canEdit($r))
                ->action(function (Appointment $r) {
                    $r->checkIn();
                    \Filament\Notifications\Notification::make()->success()->title("Masuk antrean nomor {$r->queue_number}")->send();
                }),
            Action::make('start')->label('Periksa')->icon('heroicon-o-play')->color('info')
                ->visible(fn (Appointment $r) => $r->status === 'waiting' && static::canEdit($r))
                ->action(fn (Appointment $r) => $r->update(['status' => 'in_progress'])),
            Action::make('complete')->label('Selesai')->icon('heroicon-o-check')->color('success')
                ->visible(fn (Appointment $r) => $r->status === 'in_progress' && static::canEdit($r))
                ->action(fn (Appointment $r) => $r->update(['status' => 'completed'])),
            Action::make('cancel')->label('Batalkan')->icon('heroicon-o-x-mark')->color('danger')
                ->visible(fn (Appointment $r) => in_array($r->status, ['scheduled', 'waiting']) && static::canEdit($r))
                ->schema([TextInput::make('cancel_reason')->label('Alasan')->required()])
                ->action(fn (Appointment $r, array $data) => $r->update(['status' => 'cancelled', 'cancel_reason' => $data['cancel_reason']])),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('scheduled_at')
            ->columns([
                TextColumn::make('scheduled_at')->label('Waktu')->dateTime('d M Y · H:i')->sortable()
                    ->description(fn (Appointment $r) => $r->scheduled_at->diffForHumans()),
                TextColumn::make('queue_number')->label('Antrean')->placeholder('—')->alignCenter()->weight('bold'),
                Fields::patientColumn(),
                TextColumn::make('serviceCategory.name')->label('Pelayanan')->badge()->color('gray'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Appointment::STATUSES[$state])
                    ->color(fn ($state) => Appointment::STATUS_COLORS[$state]),
                TextColumn::make('midwife.name')->label('Bidan')->toggleable(),
                TextColumn::make('notes')->label('Catatan')->limit(25)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(Appointment::STATUSES)->multiple(),
                SelectFilter::make('service_category_id')->label('Pelayanan')->relationship('serviceCategory', 'name'),
                Filter::make('upcoming')->label('Mulai hari ini')->default()->query(fn (Builder $query) => $query->where('scheduled_at', '>=', today())),
            ])
            ->recordActions([...static::flowActions(), ActionGroup::make([EditAction::make()])])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppointments::route('/'),
            'create' => Pages\CreateAppointment::route('/create'),
            'edit' => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }
}
