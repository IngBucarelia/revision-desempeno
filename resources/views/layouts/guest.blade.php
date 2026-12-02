<!DOCTYPE html>
<html lang="{{ $lang ?? str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Revisión de Desempeño' }}</title>
    @if ($legacyStyles ?? true)
        <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    @endif
    @stack('head')
</head>
<body>

    <main>
        {{ $slot }}
    </main>

    @stack('scripts')
</body>
</html>
