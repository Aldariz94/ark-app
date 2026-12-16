<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>@yield('titulo', 'A.R.K.') · A.R.K.</title>
    <link rel="stylesheet" href="{{ asset('css/ark.css') }}">
</head>
<body class="@yield('clase-body')">
@yield('contenido')
@stack('scripts')
</body>
</html>
