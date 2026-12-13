<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}Tutoría UNAP</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <script>
        document.documentElement.dataset.tema = localStorage.getItem('tutoria_tema') || 'institucional';
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans text-slate-900 antialiased transition-colors duration-200">
    @yield('cuerpo')
    @include('partials.toasts')
</body>
</html>