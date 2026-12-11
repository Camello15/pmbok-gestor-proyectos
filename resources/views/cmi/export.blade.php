<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Exportación del CMI' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #172033; }
        h1 { font-size: 18px; margin-bottom: 16px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #aab2bf; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #e8edf4; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <table>
        <thead><tr><th>Sección</th><th>Indicador</th><th>Valor</th><th>Semáforo</th></tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ \App\Support\KpiFormat::value($cell, '') }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
