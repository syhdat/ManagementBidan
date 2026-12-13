@extends('pdf.layout')
@section('title', $report['title'])
@section('content')
    <p class="doc-title">{{ strtoupper($report['title']) }}</p>
    <p class="muted" style="margin:0 0 8px">Periode: {{ $report['period'] }} @if ($report['service']) · Pelayanan: {{ $report['service'] }} @endif</p>

    <table class="kv" style="margin-bottom:6px">
        @foreach ($report['summary'] as $k => $v)
            <tr><td class="k">{{ $k }}</td><td><strong>{{ $v }}</strong></td></tr>
        @endforeach
    </table>

    <table class="grid">
        <thead><tr><th>No</th>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($report['rows'] as $i => $row)
                <tr><td>{{ $i + 1 }}</td>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) + 1 }}" class="muted" style="text-align:center;padding:14px">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="sign"><tr><td></td><td>Mengetahui,<br><br><br><br>{{ $settings['midwife_name'] ?: $printedBy }}</td></tr></table>
@endsection
