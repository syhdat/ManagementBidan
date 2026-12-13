@extends('pdf.layout')
@section('title', 'Kuitansi '.$p->receipt_number)
@section('content')
    <p class="doc-title" style="text-align:center;font-size:15px;letter-spacing:2px">KUITANSI</p>
    <p class="muted" style="text-align:center;margin-top:0">No. {{ $p->receipt_number }}</p>
    <div class="box" style="margin-top:12px">
        <table class="kv" style="width:100%">
            <tr><td class="k">Telah terima dari</td><td><strong>{{ $p->patient->name }}</strong> ({{ $p->patient->medical_record_number }})</td></tr>
            <tr><td class="k">Uang sejumlah</td><td class="total">{{ \App\Support\Money::idr($p->amount) }}</td></tr>
            <tr><td class="k">Untuk pembayaran</td><td>{{ $p->transaction->items->pluck('description')->implode(', ') }} (invoice {{ $p->transaction->invoice_number }})</td></tr>
            <tr><td class="k">Metode</td><td>{{ ucfirst($p->method) }} @if ($p->reference) · Ref. {{ $p->reference }} @endif</td></tr>
            <tr><td class="k">Status tagihan</td><td>{{ $p->transaction->payment_status === 'lunas' ? 'Lunas' : 'Belum lunas, sisa '.\App\Support\Money::idr($p->transaction->remaining) }}</td></tr>
        </table>
    </div>
    <table class="sign">
        <tr><td></td><td>{{ str($settings['practice_address'])->before(',')->toString() ?: '' }} {{ $p->paid_at->translatedFormat('d F Y') }}<br>Penerima,<br><br><br><br>{{ $p->receiver?->name ?? $printedBy }}</td></tr>
    </table>
@endsection
