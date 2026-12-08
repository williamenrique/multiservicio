<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo s($titulo); ?> - <?php echo SITENAME; ?></title>
    <!-- FIX P3-01: Tailwind compilado localmente -->
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>tailwind.min.css">
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>app-alert.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="<?php echo URL_JS; ?>app-alert.js"></script>
    <script>
    const URLROOT = "<?php echo URLROOT; ?>";
    const csrfToken = '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
    </script>
    <style>
    body {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    .nav-blur {
        backdrop-filter: blur(12px);
        background: rgba(15, 23, 42, 0.9);
    }

    .btn-primary {
        background: #10b981;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        transition: all 0.2s;
    }

    .btn-primary:hover {
        background: #059669;
        transform: scale(1.02);
    }

    .btn-outline {
        border: 2px solid #10b981;
        color: #10b981;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        transition: all 0.2s;
    }

    .btn-outline:hover {
        background: #10b981;
        color: white;
    }

    .stock-badge {
        font-size: 0.7rem;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
        font-weight: 600;
    }

    /* v3.0 — Badges de condición */
    .cond-badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; }
    .cond-nuevo { background: #d1fae5; color: #065f46; }
    .cond-usado { background: #fef3c7; color: #92400e; }
    </style>
</head>

<body class="bg-gray-50 text-gray-800 min-h-screen flex flex-col">

    <nav class="nav-blur border-b border-gray-700/50 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="<?php echo URLROOT; ?>/catalogo" class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-emerald-500 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-xl font-bold text-white">CATALOGO</span>
                </a>
                <div class="flex items-center gap-4">
                    <a href="<?php echo URLROOT; ?>/catalogo/carrito"
                        class="relative p-2 text-gray-300 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z" />
                        </svg>
                        <span id="cartCount"
                            class="absolute -top-1 -right-1 bg-emerald-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center hidden">0</span>
                    </a>
                    <a href="<?php echo URLROOT; ?>/catalogo"
                        class="text-sm text-gray-400 hover:text-white transition-colors">&larr; Volver</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-1 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
            <div class="grid md:grid-cols-2 gap-0">
                <div class="bg-gray-100 p-8 flex items-center justify-center min-h-[300px] relative">
                    <?php if (!empty($repuesto->imagen)): ?>
                        <img src="<?php echo s($repuesto->imagen); ?>"
                            alt="<?php echo s($repuesto->nombre); ?>"
                            class="max-w-full max-h-80 object-contain"
                            loading="lazy"
                            decoding="async"
                            onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="hidden w-full h-full items-center justify-center text-gray-300" style="min-height:300px;">
                            <svg class="w-32 h-32" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                    <?php else: ?>
                    <svg class="w-32 h-32 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <?php endif; ?>
                    
                    <?php if (!empty($repuesto->en_oferta_vigente) && $repuesto->en_oferta_vigente): ?>
                    <div class="absolute top-4 left-4 z-10">
                        <span class="bg-amber-500 text-white text-sm font-bold px-3 py-1.5 rounded-full flex items-center gap-2 animate-pulse shadow-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                            </svg>
                            <?php echo (int)$repuesto->oferta_porcentaje; ?>% OFF
                        </span>
                    </div>
                    <?php endif; ?>

                    <?php
                        // v3.0: badge de condición
                        $condDetalle = strtoupper($repuesto->condicion ?? 'NUEVO');
                        $condClassDetalle = $condDetalle === 'USADO' ? 'cond-usado' : 'cond-nuevo';
                    ?>
                    <div class="absolute top-4 right-4 z-10">
                        <span class="cond-badge <?php echo $condClassDetalle; ?> shadow-lg"><?php echo $condDetalle; ?></span>
                    </div>
                </div>
                <div class="p-6 md:p-8 flex flex-col">
                    <?php if ($repuesto->codigo): ?>
                    <span class="text-sm text-gray-400 font-mono">Código: <?php echo s($repuesto->codigo); ?></span>
                    <?php endif; ?>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mt-2"><?php echo s($repuesto->nombre); ?>
                    </h1>
                    <?php if ($repuesto->marca): ?>
                    <p class="text-gray-500 mt-1">Marca: <span
                            class="font-medium"><?php echo s($repuesto->marca); ?></span></p>
                    <?php endif; ?>
                    <p class="text-sm text-gray-400 mt-1">Categoría: <?php echo s($repuesto->categoria); ?></p>

                    <?php if ($repuesto->descripcion): ?>
                    <p class="text-gray-600 mt-4 leading-relaxed"><?php echo nl2br(s($repuesto->descripcion)); ?></p>
                    <?php endif; ?>

                    <div class="mt-4 mb-2">
                        <?php if (!empty($repuesto->en_oferta_vigente) && $repuesto->en_oferta_vigente): ?>
                        <div class="flex flex-col items-start gap-1">
                            <span class="text-gray-400 line-through text-xl">$<?php echo number_format($repuesto->precio, 2); ?></span>
                            <span class="text-3xl font-bold text-amber-600">$<?php echo number_format($repuesto->precio_final, 2); ?></span>
                            <span class="text-sm bg-amber-100 text-amber-700 px-3 py-1 rounded-full font-bold uppercase">Oferta <?php echo (int)$repuesto->oferta_porcentaje; ?>% OFF</span>
                        </div>
                        <?php else: ?>
                        <span class="text-3xl font-bold text-emerald-600">$<?php echo number_format($repuesto->precio, 2); ?></span>
                        <span class="text-sm text-gray-400 ml-1">c/u</span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center gap-3 mb-4">
                        <?php if ($repuesto->stock > 0): ?>
                        <span class="stock-badge bg-emerald-100 text-emerald-700 text-sm px-3 py-1">
                            <?php echo $repuesto->stock > 10 ? 'En stock (' . $repuesto->stock . ' uds.)' : 'Últimas ' . $repuesto->stock . ' unidades'; ?>
                        </span>
                        <?php else: ?>
                        <span class="stock-badge bg-red-100 text-red-600 text-sm px-3 py-1">Agotado</span>
                        <?php endif; ?>
                    </div>

                    <div class="mt-auto pt-6 border-t border-gray-100">
                        <?php if ($repuesto->stock > 0): ?>
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                            <div class="flex items-center gap-3">
                                <span class="text-sm text-gray-500 font-medium">Cantidad:</span>
                                <div class="flex items-center border border-gray-300 rounded-lg">
                                    <button onclick="cambiarCantidad(-1)"
                                        class="px-3 py-2 text-gray-600 hover:bg-gray-100 transition-colors text-lg leading-none">−</button>
                                    <input type="number" id="cantidad" value="1" min="1"
                                        max="<?php echo $repuesto->stock; ?>"
                                        class="w-14 text-center border-x border-gray-300 py-2 text-sm focus:outline-none font-semibold"
                                        readonly>
                                    <button onclick="cambiarCantidad(1)"
                                        class="px-3 py-2 text-gray-600 hover:bg-gray-100 transition-colors text-lg leading-none">+</button>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-500">Subtotal:</span>
                                <span id="subtotalDetalle" data-precio="<?php echo (!empty($repuesto->en_oferta_vigente) && $repuesto->en_oferta_vigente) ? $repuesto->precio_final : $repuesto->precio; ?>" class="text-xl font-bold text-emerald-600">$<?php echo number_format((!empty($repuesto->en_oferta_vigente) && $repuesto->en_oferta_vigente) ? $repuesto->precio_final : $repuesto->precio, 2); ?></span>
                            </div>
                        </div>
                        <button onclick="agregarCarrito(<?php echo $repuesto->id; ?>)"
                            class="btn-primary w-full text-center py-3 text-base font-semibold flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z" />
                            </svg>
                            Agregar al Carrito
                        </button>
                        <?php else: ?>
                        <button disabled
                            class="w-full bg-gray-200 text-gray-400 py-4 rounded-lg text-base cursor-not-allowed">Producto
                            agotado</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-slate-900 text-gray-400 py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-sm">&copy; <?php echo date('Y'); ?> <?php echo SITENAME; ?>. Todos los derechos reservados.
            </p>
        </div>
    </footer>

    <script>
        const maxStock = <?php echo $repuesto->stock; ?>;
    </script>
    <script src="<?php echo URL_JS; ?>utils.js"></script>
        <script src="<?php echo URL_JS; ?>detalle.js"></script>
</body>

</html>