<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - No Encontrado | <?php echo SITENAME; ?></title>
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>tailwind.min.css">
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>styles.min.css">
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.344.0/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-main-dark text-slate-800 font-sans">
    <div class="flex flex-col items-center justify-center min-h-screen text-center p-8">
        <div class="relative">
            <h1 class="text-[150px] font-black text-slate-200 select-none">404</h1>
            <div class="absolute inset-0 flex items-center justify-center">
                <i data-lucide="search-x" class="w-24 h-24 text-neon-green opacity-80"></i>
            </div>
        </div>
        <h2 class="text-3xl font-bold text-navy-blue uppercase -mt-4">¡Oops! Página no encontrada</h2>
        <p class="text-slate-500 mt-4 max-w-md">La dirección que ingresaste no existe o ha sido movida temporalmente. Verifica la URL e intenta de nuevo.</p>
        <a href="<?php echo URLROOT; ?>" class="mt-8 bg-navy-blue text-white px-8 py-3 rounded-xl font-bold hover:bg-neon-green hover:text-black transition-all shadow-xl flex items-center gap-2">
            <i data-lucide="home" class="w-5 h-5"></i> VOLVER AL INICIO
        </a>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>