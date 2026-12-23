<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>@yield('title')</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 10px; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 12px; margin: 2px 0 0; color: #4b5563; font-weight: normal; }
        .head { border-bottom: 2px solid #4f46e5; padding-bottom: 8px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th { background: #eef2ff; text-align: left; font-size: 10px; text-transform: uppercase; color: #3730a3; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: right; }
        .info td { border: 0; padding: 2px 8px 2px 0; }
        .muted { color: #6b7280; }
        .total td { font-weight: bold; border-top: 2px solid #c7d2fe; }
        .signs { margin-top: 60px; }
        .signs td { border: 0; border-top: 1px solid #9ca3af; text-align: center; }
        .signs .gap { border: 0; width: 8%; }
        .foot { position: fixed; bottom: 0; font-size: 9px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $school->name }}</h1>
        <h2>@yield('title')@if($school->cct) · CCT {{ $school->cct }}@endif</h2>
    </div>
    @yield('body')
    <div class="foot">Generado por SICE el {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
