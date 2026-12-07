{{--
    Relación de pago de un corte en PDF (COR-04). Lo dibuja dompdf: CSS
    sencillo, sin Tailwind ni archivos externos. Colores de la identidad.
--}}
@php
    $money = fn ($value) => '$'.number_format((float) $value, 2);
@endphp
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <title>Relación de pago {{ $settlement->folio() }}</title>
    <style>
        @page { margin: 28px 28px 40px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #22252a; }
        .head { border-bottom: 3px solid #f2a900; padding-bottom: 6px; margin-bottom: 10px; }
        .brand { font-size: 18px; font-weight: bold; }
        .muted { color: #5a6069; }
        h1 { font-size: 13px; margin: 4px 0 2px; }
        h2 { font-size: 10px; margin: 12px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #22252a; color: #fff; text-align: left; padding: 4px 3px; font-weight: bold; }
        td { padding: 3px; border-bottom: 1px solid #e4e0d8; vertical-align: top; }
        tr:nth-child(even) td { background: #f5f3ef; }
        .num { text-align: right; white-space: nowrap; }
        .info td { border: 0; background: #fff; padding: 1px 3px; }
        .totals { width: 40%; margin-left: 60%; margin-top: 10px; }
        .totals td { background: #fff; }
        .net td { font-weight: bold; font-size: 10px; border-top: 2px solid #22252a; }
        .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 7.5px; color: #5a6069; }
    </style>
</head>
<body>
    <div class="head">
        <span class="brand">volkeo</span>
        <span class="muted"> · {{ $tenant?->name }}</span>
        <h1>Relación de pago · corte {{ $settlement->folio() }}</h1>
        <table class="info">
            <tr>
                <td><span class="muted">{{ $settlement->carrier_id ? 'Transportista' : 'Chofer' }}:</span> <strong>{{ $settlement->payeeName() }}</strong></td>
                <td><span class="muted">Periodo:</span> {{ $settlement->period_from->format('d/m/Y') }} al {{ $settlement->period_to->format('d/m/Y') }}</td>
                <td><span class="muted">Estatus:</span> {{ $settlement->status->label() }}</td>
            </tr>
            @if ($settlement->authorizer)
                <tr>
                    <td colspan="3"><span class="muted">Autorizó:</span> {{ $settlement->authorizer->name }} · {{ $settlement->authorized_at?->timezone($timezone)->format('d/m/Y H:i') }}
                        @if ($settlement->payment_reference) · <span class="muted">Referencia del pago:</span> {{ $settlement->payment_reference }} @endif
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Acarreo</th><th>Fecha y hora</th><th>Camión</th><th>Sitio / ruta</th><th>Material</th>
                <th class="num">m³</th><th class="num">Tarifa</th><th class="num">Cantidad</th><th class="num">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($settlement->lines as $line)
                <tr>
                    <td>{{ $line->haul->id }}</td>
                    <td>{{ $line->haul->occurred_at->setTimezone($timezone)->format('d/m/Y H:i') }}</td>
                    <td>{{ $line->haul->truck->economic_number ?? $line->haul->truck_tag ?? '—' }}</td>
                    <td>{{ $line->haul->route?->label() ?? $line->haul->site->name }}</td>
                    <td>{{ $line->haul->material->name ?? '—' }}</td>
                    <td class="num">{{ $line->volume ?? '—' }}</td>
                    <td class="num">{{ $money($line->unit_price) }} / {{ $line->unit->short() }}</td>
                    <td class="num">{{ rtrim(rtrim($line->quantity, '0'), '.') }}</td>
                    <td class="num">{{ $money($line->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($settlement->deductions->isNotEmpty())
        <h2>Descuentos</h2>
        <table>
            @foreach ($settlement->deductions as $deduction)
                <tr><td>{{ $deduction->concept }}</td><td class="num">−{{ $money($deduction->amount) }}</td></tr>
            @endforeach
        </table>
    @endif

    <table class="totals">
        <tr><td>Viajes</td><td class="num">{{ number_format($settlement->trips) }}</td></tr>
        <tr><td>Volumen</td><td class="num">{{ number_format((float) $settlement->volume, 2) }} m³</td></tr>
        <tr><td>Importe bruto</td><td class="num">{{ $money($settlement->gross_amount) }}</td></tr>
        <tr><td>Descuentos</td><td class="num">−{{ $money($settlement->deductions_amount) }}</td></tr>
        <tr class="net"><td>Neto a pagar</td><td class="num">{{ $money($settlement->net_amount) }}</td></tr>
    </table>

    <div class="footer">Generado el {{ $generatedAt->format('d/m/Y H:i') }} ({{ $timezone }}) · Volkeo</div>
</body>
</html>
