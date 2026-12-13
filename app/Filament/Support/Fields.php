<?php

namespace App\Filament\Support;

use App\Models\Medicine;
use App\Models\Patient;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Komponen form/tabel yang dipakai berulang di banyak modul pelayanan.
 */
class Fields
{
    public static function patient(string $name = 'patient_id', string $label = 'Pasien', ?string $relationship = 'patient'): Select
    {
        return Select::make($name)
            ->label($label)
            ->relationship($relationship, 'name', fn (Builder $query) => $query->where('is_active', true))
            ->getOptionLabelFromRecordUsing(fn (Patient $r) => $r->label)
            ->searchable(['name', 'medical_record_number', 'nik', 'phone'])
            ->searchPrompt('Ketik nama, no. RM, NIK atau telepon')
            ->default(fn () => request()->integer('patient') ?: null)
            ->required();
    }

    public static function midwife(string $name = 'midwife_id', string $label = 'Bidan pemeriksa'): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(fn () => User::role('Bidan')->where('is_active', true)->pluck('name', 'id')
                ->union(auth()->check() ? [auth()->id() => auth()->user()->name] : []))
            ->default(fn () => auth()->id())
            ->searchable();
    }

    public static function bloodPressure(): Grid
    {
        return Grid::make(2)->schema([
            TextInput::make('systolic')->label('Sistolik')->numeric()->minValue(50)->maxValue(260)->suffix('mmHg'),
            TextInput::make('diastolic')->label('Diastolik')->numeric()->minValue(30)->maxValue(180)->suffix('mmHg'),
        ]);
    }

    public static function soap(bool $withNotes = true): array
    {
        return array_values(array_filter([
            Textarea::make('complaint')->label('Keluhan pasien')->rows(2),
            Textarea::make('examination_result')->label('Hasil pemeriksaan')->rows(2),
            Textarea::make('diagnosis')->label('Diagnosis')->rows(2),
            Textarea::make('action')->label('Tindakan')->rows(2),
            $withNotes ? Textarea::make('midwife_notes')->label('Catatan bidan')->rows(2) : null,
        ]));
    }

    /** Obat yang diberikan: tiap baris memotong stok otomatis (lihat MedicineUsage). */
    public static function medicineUsages(): Section
    {
        return Section::make('Obat yang diberikan')
            ->description('Stok obat berkurang otomatis saat disimpan.')
            ->icon('heroicon-o-beaker')
            ->collapsible()
            ->schema([
                Repeater::make('medicineUsages')
                    ->hiddenLabel()
                    ->relationship()
                    ->defaultItems(0)
                    ->addActionLabel('Tambah obat')
                    ->columns(6)
                    ->schema([
                        Select::make('medicine_id')
                            ->label('Obat')
                            ->options(fn () => Medicine::where('is_active', true)->orderBy('name')->get()->pluck('label', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->columnSpan(3),
                        TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()->minValue(1)->default(1)->required()
                            ->rules([
                                fn ($get, ?Model $record) => function (string $attribute, $value, $fail) use ($get, $record) {
                                    $med = Medicine::find($get('medicine_id'));
                                    $available = ($med?->stock ?? 0) + (int) ($record?->quantity ?? 0);
                                    if ($med && $value > $available) {
                                        $fail("Stok {$med->name} hanya {$available} {$med->unit}.");
                                    }
                                },
                            ])
                            ->columnSpan(1),
                        TextInput::make('dosage')->label('Aturan pakai')->placeholder('3 x 1 sesudah makan')->columnSpan(2),
                    ]),
            ]);
    }

    public static function nextVisit(string $name = 'next_visit_date', string $label = 'Jadwal kunjungan berikutnya'): DatePicker
    {
        return DatePicker::make($name)->label($label)->native(false)->displayFormat('d M Y')->minDate(today())
            ->helperText('Muncul sebagai pengingat di dashboard.');
    }

    public static function patientColumn(string $rel = 'patient'): TextColumn
    {
        return TextColumn::make("$rel.name")
            ->label('Pasien')
            ->description(fn ($record) => data_get($record, "$rel.medical_record_number"))
            ->searchable(['name', 'medical_record_number'])
            ->sortable();
    }

    public static function moneyColumn(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)->label($label)->formatStateUsing(fn ($state) => Money::idr($state))->alignEnd()->sortable();
    }

    public static function bpColumn(): TextColumn
    {
        return TextColumn::make('systolic')->label('TD')
            ->formatStateUsing(fn ($record) => $record->systolic ? "{$record->systolic}/{$record->diastolic}" : '—')
            ->color(fn ($record) => ($record->systolic >= 140 || $record->diastolic >= 90) ? 'danger' : null)
            ->tooltip(fn ($record) => ($record->systolic >= 140 || $record->diastolic >= 90) ? 'Tekanan darah tinggi, perlu perhatian' : null);
    }

    public static function medicalRecordAction(string $rel = 'patient'): Action
    {
        return Action::make('rekamMedis')
            ->label('Rekam medis')
            ->icon('heroicon-o-document-text')
            ->color('gray')
            ->url(fn ($record) => \App\Filament\Resources\MedicalRecords\MedicalRecordResource::getUrl('view', ['record' => data_get($record, "{$rel}_id") ?? data_get($record, 'mother_id')]))
            ->visible(fn () => \App\Support\Access::can('medical_records'));
    }
}
