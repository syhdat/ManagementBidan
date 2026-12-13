<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-information-circle" compact>
        <p class="text-sm text-gray-600 dark:text-gray-300">
            Backup otomatis berjalan setiap hari pada jam yang diatur di Pengaturan (butuh <code>php artisan schedule:work</code> atau cron di server).
            Simpan salinan backup di luar komputer praktik secara berkala.
        </p>
    </x-filament::section>

    <x-filament::section heading="File backup" icon="heroicon-o-circle-stack">
        @php($files = $this->getFiles())
        @if (empty($files))
            <p class="kia-empty">Belum ada file backup.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($files as $f)
                    <li class="flex flex-wrap items-center gap-3 py-2.5">
                        <x-filament::icon icon="heroicon-o-archive-box" class="h-5 w-5 text-gray-400" />
                        <span class="font-medium">{{ $f['name'] }}</span>
                        <span class="text-sm text-gray-500 tabular-nums">{{ number_format($f['size'] / 1024, 0, ',', '.') }} KB · {{ \Illuminate\Support\Carbon::createFromTimestamp($f['time'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}</span>
                        <span class="ms-auto flex gap-2">
                            <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-down-tray" wire:click="download('{{ $f['name'] }}')">Unduh</x-filament::button>
                            <x-filament::button size="sm" color="danger" outlined icon="heroicon-o-trash" wire:click="delete('{{ $f['name'] }}')" wire:confirm="Hapus file backup ini?">Hapus</x-filament::button>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
