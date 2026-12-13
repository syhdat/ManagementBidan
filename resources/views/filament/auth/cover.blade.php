@php($s = \App\Support\Settings::all())
<aside class="kia-cover" aria-label="Tentang praktik">
    <div class="kia-cover-top">
        <span class="kia-cover-mark">
            @if ($s['practice_logo'])
                <img src="{{ \Illuminate\Support\Facades\Storage::url($s['practice_logo']) }}" alt="" width="28" height="28" style="border-radius:8px">
            @else
                <x-filament::icon icon="heroicon-o-heart" class="h-5 w-5" />
            @endif
        </span>
        <span>{{ config('app.name') }}</span>
    </div>

    <div>
        <p class="kia-cover-title">Catatan ibu &amp; anak, rapi dalam satu buku.</p>
        <p class="kia-cover-lede">Pasien, kunjungan ANC, persalinan, imunisasi sampai kuitansi. Semua tercatat dan bisa ditelusuri kembali.</p>
    </div>

    <div class="kia-cover-foot">
        @if ($s['practice_address'])
            <div>{{ $s['practice_address'] }}</div>
        @endif
        @if ($s['practice_phone'])
            <div>Telp. {{ $s['practice_phone'] }}</div>
        @endif
    </div>

    <x-kms-bands />
</aside>
