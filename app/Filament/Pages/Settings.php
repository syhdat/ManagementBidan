<?php

namespace App\Filament\Pages;

use App\Support\Access;
use App\Support\NumberGenerator;
use App\Support\Settings as AppSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/** Pengaturan sistem (SRS bagian 11): profil praktik, data bidan, penomoran, backup. */
class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static ?string $slug = 'pengaturan';

    protected static ?string $title = 'Pengaturan Praktik';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Access::can('settings');
    }

    public function mount(): void
    {
        $this->form->fill(AppSettings::all());
    }

    public function form(Schema $schema): Schema
    {
        $preview = fn (string $f, string $p, string $d) => fn (Get $get) => 'Contoh: '.NumberGenerator::preview($get($f) ?: '{PREFIX}-{SEQ}', $get($p) ?: '', (int) ($get($d) ?: 4));

        return $schema->statePath('data')->components([
            Tabs::make('settings')->persistTabInQueryString()->tabs([
                Tab::make('Profil praktik')->icon('heroicon-o-building-storefront')->columns(2)->schema([
                    TextInput::make('practice_name')->label('Nama praktik')->required()->maxLength(120),
                    TextInput::make('practice_phone')->label('Nomor telepon')->tel()->maxLength(30),
                    Textarea::make('practice_address')->label('Alamat praktik')->rows(2)->columnSpanFull(),
                    TextInput::make('practice_email')->label('Email')->email(),
                    FileUpload::make('practice_logo')->label('Logo praktik')->image()->disk('public')->directory('logo')
                        ->imageEditor()->maxSize(1024)->helperText('PNG/JPG persegi, maks. 1 MB.'),
                ]),
                Tab::make('Data bidan')->icon('heroicon-o-identification')->columns(3)->schema([
                    TextInput::make('midwife_name')->label('Nama bidan penanggung jawab')->maxLength(120),
                    TextInput::make('midwife_str')->label('Nomor STR')->maxLength(50),
                    TextInput::make('midwife_sip')->label('Nomor SIPB')->maxLength(50),
                ]),
                Tab::make('Penomoran')->icon('heroicon-o-hashtag')->schema([
                    Section::make('Nomor rekam medis')->columns(3)
                        ->description('Token: {PREFIX} {YYYY} {YY} {MM} {DD} {SEQ}. Nomor yang sudah terbit tidak berubah.')
                        ->schema([
                            TextInput::make('mrn_prefix')->label('Prefix')->required()->maxLength(10)->alphaDash(),
                            TextInput::make('mrn_format')->label('Format')->required()->rule('regex:/\{SEQ\}/')
                                ->validationMessages(['regex' => 'Format wajib memuat {SEQ}.'])
                                ->live(onBlur: true)->helperText($preview('mrn_format', 'mrn_prefix', 'mrn_digits')),
                            TextInput::make('mrn_digits')->label('Digit urut')->numeric()->minValue(3)->maxValue(8)->required(),
                        ]),
                    Section::make('Nomor transaksi (invoice)')->columns(3)->schema([
                        TextInput::make('invoice_prefix')->label('Prefix')->required()->maxLength(10)->alphaDash(),
                        TextInput::make('invoice_format')->label('Format')->required()->rule('regex:/\{SEQ\}/')
                            ->validationMessages(['regex' => 'Format wajib memuat {SEQ}.'])
                            ->live(onBlur: true)->helperText($preview('invoice_format', 'invoice_prefix', 'invoice_digits')),
                        TextInput::make('invoice_digits')->label('Digit urut')->numeric()->minValue(3)->maxValue(8)->required(),
                        TextInput::make('receipt_prefix')->label('Prefix kuitansi')->required()->maxLength(10)->alphaDash(),
                        TextInput::make('baby_prefix')->label('Prefix identitas bayi')->required()->maxLength(10)->alphaDash(),
                    ]),
                ]),
                Tab::make('Pengingat & backup')->icon('heroicon-o-bell')->columns(2)->schema([
                    TextInput::make('reminder_days')->label('Tampilkan pengingat kontrol (hari ke depan)')->numeric()->minValue(1)->maxValue(30)->required(),
                    Toggle::make('backup_enabled')->label('Backup database otomatis harian')->inline(false),
                    TimePicker::make('backup_time')->label('Jam backup')->seconds(false)->native(false),
                    TextInput::make('backup_keep_days')->label('Simpan backup selama (hari)')->numeric()->minValue(1)->maxValue(365),
                ]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label('Simpan pengaturan')->icon('heroicon-o-check')
                ->visible(Access::can('settings', 'update'))
                ->action('save'),
        ];
    }

    public function save(): void
    {
        abort_unless(Access::can('settings', 'update'), 403);
        $data = $this->form->getState();
        $before = AppSettings::all();
        AppSettings::set($data);

        activity('sistem')->causedBy(auth()->user())->event('updated')
            ->withProperties(['old' => array_intersect_key($before, $data), 'attributes' => $data])
            ->log('Pengaturan praktik diubah');

        Notification::make()->success()->title('Pengaturan tersimpan')->send();
    }
}
