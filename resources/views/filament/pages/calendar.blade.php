<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-1">
            <x-filament::icon-button icon="heroicon-o-chevron-left" wire:click="shift(-1)" label="Bulan sebelumnya" color="gray" />
            <h2 class="min-w-40 text-center text-lg font-bold tracking-tight">{{ $monthLabel }}</h2>
            <x-filament::icon-button icon="heroicon-o-chevron-right" wire:click="shift(1)" label="Bulan berikutnya" color="gray" />
        </div>
        <x-filament::button color="gray" size="sm" wire:click="today">Bulan ini</x-filament::button>

        <div class="ms-auto flex items-center gap-2">
            <label for="cal-layer" class="text-sm font-medium text-gray-600 dark:text-gray-300">Tampilkan</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="cal-layer" wire:model.live="layer">
                    <option value="all">Semua jadwal</option>
                    <option value="appointment">Appointment</option>
                    <option value="imunisasi">Jadwal imunisasi</option>
                    <option value="kb">Kontrol KB</option>
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </div>

    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $total }} jadwal bulan ini. Klik jadwal untuk membuka atau mengubahnya.</p>

    <div class="kia-cal" role="grid" aria-label="Kalender {{ $monthLabel }}" wire:loading.class="opacity-60">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)
            <div class="kia-cal-head" role="columnheader">{{ $d }}</div>
        @endforeach
        @foreach ($days as $day)
            <div @class(['kia-cal-day', 'is-out' => $day['out'], 'is-today' => $day['date']->isToday()]) role="gridcell">
                <span class="kia-cal-num" aria-label="{{ $day['date']->translatedFormat('l, d F Y') }}">{{ $day['date']->day }}</span>
                <span class="text-xs font-semibold text-gray-500 md:hidden">{{ $day['date']->translatedFormat('l') }}</span>
                @foreach ($day['events']->take(4) as $ev)
                    <a href="{{ $ev['url'] }}" class="kia-cal-ev {{ $ev['class'] }}" title="{{ $ev['label'] }} · {{ $ev['title'] }}">{{ $ev['label'] }}</a>
                @endforeach
                @if ($day['events']->count() > 4)
                    <span class="text-[0.7rem] font-semibold text-gray-500">+{{ $day['events']->count() - 4 }} lainnya</span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap gap-4 text-xs text-gray-600 dark:text-gray-400" aria-label="Keterangan warna">
        <span class="flex items-center gap-1.5"><i class="inline-block h-3 w-1 rounded" style="background:#be185d"></i> Terjadwal</span>
        <span class="flex items-center gap-1.5"><i class="inline-block h-3 w-1 rounded" style="background:#b7791f"></i> Menunggu / imunisasi</span>
        <span class="flex items-center gap-1.5"><i class="inline-block h-3 w-1 rounded" style="background:#0284c7"></i> Diperiksa / kontrol KB</span>
        <span class="flex items-center gap-1.5"><i class="inline-block h-3 w-1 rounded" style="background:#2f855a"></i> Selesai</span>
        <span class="flex items-center gap-1.5"><i class="inline-block h-3 w-1 rounded" style="background:#9ca3af"></i> Dibatalkan</span>
    </div>
</x-filament-panels::page>
