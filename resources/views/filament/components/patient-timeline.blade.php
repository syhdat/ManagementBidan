@php
    $patient = $getRecord();
    $items = \App\Services\MedicalHistory::for($patient)->take(30);
@endphp

@if ($items->isEmpty())
    <p class="kia-empty">Belum ada riwayat pelayanan untuk pasien ini.</p>
@else
    <ol class="kia-timeline">
        @foreach ($items as $item)
            <li class="kia-tl-item" style="--tl: {{ $item['color'] }}">
                <div class="kia-tl-meta">
                    <span class="kia-tl-type">{{ $item['label'] }}</span>
                    <time datetime="{{ $item['date']->toDateString() }}">{{ $item['date']->translatedFormat('d M Y') }}</time>
                    @if ($item['by'])
                        <span>· {{ $item['by'] }}</span>
                    @endif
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
