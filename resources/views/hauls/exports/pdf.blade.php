{{--
    Reporte de acarreos en PDF (ACA-04). Lo dibuja dompdf: CSS sencillo y
    sin Tailwind ni archivos externos. Colores de la identidad (docs/diseno.md).
--}}
@php
    $fmt = fn ($date) => $date->setTimezone($timezone)->format('d/m/Y H:i');
@endphp
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <title>Acarreos {{ $filters['from'] }} a {{ $filters['to'] }}</title>
    <style>
        @page { margin: 28px 28px 40px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #22252a; }
        .head { border-bottom: 3px solid #f2a900; padding-bottom: 6px; margin-bottom: 10px; }
        .brand { font-size: 18px; font-weight: bold; }
        .muted { color: #5a6069; }
        h1 { font-size: 13px; margin: 4px 0 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #22252a; color: #fff; text-align: left; padding: 4px 3px; font-weight: bold; }
        td { padding: 3px; border-bottom: 1px solid #e4e0d8; vertical-align: top; }
        tr:nth-child(even) td { background: #f5f3ef; }
        .num { text-align: right; white-space: nowrap; }
        .totals td { font-weight: bold; border-top: 2px solid #22252a; background: #fff; }
        .summary { width: 45%; margin-top: 12px; }
        .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 7.5px; color: #5a6069; }
    </style>
</head>
<body>
    <div class="head">
        <span class="brand">volkeo</span>
        <span class="muted"> · {{ $tenant?->name }}</span>
        <h1>Acarreos del {{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}</h1>
        <div class="muted">
            @foreach ($filterLabels as $label => $value)
                {{ $label }}: {{ $value }} ·
            @endforeach
            {{ $hauls->count() }} viajes · {{ number_format($totalVolume, 2) }} m³ · Horas en {{ $timezone }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Folio</th><th>Fecha y hora</th><th>Sitio</th><th>Camión</th><th>Transportista</th>
                <th>Material</th><th class="num">Llenado</th><th class="num">m³</th><th>Estado</th><th>Marcas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hauls as $haul)
                <tr>
                    <td>{{ $haul->id }}</td>
                    <td>{{ $fmt($haul->occurred_at) }}</td>
                    <td>{{ $haul->site->name }}</td>
                    <td>{{ $haul->truck?->economic_number ?? ($haul->truck_tag ? 'Tag '.$haul->truck_tag : '—') }}</td>
                    <td>{{ $haul->carrier?->name ?? '—' }}</td>
                    <td>{{ $haul->material?->name ?? '—' }}</td>
                    <td class="num">{{ $haul->fill_percentage }} %</td>
                    <td class="num">{{ $haul->volume ?? '—' }}</td>
                    <td>{{ $haul->status->label() }}</td>
                    <td>{{ collect($haul->flags ?? [])->map(fn ($flag) => App\Domain\Hauls\Enums\HaulFlag::tryFrom($flag)?->label() ?? $flag)->implode(', ') }}</td>
                </tr>
            @empty
                <tr><td colspan="10">No hay acarreos con estos filtros.</td></tr>
            @endforelse
            <tr class="totals">
                <td colspan="7">Total: {{ $hauls->count() }} viajes</td>
                <td class="num">{{ number_format($totalVolume, 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    @if ($byCarrier->isNotEmpty())
        <table class="summary">
            <thead><tr><th>Transportista</th><th class="num">Viajes</th><th class="num">m³</th></tr></thead>
            <tbody>
                @foreach ($byCarrier as $name => $row)
                    <tr><td>{{ $name }}</td><td class="num">{{ $row['trips'] }}</td><td class="num">{{ number_format($row['volume'], 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">Generado el {{ $generatedAt->format('d/m/Y H:i') }} por {{ $actor->name }} · Volkeo</div>
</body>
</html>
