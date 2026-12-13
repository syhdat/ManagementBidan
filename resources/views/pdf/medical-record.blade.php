@extends('pdf.layout')
@section('title', 'Rekam Medis '.$patient->medical_record_number)
@section('content')
    <p class="doc-title">REKAM MEDIS PASIEN</p>
    <p class="muted" style="margin:0 0 10px">Dokumen rahasia. Hanya untuk keperluan pelayanan kesehatan.</p>

    <div class="box">
        <table class="kv" style="width:100%">
            <tr><td class="k">No. rekam medis</td><td><strong>{{ $patient->medical_record_number }}</strong></td><td class="k">NIK</td><td>{{ $patient->nik ?? '-' }}</td></tr>
            <tr><td class="k">Nama</td><td>{{ $patient->name }}</td><td class="k">Tempat, tgl lahir</td><td>{{ $patient->birth_place }}{{ $patient->birth_date ? ', '.$patient->birth_date->translatedFormat('d F Y') : '' }} {{ $patient->age !== null ? "({$patient->age} th)" : '' }}</td></tr>
            <tr><td class="k">Gol. darah</td><td>{{ $patient->blood_type }}</td><td class="k">Pekerjaan</td><td>{{ $patient->occupation ?? '-' }}</td></tr>
            <tr><td class="k">Alamat</td><td>{{ $patient->address ?? '-' }}</td><td class="k">Telepon</td><td>{{ $patient->phone ?? '-' }}</td></tr>
            <tr><td class="k">Suami/keluarga</td><td>{{ $patient->family_name ?? '-' }}</td><td class="k">Kontak darurat</td><td>{{ $patient->emergency_contact_name ?? '-' }} {{ $patient->emergency_contact_phone }}</td></tr>
        </table>
    </div>

    @if ($pregnancies->isNotEmpty())
        <p class="doc-title" style="font-size:11px;margin-top:12px">Riwayat kehamilan</p>
        <table class="grid">
            <tr><th>G/P/A</th><th>HPHT</th><th>HPL</th><th>Status</th><th>Risiko</th></tr>
            @foreach ($pregnancies as $p)
                <tr><td>G{{ $p->gravida }}P{{ $p->para }}A{{ $p->abortus }}</td><td>{{ $p->lmp_date->translatedFormat('d/m/Y') }}</td><td>{{ $p->edd_date->translatedFormat('d/m/Y') }}</td><td>{{ ucfirst($p->status) }}</td><td>{{ str($p->risk_level)->replace('_', ' ') }}</td></tr>
            @endforeach
        </table>
    @endif

    <p class="doc-title" style="font-size:11px;margin-top:14px">Riwayat pelayanan ({{ $items->count() }})</p>
    @forelse ($items as $item)
        <div class="box">
            <span class="badge">{{ $item['label'] }}</span>
            <strong>{{ $item['date']->translatedFormat('d F Y') }}</strong> · {{ $item['title'] }}
            @if ($item['by']) <span class="muted">· {{ $item['by'] }}</span> @endif
            @if ($item['fields'])
                <table class="kv" style="margin-top:4px">
                    @foreach ($item['fields'] as $k => $v)
                        <tr><td class="k">{{ $k }}</td><td>{{ $v }}</td></tr>
                    @endforeach
                </table>
            @endif
        </div>
    @empty
        <p class="muted">Belum ada riwayat pelayanan.</p>
    @endforelse
@endsection
