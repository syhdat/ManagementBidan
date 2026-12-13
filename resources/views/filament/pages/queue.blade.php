<x-filament-panels::page>
    @php($stats = $this->getStats())
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4" wire:poll.15s>
        @foreach ($stats as $label => $value)
            <div class="kia-alert-card">
                <span class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ $label }}</span>
                <span class="text-3xl font-bold tracking-tight tabular-nums">{{ $value }}</span>
            </div>
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>
