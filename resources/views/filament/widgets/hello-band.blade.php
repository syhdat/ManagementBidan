<x-filament-widgets::widget>
    <section class="kia-hello" aria-labelledby="kia-hello-title">
        <x-kms-bands />
        <div class="relative z-[2]">
            <p class="kia-hello-date">{{ now()->translatedFormat('l, d F Y') }} · {{ $practice }}</p>
            <h1 id="kia-hello-title" class="kia-hello-title">{{ $greet }}, {{ $name }}.</h1>
            <p class="kia-hello-text">
                Hari ini ada <strong>{{ $scheduled }} jadwal</strong>
                @if ($waiting) dan <strong>{{ $waiting }} pasien sedang menunggu</strong>@endif.
                @if ($dueSoon) <strong>{{ $dueSoon }} ibu hamil</strong> mendekati HPL dalam 14 hari.@endif
            </p>
            @if ($links->isNotEmpty())
                <nav class="kia-hello-actions" aria-label="Aksi cepat">
                    @foreach ($links as $l)
                        <a href="{{ $l['url'] }}" class="kia-chip">
                            <x-filament::icon :icon="$l['icon']" class="h-4 w-4" />
                            {{ $l['label'] }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>
</x-filament-widgets::widget>
