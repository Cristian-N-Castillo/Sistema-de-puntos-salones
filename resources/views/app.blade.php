<!doctype html>
<html lang="es-CL">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        // Aplica el modo oscuro guardado antes de pintar para evitar un destello claro. El claro es el predeterminado.
        try {
            if (localStorage.getItem('kora-theme') === 'dark') document.documentElement.dataset.theme = 'dark';
        } catch {}
    </script>
    @viteReactRefresh
    @vite('resources/js/app.tsx')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
