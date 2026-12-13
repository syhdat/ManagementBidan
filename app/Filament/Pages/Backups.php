<?php

namespace App\Filament\Pages;

use App\Support\Access;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/** Backup database: jalankan manual, unduh, hapus. Otomatis harian lewat scheduler. */
class Backups extends Page
{
    protected string $view = 'filament.pages.backups';

    protected static ?string $slug = 'backup';

    protected static ?string $title = 'Backup Database';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    protected static function disk()
    {
        return Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
    }

    public function getFiles(): array
    {
        $dir = config('backup.backup.name');

        return collect(static::disk()->files($dir))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => ['path' => $f, 'name' => basename($f), 'size' => static::disk()->size($f), 'time' => static::disk()->lastModified($f)])
            ->sortByDesc('time')->values()->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')->label('Backup sekarang')->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()->modalDescription('Membuat salinan database. Proses bisa memakan waktu beberapa detik.')
                ->action(function () {
                    $code = Artisan::call('backup:run', ['--only-db' => true, '--disable-notifications' => true]);
                    activity('sistem')->causedBy(auth()->user())->event('created')->log('Backup database manual');
                    $code === 0
                        ? Notification::make()->success()->title('Backup berhasil dibuat')->send()
                        : Notification::make()->danger()->title('Backup gagal')->body(str(Artisan::output())->limit(300))->persistent()->send();
                }),
        ];
    }

    public function download(string $name)
    {
        abort_unless(static::canAccess(), 403);
        $path = config('backup.backup.name').'/'.basename($name);
        abort_unless(static::disk()->exists($path), 404);
        activity('sistem')->causedBy(auth()->user())->event('updated')->log("Backup diunduh: $name");

        return static::disk()->download($path);
    }

    public function delete(string $name): void
    {
        abort_unless(static::canAccess(), 403);
        static::disk()->delete(config('backup.backup.name').'/'.basename($name));
        activity('sistem')->causedBy(auth()->user())->event('deleted')->log("Backup dihapus: $name");
        Notification::make()->success()->title('Backup dihapus')->send();
    }
}
