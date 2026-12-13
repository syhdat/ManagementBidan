@extends('pdf.layout')
@section('title', 'Invoice '.$t->invoice_number)
@section('content')
    <table style="width:100%">
        <tr>
            <td><p class="doc-title">INVOICE</p><div class="muted">No. {{ $t->invoice_number }}</div></td>
            <td class="right">
                <div>Tanggal: {{ $t->transaction_date->translatedFormat('d F Y') }}</div>
                <div>Status: <span class="badge">{{ $t->payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS' }}</span></div>
            </td>
        </tr>
    </table>
    <div class="box" style="margin-top:10px">
        <table class="kv"><tr><td class="k">Pasien</td><td><strong>{{ $t->patient->name }}</strong> ({{ $t->patient->medical_record_number }})</td></tr>
            <tr><td class="k">Alamat</td><td>{{ $t->patient->address ?? '-' }}</td></tr></table>
    </div>
    <table class="grid">
        <tr><th>#</th><th>Uraian</th><th>Jenis</th><th class="right">Qty</th><th class="right">Harga</th><th class="right">Subtotal</th></tr>
        @foreach ($t->items as $i => $item)
            <tr><td>{{ $i + 1 }}</td><td>{{ $item->description }}</td><td>{{ $item->item_type === 'service' ? 'Pelayanan' : 'Obat' }}</td>
                <td class="right">{{ $item->quantity }}</td><td class="right">{{ \App\Support\Money::idr($item->unit_price) }}</td><td class="right">{{ \App\Support\Money::idr($item->subtotal) }}</td></tr>
        @endforeach
    </table>
    <table style="width:45%;margin-left:55%;margin-top:8px" class="kv">
        <tr><td class="k">Biaya pelayanan</td><td class="right">{{ \App\Support\Money::idr($t->service_total) }}</td></tr>
        <tr><td class="k">Biaya obat</td><td class="right">{{ \App\Support\Money::idr($t->medicine_total) }}</td></tr>
        <tr><td class="k">Diskon</td><td class="right">- {{ \App\Support\Money::idr($t->discount) }}</td></tr>
        <tr><td class="k"><strong>Total</strong></td><td class="right total">{{ \App\Support\Money::idr($t->total) }}</td></tr>
        <tr><td class="k">Dibayar</td><td class="right">{{ \App\Support\Money::idr($t->paid_amount) }}</td></tr>
        <tr><td class="k">Sisa</td><td class="right">{{ \App\Support\Money::idr($t->remaining) }}</td></tr>
    </table>
    <table class="sign"><tr><td></td><td>Petugas,<br><br><br><br>{{ $t->cashier?->name ?? $printedBy }}</td></tr></table>
@endsection
