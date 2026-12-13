<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { margin: 22mm 16mm 18mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #24161c; line-height: 1.45; margin: 0; }
        .kop { border-bottom: 2px solid #be185d; padding-bottom: 8px; margin-bottom: 14px; }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop .name { font-size: 15px; font-weight: bold; color: #8a1043; }
        .kop .meta { color: #6e5b63; font-size: 9px; }
        .doc-title { font-size: 13px; font-weight: bold; margin: 0 0 2px; letter-spacing: -0.2px; }
        .muted { color: #6e5b63; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.grid th { background: #fbf1f5; color: #5e0a2d; font-size: 9px; text-align: left; padding: 5px 6px; border-bottom: 1px solid #ebdde2; }
        table.grid td { padding: 4px 6px; border-bottom: 1px solid #f1e8eb; vertical-align: top; }
        table.kv td { padding: 2px 6px 2px 0; vertical-align: top; }
        table.kv td.k { color: #6e5b63; width: 120px; }
        .right { text-align: right; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 8px; background: #fbf1f5; color: #8a1043; font-size: 8.5px; font-weight: bold; }
        .box { border: 1px solid #ebdde2; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; page-break-inside: avoid; }
        .total { font-size: 13px; font-weight: bold; color: #8a1043; }
        .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8px; color: #6e5b63; border-top: 1px solid #ebdde2; padding-top: 4px; }
        .sign { margin-top: 28px; width: 100%; }
        .sign td { width: 50%; text-align: center; vertical-align: top; }
        @media screen { body { max-width: 1000px; margin: 24px auto; padding: 0 16px; } .foot { position: static; margin-top: 24px; } }
    </style>
</head>
<body>
    <div class="kop">
        <table>
            <tr>
                @if ($logo)
                    <td style="width:52px"><img src="{{ $logo }}" style="width:44px;height:44px;border-radius:8px" alt=""></td>
                @endif
                <td>
                    <div class="name">{{ $settings['practice_name'] }}</div>
                    <div class="meta">
                        {{ $settings['practice_address'] }}
                        @if ($settings['practice_phone']) · Telp. {{ $settings['practice_phone'] }} @endif
                        @if ($settings['practice_email']) · {{ $settings['practice_email'] }} @endif
                    </div>
                    @if ($settings['midwife_name'])
                        <div class="meta">Bidan: {{ $settings['midwife_name'] }} @if ($settings['midwife_str']) · STR {{ $settings['midwife_str'] }} @endif @if ($settings['midwife_sip']) · SIPB {{ $settings['midwife_sip'] }} @endif</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    @yield('content')

    <div class="foot">Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ $printedBy }} · {{ $settings['practice_name'] }} · {{ config('app.name') }}</div>
    @isset($autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endisset
</body>
</html>
