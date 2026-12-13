<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter laporan" compact>
        {{ $this->form }}
    </x-filament::section>

    @if ($report)
        <x-filament::section :heading="$report['title']" :description="$report['period'].($report['service'] ? ' · '.$report['service'] : '')" icon="heroicon-o-document-chart-bar">
            <div wire:loading.class="opacity-50" class="transition-opacity">
                <dl class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($report['summary'] as $label => $value)
                        <div class="kia-alert-card">
                            <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ $label }}</dt>
                            <dd class="text-xl font-bold tracking-tight tabular-nums">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="overflow-x-auto rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                    <table class="w-full min-w-max text-sm">
                        <caption class="sr-only">{{ $report['title'] }}, {{ $report['period'] }}</caption>
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th scope="col" class="px-3 py-2 text-start text-xs font-semibold text-gray-600 dark:text-gray-300">#</th>
                                @foreach ($report['columns'] as $col)
                                    <th scope="col" class="px-3 py-2 text-start text-xs font-semibold text-gray-600 dark:text-gray-300">{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @forelse (array_slice($report['rows'], 0, 200) as $i => $row)
                                <tr class="hover:bg-primary-50/40 dark:hover:bg-white/5">
                                    <td class="px-3 py-2 tabular-nums text-gray-500">{{ $i + 1 }}</td>
                                    @foreach ($row as $cell)
                                        <td class="px-3 py-2 tabular-nums">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($report['columns']) + 1 }}" class="px-3 py-8 text-center text-gray-500">Tidak ada data pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (count($report['rows']) > 200)
                    <p class="mt-2 text-xs text-gray-500">Pratinjau menampilkan 200 baris pertama dari {{ count($report['rows']) }}. Export PDF/Excel memuat semua baris.</p>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
