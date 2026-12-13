<x-filament-widgets::widget>
    <section aria-labelledby="kia-alerts-title">
        <h2 id="kia-alerts-title" class="mb-3 text-base font-semibold tracking-tight">Notifikasi</h2>
        <div class="kia-alerts">
            @foreach ($cards as $card)
                @php
                    $tone = ['info' => ['#0369a1', '#e0f2fe'], 'warning' => ['#92400e', '#fef3c7'], 'danger' => ['#b91c1c', '#fee2e2']][$card['tone']];
                @endphp
                <article class="kia-alert-card">
                    <header class="kia-alert-head">
                        <x-filament::icon :icon="$card['icon']" class="h-5 w-5" style="color: {{ $tone[0] }}" />
                        <span>{{ $card['title'] }}</span>
                        <span class="kia-alert-count" style="color: {{ $tone[0] }}; background: {{ $tone[1] }}" aria-label="{{ $card['rows']->count() }} item">{{ $card['rows']->count() }}</span>
                    </header>
                    <p class="text-xs text-gray-600 dark:text-gray-400">{{ $card['hint'] }}</p>
                    <div class="kia-alert-list">
                        @forelse ($card['rows']->take(6) as $row)
                            <a href="{{ $row['url'] }}" class="kia-alert-row">
                                <span class="who">{{ $row['who'] }}</span>
                                <span class="when">{{ $row['when'] }}</span>
                            </a>
                        @empty
                            <p class="kia-empty">{{ $card['empty'] }}</p>
                        @endforelse
                        @if ($card['rows']->count() > 6)
                            <span class="pt-1 text-xs font-semibold text-gray-600 dark:text-gray-400">+{{ $card['rows']->count() - 6 }} lainnya</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</x-filament-widgets::widget>
