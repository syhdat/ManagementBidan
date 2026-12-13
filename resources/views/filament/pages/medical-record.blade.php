<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-filament::section icon="heroicon-o-funnel" heading="Saring riwayat" compact>
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium text-gray-700 dark:text-gray-300">Jenis pelayanan</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="type">
                                <option value="">Semua pelayanan</option>
                                @foreach ($types as $key => [$label])
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium text-gray-700 dark:text-gray-300">Dari tanggal</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="date" wire:model.live="from" />
                        </x-filament::input.wrapper>
                    </label>
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium text-gray-700 dark:text-gray-300">Sampai tanggal</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="date" wire:model.live="until" />
                        </x-filament::input.wrapper>
                    </label>
                </div>
            </x-filament::section>

            <x-filament::section icon="heroicon-o-clock" :heading="'Riwayat pemeriksaan ('.$items->count().')'" description="Urut berdasarkan tanggal, terbaru di atas.">
                @if ($items->isEmpty())
                    <p class="kia-empty">Tidak ada riwayat yang cocok dengan saringan.</p>
                @else
                    <ol class="kia-timeline">
                        @foreach ($items as $item)
                            <li class="kia-tl-item" style="--tl: {{ $item['color'] }}">
                                <div class="kia-tl-meta">
                                    <span class="kia-tl-type">{{ $item['label'] }}</span>
                                    <time datetime="{{ $item['date']->toDateString() }}">{{ $item['date']->translatedFormat('l, d M Y') }}</time>
                                    @if ($item['by']) <span>· {{ $item['by'] }}</span> @endif
                                    @if ($item['url'])
                                        <a href="{{ $item['url'] }}" class="ms-auto font-semibold text-primary-600 underline-offset-2 hover:underline dark:text-primary-400">Buka</a>
                                    @endif
                                </div>
                                <div class="kia-tl-title">{{ $item['title'] }}</div>
                                @if ($item['fields'])
                                    <dl class="kia-tl-body grid gap-x-4 gap-y-0.5 sm:grid-cols-[9rem_1fr]">
                                        @foreach ($item['fields'] as $k => $v)
                                            <dt class="font-semibold text-gray-700 dark:text-gray-300">{{ $k }}</dt>
                                            <dd>{{ $v }}</dd>
                                        @endforeach
                                    </dl>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-filament::section>
        </div>

        <div class="space-y-6">
            <x-filament::section icon="heroicon-o-heart" heading="Riwayat kehamilan" compact>
                @forelse ($pregnancies as $p)
                    <div class="kia-alert-row">
                        <span class="who">G{{ $p->gravida }}P{{ $p->para }}A{{ $p->abortus }} · {{ ucfirst($p->status) }}</span>
                        <span class="when">HPL {{ $p->edd_date?->translatedFormat('d M Y') }}</span>
                    </div>
                @empty
                    <p class="kia-empty">Belum ada data kehamilan.</p>
                @endforelse
            </x-filament::section>

            <x-filament::section icon="heroicon-o-beaker" heading="Riwayat pemberian obat" compact>
                @forelse ($medicines->take(15) as $m)
                    <div class="kia-alert-row">
                        <span class="who">{{ $m->medicine?->name }} · {{ $m->quantity }} {{ $m->medicine?->unit }}</span>
                        <span class="when">{{ $m->transaction_date->translatedFormat('d M Y') }}</span>
                    </div>
                @empty
                    <p class="kia-empty">Belum ada obat yang tercatat.</p>
                @endforelse
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
