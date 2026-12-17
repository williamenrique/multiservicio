<?php
$titulo = $data['titulo'] ?? 'Panel de Mantenimiento';
$userLogged = !empty($data['user_logged']);
$isAdmin = !empty($data['is_admin']);
$userName = $data['user_name'] ?? '';
$csrfToken = $data['csrf_token'] ?? csrf_token();
$config = $data['config'] ?? [];
$emailConfig = $data['email_config'] ?? [];
$currentIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo s($titulo); ?></title>
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>tailwind.min.css">
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>app-alert.css">
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function() {
            try {
                const saved = localStorage.getItem('mantenimiento_theme');
                const theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <style>
        :root[data-theme="light"] {
            --bg-canvas: #f1f5f9;
            --bg-surface: #ffffff;
            --bg-subtle: #f8fafc;
            --bg-hover: #f1f5f9;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --border-strong: #cbd5e1;
            --shadow-card: 0 10px 25px -5px rgba(15, 23, 42, 0.06);
            --switch-off: #cbd5e1;
            --log-console: #0f172a;
            --tab-active-bg: #2563eb;
            --tab-active-text: #ffffff;
            --chart-grid: rgba(15, 23, 42, 0.08);
            --login-bg: radial-gradient(circle at top left, #f8fafc, #e2e8f0);
            --input-bg: #f8fafc;
        }
        :root[data-theme="dark"] {
            --bg-canvas: #090d16;
            --bg-surface: #111827;
            --bg-subtle: #1e293b;
            --bg-hover: #1a2538;
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --border-color: #1e293b;
            --border-strong: #334155;
            --shadow-card: 0 14px 30px -8px rgba(0, 0, 0, 0.55);
            --switch-off: #334155;
            --log-console: #060911;
            --tab-active-bg: #3b82f6;
            --tab-active-text: #ffffff;
            --chart-grid: rgba(148, 163, 184, 0.12);
            --login-bg: radial-gradient(circle at top left, #0f172a, #090d16);
            --input-bg: #1e293b;
        }
        body {
            background-color: var(--bg-canvas);
            color: var(--text-primary);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            transition: background-color 0.22s ease, color 0.22s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .panel-card {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            box-shadow: var(--shadow-card);
            transition: background-color 0.22s ease, border-color 0.22s ease;
        }
        .surface-box {
            background-color: var(--bg-subtle);
            border: 1px solid var(--border-color);
        }
        .input-control {
            background-color: var(--input-bg);
            color: var(--text-primary);
            border: 1px solid var(--border-strong);
            border-radius: 0.75rem;
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }
        .input-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        .login-input-group {
            position: relative;
            margin-bottom: 1.25rem;
        }
        .login-input {
            width: 100%;
            height: 3.5rem;
            padding: 1.25rem 1rem 0.5rem 2.75rem;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-primary);
            background-color: var(--input-bg);
            border: 1px solid var(--border-strong);
            border-radius: 0.75rem;
            transition: all 0.2s ease;
            outline: none;
        }
        .login-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
            background-color: var(--bg-surface);
        }
        .login-label {
            position: absolute;
            left: 2.75rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.95rem;
            color: var(--text-muted);
            pointer-events: none;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .login-input:focus ~ .login-label,
        .login-input:not(:placeholder-shown) ~ .login-label {
            top: 0.9rem;
            font-size: 0.7rem;
            font-weight: 700;
            color: #3b82f6;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .login-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
            transition: color 0.2s ease;
            width: 1.25rem;
            height: 1.25rem;
        }
        .login-input:focus ~ .login-icon {
            color: #3b82f6;
        }
        .btn-surface {
            background-color: var(--bg-subtle);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .btn-surface:hover { background-color: var(--bg-hover); border-color: var(--border-strong); }
        .text-sec { color: var(--text-secondary); }
        .text-mut { color: var(--text-muted); }

        .status-badge {
            display: inline-flex; align-items: center; gap: .375rem;
            padding: .35rem .85rem; margin-left: .5rem; margin-right: .5rem;
            border-radius: 9999px; font-size: .75rem; font-weight: 700;
            letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; flex-shrink: 0;
        }
        .ext-chip {
            display: inline-flex; align-items: center; padding: .2rem .65rem;
            margin-left: .5rem; margin-right: .5rem; border-radius: 9999px;
            font-size: .75rem; font-weight: 600;
        }

        .tabs-nav {
            display: flex; gap: .35rem; overflow-x: auto;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 1rem; padding: .5rem;
            box-shadow: var(--shadow-card);
            scrollbar-width: none;
        }
        .tabs-nav::-webkit-scrollbar { display: none; }
        .tab-btn {
            display: inline-flex; align-items: center; gap: .5rem;
            padding: .75rem 1.25rem; border-radius: .75rem;
            font-size: .85rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .04em; color: var(--text-secondary);
            white-space: nowrap; transition: all .18s ease; cursor: pointer;
            border: 1px solid transparent;
        }
        .tab-btn:hover { background-color: var(--bg-hover); color: var(--text-primary); }
        .tab-btn.active {
            background-color: var(--tab-active-bg);
            color: var(--tab-active-text);
            box-shadow: 0 4px 12px -2px rgba(37, 99, 235, .4);
        }
        .tab-panel { display: none; animation: fadeSlideIn .22s cubic-bezier(.22,1,.36,1) both; }
        .tab-panel.active { display: block; }

        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .ios-switch {
            position: relative; display: inline-flex; align-items: center;
            width: 56px; height: 30px; cursor: pointer; user-select: none;
            flex-shrink: 0; margin-left: .75rem;
        }
        .ios-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
        .ios-slider {
            position: absolute; inset: 0; background-color: var(--switch-off);
            border-radius: 9999px; transition: background-color .25s ease, box-shadow .25s ease;
        }
        .ios-slider::before {
            content: ""; position: absolute; width: 24px; height: 24px;
            left: 3px; top: 3px; background-color: #fff; border-radius: 9999px;
            box-shadow: 0 2px 5px rgba(0,0,0,.22); transition: transform .25s ease;
        }
        .ios-switch input:checked + .ios-slider::before { transform: translateX(26px); }
        .switch-amber input:checked + .ios-slider { background-color: #f59e0b; box-shadow: 0 0 0 4px rgba(245,158,11,.22); }
        .switch-red input:checked + .ios-slider { background-color: #dc2626; box-shadow: 0 0 0 4px rgba(220,38,38,.22); }

        .chart-container { position: relative; height: 180px; width: 100%; }
        .chart-container canvas { max-height: 100%; }

        .scroll-area { max-height: 560px; overflow-y: auto; }
        .scroll-area::-webkit-scrollbar { width: 6px; }
        .scroll-area::-webkit-scrollbar-thumb { background: var(--border-strong); border-radius: 3px; }

        .log-entry { border-bottom: 1px solid rgba(148,163,184,.14); }
        .log-entry:last-child { border-bottom: 0; }
        .log-entry summary { cursor: pointer; list-style: none; }
        .log-entry summary::-webkit-details-marker { display: none; }
        .log-entry summary:focus-visible { outline: 2px solid #3b82f6; outline-offset: -2px; }
        .log-entry[open] summary i { transform: rotate(180deg); }
        .log-entry pre { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
        .log-level-badge {
            display: inline-flex; min-width: 76px; flex-shrink: 0; align-items: center; justify-content: center;
            border: 1px solid transparent; border-radius: 9999px; padding: 2px 8px;
            font-size: 10px; font-weight: 800; letter-spacing: .04em;
        }
        .log-level-info { color: #ddd6fe; background: rgba(91, 33, 182, .45); border-color: rgba(167, 139, 250, .55); }
        .log-level-warning { color: #fde68a; background: rgba(146, 64, 14, .48); border-color: rgba(251, 191, 36, .65); }
        .log-level-error { color: #fecaca; background: rgba(153, 27, 27, .5); border-color: rgba(248, 113, 113, .7); }
        .log-level-debug { color: #cbd5e1; background: rgba(71, 85, 105, .48); border-color: rgba(148, 163, 184, .55); }

        .metric-card {
            background: var(--bg-subtle); border: 1px solid var(--border-color);
            border-radius: .75rem; padding: 1rem; transition: border-color .2s;
        }
        .metric-card .metric-value { font-size: 1.35rem; font-weight: 800; font-family: ui-monospace, monospace; }
        .progress-bar { height: 6px; border-radius: 9999px; background: var(--border-color); overflow: hidden; }
        .progress-bar > div { height: 100%; border-radius: 9999px; transition: width .5s ease; }

        .file-tree-row {
            display: flex; align-items: center; gap: .65rem;
            padding: .55rem .75rem; border-radius: .55rem;
            transition: background-color .16s ease, transform .12s ease;
            cursor: pointer; user-select: none;
        }
        .file-tree-row:hover { background-color: var(--bg-hover); }
        .file-tree-row .folder-icon { transition: transform .25s cubic-bezier(.22,1,.36,1); }
        .file-tree-row.open .folder-icon { transform: rotate(90deg); }
        .file-tree-children {
            display: grid; grid-template-rows: 0fr;
            transition: grid-template-rows .3s cubic-bezier(.22,1,.36,1);
            margin-left: 1.2rem; overflow: hidden;
        }
        .file-tree-children.open { grid-template-rows: 1fr; }
        .file-tree-children-inner { overflow: hidden; min-height: 0; }
        .file-tree-row .actions { opacity: 0; transition: opacity .15s; }
        .file-tree-row:hover .actions { opacity: 1; }

    </style>
</head>
<body>
    <header class="w-full pt-6 pb-2 px-4 flex justify-center shrink-0 relative z-10">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-sm font-semibold text-mut w-full max-w-[1400px]">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block shrink-0 animate-pulse"></span>
                <span>Consola de Control • v2.2</span>
            </div>
            <div class="flex items-center gap-4">
                <span id="liveClock" class="font-mono text-xs sm:text-sm"></span>
                <button type="button" id="btnToggleTheme"
                        class="btn-surface px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center gap-2 transition cursor-pointer shadow-sm">
                    <i id="themeIcon" data-lucide="moon" class="w-4 h-4"></i>
                    <span id="themeLabel">Modo Oscuro</span>
                </button>
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 pb-10 flex flex-col relative z-10">
        <?php if (!$userLogged): ?>
            <div class="flex-1 flex items-center justify-center py-10">
                <div class="panel-card p-8 sm:p-10 w-full max-w-md shadow-2xl border border-white/10 rounded-3xl relative overflow-hidden backdrop-blur-xl bg-opacity-80" style="background: var(--login-bg);">
                    <div class="text-center mb-8 relative z-10">
                        <div class="w-20 h-20 rounded-3xl bg-blue-500/10 text-blue-500 flex items-center justify-center mx-auto mb-5 shadow-inner">
                            <i data-lucide="shield-check" class="w-10 h-10"></i>
                        </div>
                        <h1 class="text-3xl font-extrabold tracking-tight"><?php echo s($titulo); ?></h1>
                        <p class="text-mut text-sm mt-2">Inicia sesión para administrar el sistema</p>
                    </div>
                    <form id="formLogin" class="relative z-10" action="<?php echo URLROOT; ?>/auth/login" method="POST">
                        <input type="hidden" name="csrf_token" id="csrf_token" value="<?php echo s($csrfToken); ?>">
                        <input type="hidden" id="redirect_to" value="<?php echo URLROOT; ?>/mantenimiento">
                        <div class="login-input-group">
                            <i data-lucide="user" class="login-icon"></i>
                            <input type="text" name="usuario" id="usuario" required autocomplete="username"
                                   class="login-input" placeholder=" ">
                            <label for="usuario" class="login-label">Usuario</label>
                        </div>
                        <div class="login-input-group">
                            <i data-lucide="lock" class="login-icon"></i>
                            <input type="password" name="password" id="password" required autocomplete="current-password"
                                   class="login-input" placeholder=" ">
                            <label for="password" class="login-label">Contraseña</label>
                        </div>
                        <button type="submit" id="btnSubmit"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl uppercase text-sm flex items-center justify-center gap-2 transition-all shadow-lg hover:shadow-blue-500/30 transform hover:-translate-y-0.5 cursor-pointer mt-6">
                            <i data-lucide="log-in" class="w-5 h-5"></i> Acceder al Panel
                        </button>
                    </form>
                    <div class="mt-8 text-center relative z-10">
                        <a href="<?php echo URLROOT; ?>/" class="text-mut hover:text-blue-500 text-sm font-medium inline-flex items-center gap-2 transition-colors">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i> Volver al sistema
                        </a>
                    </div>
                </div>
            </div>

        <?php elseif (!$isAdmin): ?>
            <div class="flex-1 flex items-center justify-center py-10">
                <div class="panel-card p-8 sm:p-10 w-full max-w-md text-center shadow-2xl">
                    <div class="w-20 h-20 rounded-3xl bg-rose-500/10 text-rose-500 flex items-center justify-center mx-auto mb-5">
                        <i data-lucide="lock" class="w-10 h-10"></i>
                    </div>
                    <h1 class="text-2xl font-extrabold text-rose-500 mb-2">Acceso Denegado</h1>
                    <p class="text-sec text-sm">Hola <strong><?php echo s($userName); ?></strong>, tu cuenta no tiene permisos de administrador.</p>
                    <div class="mt-8">
                        <a href="<?php echo URLROOT; ?>/logout"
                           class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-6 py-3 rounded-xl uppercase text-sm inline-flex items-center gap-2 transition shadow-md">
                            <i data-lucide="log-out" class="w-5 h-5"></i> Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="panel-card p-6 mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold" id="mainTitle"><?php echo s($titulo); ?></h1>
                    <p class="text-mut text-sm mt-1">Dashboard de control, diagnóstico, limpieza, respaldos y edición del sistema</p>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sec text-sm font-medium hidden sm:inline-flex items-center gap-1.5">
                        <i data-lucide="user" class="w-4 h-4"></i>
                        <strong><?php echo s($userName); ?></strong>
                    </span>
                    <a href="<?php echo URLROOT; ?>/logout"
                       class="btn-surface font-bold px-5 py-2.5 rounded-xl uppercase text-sm inline-flex items-center gap-2 transition shadow-sm">
                        <i data-lucide="log-out" class="w-4 h-4"></i> Salir
                    </a>
                </div>
            </div>

            <div class="tabs-nav mb-6" id="tabsNav">
                <button type="button" class="tab-btn active" data-tab="dashboard" title="Atajo: Alt+1">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
                </button>
                <button type="button" class="tab-btn" data-tab="mantenimiento" title="Atajo: Alt+2">
                    <i data-lucide="wrench" class="w-4 h-4"></i> Mantenimiento
                </button>
                <button type="button" class="tab-btn" data-tab="database" title="Atajo: Alt+3">
                    <i data-lucide="database" class="w-4 h-4"></i> Base de Datos
                </button>
                <button type="button" class="tab-btn" data-tab="email" title="Atajo: Alt+7">
                    <i data-lucide="mail" class="w-4 h-4"></i> Correo
                </button>
                <button type="button" class="tab-btn" data-tab="licencia" title="Atajo: Alt+8">
                    <i data-lucide="key" class="w-4 h-4"></i> Licencia
                </button>
                <button type="button" class="tab-btn" data-tab="files" title="Atajo: Alt+4">
                    <i data-lucide="folder-tree" class="w-4 h-4"></i> Archivos
                </button>
                <button type="button" class="tab-btn" data-tab="logs" title="Atajo: Alt+5">
                    <i data-lucide="file-text" class="w-4 h-4"></i> Logs
                </button>
                <button type="button" class="tab-btn" data-tab="tools" title="Atajo: Alt+6">
                    <i data-lucide="settings" class="w-4 h-4"></i> Herramientas
                </button>
            </div>

            <!-- ============ TAB: DASHBOARD ============ -->
            <div class="tab-panel active" data-panel="dashboard">
                <div class="panel-card p-6 mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <h2 class="text-sm font-bold uppercase tracking-wider flex items-center gap-2.5">
                            <i data-lucide="activity" class="w-5 h-5 text-cyan-500"></i> Monitor del Sistema
                            <span class="text-xs font-normal text-mut normal-case tracking-normal" id="monitorStatus">actualizando cada 5s</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <select id="monitorIntervalSelect" class="input-control px-3 py-2 text-xs font-bold">
                                <option value="3000">3s</option>
                                <option value="5000" selected>5s</option>
                                <option value="10000">10s</option>
                                <option value="30000">30s</option>
                            </select>
                            <button type="button" id="btnToggleMonitor"
                                    class="btn-surface px-4 py-2 rounded-lg text-xs font-bold inline-flex items-center gap-2 cursor-pointer shadow-sm">
                                <i data-lucide="pause" class="w-4 h-4"></i> Pausar
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs uppercase font-bold text-mut">RAM PHP</span>
                                <i data-lucide="memory-stick" class="w-4 h-4 text-purple-500"></i>
                            </div>
                            <div class="metric-value" id="mRam">-</div>
                            <div class="progress-bar mt-2.5"><div id="mRamBar" style="width:0%;background:#a855f7"></div></div>
                        </div>
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs uppercase font-bold text-mut">Disco Libre</span>
                                <i data-lucide="hard-drive" class="w-4 h-4 text-emerald-500"></i>
                            </div>
                            <div class="metric-value" id="mDisk">-</div>
                            <div class="progress-bar mt-2.5"><div id="mDiskBar" style="width:0%;background:#10b981"></div></div>
                        </div>
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs uppercase font-bold text-mut">BD & Latencia</span>
                                <i data-lucide="database-zap" class="w-4 h-4 text-amber-500"></i>
                            </div>
                            <div class="metric-value" id="mDb">-</div>
                            <div class="text-xs text-mut mt-1.5" id="mDbMeta">-</div>
                        </div>
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs uppercase font-bold text-mut">Uploads / Uptime</span>
                                <i data-lucide="folder-open" class="w-4 h-4 text-blue-500"></i>
                            </div>
                            <div class="metric-value" id="mUploads">-</div>
                            <div class="text-xs text-mut mt-1.5" id="mUptime">CPU: -</div>
                        </div>
                    </div>

                    <div class="metric-card mb-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="text-xs uppercase font-bold text-mut">Estado de servicios y almacenamiento</div>
                            <div id="serviceHealthUpdated" class="text-xs text-mut" aria-live="polite">Esperando comprobación…</div>
                        </div>
                        <div id="serviceHealth" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" aria-live="polite">
                            <div class="text-sm text-mut">Consultando servicios…</div>
                        </div>
                    </div>

                    <div class="metric-card mb-5">
                        <div class="text-xs uppercase font-bold text-mut mb-2">Recursos del host</div>
                        <div id="systemResourceSummary" class="text-sm text-sec" aria-live="polite">Consultando información del sistema…</div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-5">
                        <div class="metric-card">
                            <div class="text-xs uppercase font-bold text-mut mb-1">Historial RAM PHP (%)</div>
                            <div class="chart-container"><canvas id="chartRam"></canvas></div>
                        </div>
                        <div class="metric-card">
                            <div class="text-xs uppercase font-bold text-mut mb-1">Historial Disco Usado (%)</div>
                            <div class="chart-container"><canvas id="chartDisk"></canvas></div>
                        </div>
                    </div>

                    <div class="metric-card">
                        <div class="text-xs uppercase font-bold text-mut mb-3">Capacidad por carpeta en assets/uploads</div>
                        <div id="uploadsBreakdown" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5 text-xs">
                            <div class="text-mut">Cargando...</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="panel-card p-5">
                        <div class="text-mut uppercase text-xs font-bold">PHP</div>
                        <div id="diagPhp" class="font-mono font-bold text-base mt-1">-</div>
                    </div>
                    <div class="panel-card p-5">
                        <div class="text-mut uppercase text-xs font-bold">Memoria / Límite</div>
                        <div id="diagMem" class="font-mono font-bold text-base mt-1">-</div>
                    </div>
                    <div class="panel-card p-5">
                        <div class="text-mut uppercase text-xs font-bold">Disco Libre</div>
                        <div id="diagDisk" class="font-mono font-bold text-base mt-1">-</div>
                    </div>
                    <div class="panel-card p-5">
                        <div class="text-mut uppercase text-xs font-bold">IP Actual</div>
                        <div id="diagIp" class="font-mono font-bold text-base mt-1"><?php echo s($currentIp); ?></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="panel-card p-5 flex items-center gap-4">
                        <div id="iconMantenimiento" class="w-14 h-14 rounded-2xl flex items-center justify-center surface-box text-mut shrink-0 transition">
                            <i data-lucide="wrench" class="w-6 h-6"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-bold">Modo Mantenimiento</h3>
                            <p class="text-mut text-sm mt-0.5">Bloquea el sistema y el catálogo, excepto tu sesión</p>
                        </div>
                        <span id="badgeMantenimiento" class="status-badge surface-box text-mut">INACTIVO</span>
                    </div>
                    <div class="panel-card p-5 flex items-center gap-4">
                        <div id="iconSuspendido" class="w-14 h-14 rounded-2xl flex items-center justify-center surface-box text-mut shrink-0 transition">
                            <i data-lucide="ban" class="w-6 h-6"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-bold">Suspendido por Pago</h3>
                            <p class="text-mut text-sm mt-0.5">Bloqueo general del servicio</p>
                        </div>
                        <span id="badgeSuspendido" class="status-badge surface-box text-mut">INACTIVO</span>
                    </div>
                </div>
            </div>

            <!-- ============ TAB: MANTENIMIENTO ============ -->
            <div class="tab-panel" data-panel="mantenimiento">
                <div class="panel-card p-6 mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                        <div class="pr-2">
                            <h2 class="text-base font-bold uppercase tracking-wide flex items-center gap-2.5">
                                <i data-lucide="wrench" class="w-5 h-5 text-amber-500"></i> Modo Mantenimiento
                            </h2>
                            <p class="text-sm text-mut mt-1">Afecta el sistema y el catálogo. Solo la sesión que lo activa conserva acceso; las demás, incluso administradores, verán mantenimiento.</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" id="btnResetMantenimientoPanel"
                                    class="btn-surface px-3 py-2 rounded-lg text-xs font-bold cursor-pointer inline-flex items-center gap-2">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                Reiniciar panel
                            </button>
                            <label class="ios-switch switch-amber" title="Activar/desactivar">
                                <input type="checkbox" id="toggleMantenimiento" onchange="toggleMantenimiento(this)">
                                <span class="ios-slider"></span>
                            </label>
                        </div>
                    </div>
                    <div class="surface-box rounded-xl p-4 mb-5">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="calendar-clock" class="w-4 h-4 text-amber-500"></i>
                            <h3 class="text-xs font-bold uppercase tracking-wide">Programación opcional</h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="text-xs font-bold text-sec">
                                Desde
                                <input type="datetime-local" id="inicioMantenimiento" class="input-control w-full mt-1.5 px-3 py-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-sec">
                                Hasta
                                <input type="datetime-local" id="finMantenimiento" class="input-control w-full mt-1.5 px-3 py-2 text-sm">
                            </label>
                        </div>
                        <p class="text-xs text-mut mt-2">Hora local del servidor. Completa ambas fechas para programarlo; solo Hasta lo activa de inmediato con vencimiento; deja ambas vacías para modo manual.</p>
                        <p id="mantenimientoScheduleMigration" class="hidden text-xs text-amber-600 mt-2">Para habilitar la programación, ejecuta sql/migration_mantenimiento_programado.sql.</p>
                    </div>
                    <div id="exclusionInfo" class="hidden mb-5 p-4 bg-emerald-500/10 border border-emerald-500/30 rounded-xl text-sm flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <i data-lucide="shield-check" class="w-5 h-5 mt-0.5 text-emerald-500 shrink-0"></i>
                            <div>
                                <strong id="exclusionSessionTitle">Acceso de este navegador</strong>
                                <span id="exclusionSessionMessage">La exclusión se concede únicamente al navegador autorizado; las demás sesiones y equipos quedan bloqueados.</span>
                            </div>
                        </div>
                        <button type="button" id="btnToggleBypass"
                                class="btn-surface px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">
                            Permitir acceso a este navegador
                        </button>
                    </div>
                    <div id="editorMantenimiento" class="hidden space-y-4 pt-4 border-t" style="border-color: var(--border-color);">
                        <div class="flex flex-wrap gap-2">
                            <span class="text-xs font-bold text-mut uppercase self-center mr-1">Plantillas:</span>
                            <button type="button" class="btn-surface px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer"
                                    onclick="applyTemplate('msgMantenimiento', 'Estamos realizando tareas de mantenimiento programado y optimización del sistema. Volveremos en breve.')">
                                Mantenimiento programado
                            </button>
                            <button type="button" class="btn-surface px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer"
                                    onclick="applyTemplate('msgMantenimiento', 'Actualizando módulos y catálogos. Por favor aguarde unos minutos antes de reintentar.')">
                                Actualización de módulos
                            </button>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-sec uppercase mb-2">Mensaje para los usuarios</label>
                            <textarea id="msgMantenimiento" rows="3" class="w-full input-control py-3 px-4 resize-none text-base"
                                      placeholder="Estamos realizando pruebas..."></textarea>
                        </div>
                        <button type="button" id="btnSaveMsgMantenimiento"
                                class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 rounded-xl uppercase text-sm inline-flex items-center gap-2 transition cursor-pointer shadow-sm">
                            <i data-lucide="save" class="w-4 h-4"></i> Guardar Mensaje
                        </button>
                    </div>
                </div>

                <div class="panel-card p-6">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <div class="pr-2">
                            <h2 class="text-base font-bold uppercase tracking-wide flex items-center gap-2.5">
                                <i data-lucide="ban" class="w-5 h-5 text-red-500"></i> Suspendido por Pago
                            </h2>
                            <p class="text-sm text-mut mt-1">Bloqueo del sistema y del catálogo para todos.</p>
                        </div>
                        <label class="ios-switch switch-red" title="Activar/desactivar">
                            <input type="checkbox" id="toggleSuspendido" onchange="toggleSuspendido(this)">
                            <span class="ios-slider"></span>
                        </label>
                    </div>
                    <div class="surface-box rounded-xl p-4 mb-5">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="calendar-clock" class="w-4 h-4 text-rose-500"></i>
                            <h3 class="text-xs font-bold uppercase tracking-wide">Programación opcional</h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="text-xs font-bold text-sec">
                                Desde
                                <input type="datetime-local" id="inicioSuspendido" class="input-control w-full mt-1.5 px-3 py-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-sec">
                                Hasta
                                <input type="datetime-local" id="finSuspendido" class="input-control w-full mt-1.5 px-3 py-2 text-sm">
                            </label>
                        </div>
                        <p class="text-xs text-mut mt-2">Hora local del servidor. Completa ambas fechas para programarlo; solo Hasta lo activa de inmediato con vencimiento; deja ambas vacías para modo manual.</p>
                        <p id="suspendidoScheduleMigration" class="hidden text-xs text-rose-600 mt-2">Para habilitar la programación, ejecuta sql/migration_mantenimiento_programado.sql.</p>
                    </div>
                    <div id="editorSuspendido" class="hidden space-y-4 pt-4 border-t" style="border-color: var(--border-color);">
                        <div class="flex flex-wrap gap-2">
                            <span class="text-xs font-bold text-mut uppercase self-center mr-1">Plantillas:</span>
                            <button type="button" class="btn-surface px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer"
                                    onclick="applyTemplate('msgSuspendido', 'El servicio se encuentra temporalmente suspendido por vencimiento de cuota. Comuníquese con administración para regularizar.')">
                                Vencimiento de cuota
                            </button>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-sec uppercase mb-2">Mensaje de suspensión</label>
                            <textarea id="msgSuspendido" rows="3" class="w-full input-control py-3 px-4 resize-none text-base"
                                      placeholder="El servicio se encuentra suspendido..."></textarea>
                        </div>
                        <button type="button" id="btnSaveMsgSuspendido"
                                class="bg-red-600 hover:bg-red-700 text-white font-bold px-6 py-3 rounded-xl uppercase text-sm inline-flex items-center gap-2 transition cursor-pointer shadow-sm">
                            <i data-lucide="save" class="w-4 h-4"></i> Guardar Mensaje
                        </button>
                    </div>
                    <div class="mt-5 p-4 bg-rose-500/10 border border-rose-500/30 rounded-xl text-sm">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-triangle" class="w-5 h-5 mt-0.5 text-rose-500 shrink-0"></i>
                            <div><strong>Advertencia:</strong> este modo bloquea a todos. Para pruebas usa <strong>Modo Mantenimiento</strong>.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============ TAB: BASE DE DATOS ============ -->
            <div class="tab-panel" data-panel="database">
                <!-- Sección Tabla de Backups en Servidor -->
                <div class="panel-card p-6 mb-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                                <i data-lucide="archive" class="w-5 h-5 text-indigo-500"></i> Respaldos Guardados y Restauración
                            </h2>
                            <p class="text-xs text-mut mt-1">Restaurar reemplaza los datos actuales desactivando temporalmente llaves foráneas y crea un pre-respaldo automático.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="btnCreateServerBackup"
                                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded-xl uppercase text-xs inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="database-backup" class="w-4 h-4"></i> Nuevo Backup BD
                            </button>
                            <button type="button" id="btnRefreshBackups"
                                    class="btn-surface font-bold px-4 py-2 rounded-xl uppercase text-xs inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Actualizar Tabla
                            </button>
                        </div>
                    </div>

                    <div class="surface-box rounded-xl overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b uppercase text-mut" style="border-color: var(--border-color);">
                                    <th class="py-3 px-4 font-bold">Fecha de Backup</th>
                                    <th class="py-3 px-4 font-bold">Archivo</th>
                                    <th class="py-3 px-4 font-bold">Tipo</th>
                                    <th class="py-3 px-4 font-bold">Tamaño</th>
                                    <th class="py-3 px-4 font-bold text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="backupsTableBody">
                                <tr>
                                    <td colspan="5" class="py-5 px-4 text-center text-mut">Cargando respaldos...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tablas protegidas -->
                <div class="panel-card p-6 mb-6">
                    <div class="flex items-center justify-between mb-5">
                        <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                            <i data-lucide="shield-alert" class="w-5 h-5 text-emerald-500"></i> Tablas Protegidas
                        </h2>
                        <button type="button" id="btnRefreshProtectedTables"
                                class="btn-surface font-bold px-4 py-2 rounded-lg uppercase text-xs inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i> Verificar
                        </button>
                    </div>
                    <div id="protectedTablesContainer" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-full text-sm text-mut py-4 text-center">Cargando...</div>
                    </div>
                </div>

                <!-- Gestión de tablas -->
                <div class="panel-card p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                        <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                            <i data-lucide="database" class="w-5 h-5 text-purple-500"></i> Gestión de Tablas
                        </h2>
                        <input type="text" id="tableSearchInput" class="input-control px-4 py-2 text-sm w-full sm:w-64"
                               placeholder="Filtrar tablas...">
                    </div>
                    <div class="flex flex-wrap gap-2.5 mb-4">
                        <button type="button" id="btnLoadTables"
                                class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="list" class="w-4 h-4"></i> Cargar Tablas
                        </button>
                        <button type="button" id="btnFullBackup"
                                class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="hard-drive-download" class="w-4 h-4"></i> Descargar .SQL
                        </button>
                        <button type="button" id="btnExportData"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="download" class="w-4 h-4"></i> Exportar Datos
                        </button>
                        <button type="button" id="btnExportEmpty"
                                class="bg-teal-600 hover:bg-teal-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="file-code" class="w-4 h-4"></i> Exportar Vacía
                        </button>
                        <button type="button" id="btnAnalyzeTables"
                                class="bg-cyan-600 hover:bg-cyan-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="scan-search" class="w-4 h-4"></i> Analizar
                        </button>
                        <button type="button" id="btnOptimizeTables"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="gauge" class="w-4 h-4"></i> Optimizar
                        </button>
                        <button type="button" id="btnDeleteTables"
                                class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm whitespace-nowrap">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Eliminar
                        </button>
                    </div>
                    <div class="select-bar hidden mb-3 px-1 text-xs gap-3 items-center" id="selectBar">
                        <a id="selectAllTables" href="#" class="text-blue-500 hover:underline font-semibold cursor-pointer">Seleccionar todas</a>
                        <span class="text-mut">|</span>
                        <a id="deselectAllTables" href="#" class="text-blue-500 hover:underline font-semibold cursor-pointer">Quitar selección</a>
                    </div>
                    <div class="surface-box rounded-xl scroll-area">
                        <div id="tablesList" class="p-3 text-sm"></div>
                    </div>
                </div>
            </div>

            <!-- ============ TAB: ARCHIVOS ============ -->
            <div class="tab-panel" data-panel="files">
                <div class="panel-card p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                        <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                            <i data-lucide="folder-tree" class="w-5 h-5 text-amber-500"></i> Explorador de Archivos
                        </h2>
                        <input type="text" id="fileSearchInput" class="input-control px-4 py-2 text-sm w-full sm:w-64"
                               placeholder="Buscar en carpeta o cargados...">
                    </div>
                    <div class="breadcrumb surface-box text-mut text-sm mb-4 px-4 py-3 rounded-xl flex gap-2 items-center flex-wrap" id="breadcrumb">
                        <a data-path="" href="#" class="text-blue-500 hover:underline cursor-pointer font-semibold">Raíz del proyecto</a>
                    </div>
                    <div class="surface-box rounded-xl scroll-area">
                        <div id="fileExplorer" class="p-3 text-sm"></div>
                    </div>
                    <div class="mt-4 text-xs text-mut flex items-center gap-2">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        Haz clic en una carpeta para expandirla o en un archivo de texto/configuración para ver o editar (con respaldo automático).
                    </div>
                </div>
            </div>

            <!-- ============ TAB: CONFIGURACIÓN DE CORREO ============ -->
            <div class="tab-panel" data-panel="email">
                <div class="panel-card p-6 mb-6">
                    <div class="mb-5">
                        <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                            <i data-lucide="mail" class="w-5 h-5 text-indigo-500"></i> Configuración SMTP
                        </h2>
                        <p class="text-xs text-mut mt-1">Los cambios se guardan en .env y en la base de datos. .env continúa siendo la configuración activa para los siguientes envíos.</p>
                    </div>
                    <form id="emailConfigForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="emailSmtpHost" class="block text-xs font-bold text-sec uppercase mb-2">Servidor SMTP</label>
                            <input id="emailSmtpHost" name="smtp_host" type="text" maxlength="255" required
                                   class="w-full input-control px-3 py-2.5 text-sm" value="<?php echo s((string)($emailConfig['smtp_host'] ?? '')); ?>"
                                   placeholder="smtp.gmail.com">
                        </div>
                        <div>
                            <label for="emailSmtpPort" class="block text-xs font-bold text-sec uppercase mb-2">Puerto</label>
                            <input id="emailSmtpPort" name="smtp_port" type="number" min="1" max="65535" required
                                   class="w-full input-control px-3 py-2.5 text-sm" value="<?php echo s((string)($emailConfig['smtp_port'] ?? 587)); ?>">
                        </div>
                        <div>
                            <label for="emailSmtpUsername" class="block text-xs font-bold text-sec uppercase mb-2">Usuario SMTP</label>
                            <input id="emailSmtpUsername" name="smtp_username" type="text" maxlength="255" autocomplete="username"
                                   class="w-full input-control px-3 py-2.5 text-sm" value="<?php echo s((string)($emailConfig['smtp_username'] ?? '')); ?>">
                        </div>
                        <div>
                            <label for="emailSmtpPassword" class="block text-xs font-bold text-sec uppercase mb-2">Contraseña SMTP</label>
                            <div class="relative">
                                <input id="emailSmtpPassword" name="smtp_password" type="password" maxlength="4096" autocomplete="new-password"
                                       class="w-full input-control px-3 py-2.5 pr-10 text-sm" value=""
                                       placeholder="Vacío = conservar la contraseña guardada">
                                <button type="button" id="toggleEmailPasswordVisibility"
                                        class="btn-surface absolute right-2 top-1/2 -translate-y-1/2 p-2 rounded-lg"
                                        aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <p id="emailPasswordState" class="text-xs text-mut mt-1"><?php echo !empty($emailConfig['password_set']) ? 'Hay una contraseña configurada; no se muestra y se conserva si dejas el campo vacío.' : 'No hay una contraseña configurada.'; ?></p>
                        </div>
                        <div>
                            <label for="emailSmtpEncryption" class="block text-xs font-bold text-sec uppercase mb-2">Cifrado</label>
                            <select id="emailSmtpEncryption" name="smtp_encryption" class="w-full input-control px-3 py-2.5 text-sm">
                                <option value="tls" <?php echo ($emailConfig['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>STARTTLS (TLS)</option>
                                <option value="ssl" <?php echo ($emailConfig['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                <option value="none" <?php echo ($emailConfig['smtp_encryption'] ?? '') === 'none' ? 'selected' : ''; ?>>Sin cifrado</option>
                            </select>
                        </div>
                        <div>
                            <label for="emailFromAddress" class="block text-xs font-bold text-sec uppercase mb-2">Correo remitente</label>
                            <input id="emailFromAddress" name="from_address" type="email" maxlength="255" required
                                   class="w-full input-control px-3 py-2.5 text-sm" value="<?php echo s((string)($emailConfig['from_address'] ?? '')); ?>">
                        </div>
                        <div>
                            <label for="emailFromName" class="block text-xs font-bold text-sec uppercase mb-2">Nombre remitente</label>
                            <input id="emailFromName" name="from_name" type="text" maxlength="255"
                                   class="w-full input-control px-3 py-2.5 text-sm" value="<?php echo s((string)($emailConfig['from_name'] ?? SITENAME)); ?>">
                        </div>
                        <div>
                            <label for="emailAdminAddress" class="block text-xs font-bold text-sec uppercase mb-2">Correo administrador (opcional)</label>
                            <input id="emailAdminAddress" name="admin_email" type="email" maxlength="255"
                                   class="w-full input-control px-3 py-2.5 text-sm" value="<?php echo s((string)($emailConfig['admin_email'] ?? '')); ?>">
                        </div>
                        <div class="md:col-span-2 flex justify-end pt-2">
                            <button type="submit" id="btnSaveEmailConfig"
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer shadow-sm">
                                <i data-lucide="save" class="w-4 h-4"></i> Guardar configuración
                            </button>
                        </div>
                    </form>
                </div>

                <div class="panel-card p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5 mb-4">
                        <i data-lucide="send" class="w-5 h-5 text-emerald-500"></i> Probar correo
                    </h2>
                    <p class="text-xs text-mut mb-4">Ambas pruebas primero guardan la configuración en .env y en la base de datos; .env se usa como configuración activa.</p>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input id="emailTestRecipient" type="email" maxlength="255" required
                               class="input-control px-3 py-2.5 text-sm flex-1" placeholder="correo@ejemplo.com">
                        <button type="button" id="btnTestEmailConnection"
                                class="btn-surface font-bold px-4 py-2.5 rounded-xl uppercase text-xs inline-flex items-center justify-center gap-2 transition cursor-pointer">
                            <i data-lucide="plug-zap" class="w-4 h-4"></i> Probar conexión
                        </button>
                        <button type="button" id="btnSendTestEmail"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2.5 rounded-xl uppercase text-xs inline-flex items-center justify-center gap-2 transition cursor-pointer">
                            <i data-lucide="send" class="w-4 h-4"></i> Enviar prueba
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- ============ TAB: LICENCIA DE USO ============ -->
            <div class="tab-panel" data-panel="licencia">
                <div class="panel-card p-6 mb-6">
                    <div class="mb-5">
                        <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                            <i data-lucide="shield-check" class="w-5 h-5 text-indigo-500"></i> Estado de la Licencia
                        </h2>
                        <p class="text-xs text-mut mt-1">Información de la licencia activa en el sistema.</p>
                    </div>
                    
                    <div id="licencia-estado-container">
                        <div class="flex items-center gap-3 text-mut">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Cargando estado de la licencia...
                        </div>
                    </div>
                    <!-- Agregar dentro de la TAB LICENCIA, debajo del form de subida -->
                    <div class="mt-4 pt-4 border-t" style="border-color: var(--border-color);">
                        <h3 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5 mb-3">
                            <i data-lucide="file-badge" class="w-5 h-5 text-blue-500"></i> Certificado Oficial
                        </h3>
                        <p class="text-xs text-mut mb-3">Descargue el certificado PDF para sus registros.</p>
                        <a href="<?php echo URLROOT; ?>/mantenimiento/actionGenerarCertificado?print=1" 
                        target="_blank"
                        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs transition shadow-sm">
                            <i data-lucide="printer" class="w-4 h-4"></i> Imprimir Certificado
                        </a>
                    </div>
                </div>

                <div class="panel-card p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5 mb-4">
                        <i data-lucide="upload-cloud" class="w-5 h-5 text-emerald-500"></i> Instalar Nueva Licencia
                    </h2>
                    <p class="text-xs text-mut mb-4">Sube el archivo <code>.lic</code> generado por el proveedor (Llave 1 para activación, Llave 2 para renovación).</p>
                    
                    <form id="form-licencia" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3">
                        <input type="hidden" name="csrf_token" value="<?php echo s($csrfToken); ?>">
                        <input type="file" name="archivo_lic" id="archivo_lic" accept=".lic" required
                            class="input-control px-3 py-2.5 text-sm flex-1 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <button type="submit" id="btn-subir-licencia"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl uppercase text-xs inline-flex items-center justify-center gap-2 transition cursor-pointer shadow-sm">
                            <i data-lucide="key" class="w-4 h-4"></i> Instalar Licencia
                        </button>
                    </form>
                </div>
            </div>

            <!-- ============ TAB: LOGS ============ -->
            <div class="tab-panel" data-panel="logs">
                <div class="panel-card p-6">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-4">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold uppercase tracking-wide flex items-center gap-2.5">
                                <i data-lucide="file-text" class="w-5 h-5 text-indigo-500"></i> Logs del Sistema
                            </h2>
                            <p class="mt-1 flex flex-wrap items-baseline gap-x-1 text-xs text-mut">
                                <span>Archivo:</span>
                                <span id="logFileLabel" class="break-all font-mono text-sec"></span>
                            </p>
                        </div>
                        <div class="flex gap-2 flex-wrap items-center">
                            <select id="logFileSelect" class="input-control px-3 py-2 text-xs font-semibold">
                                <option value="">Archivo más reciente</option>
                            </select>
                            <select id="logLevelFilter" class="input-control px-3 py-2 text-xs font-semibold">
                                <option value="ALL">Todos los niveles</option>
                                <option value="ERROR">ERROR / CRITICAL</option>
                                <option value="WARNING">WARNING / WARN</option>
                                <option value="INFO">INFO</option>
                                <option value="DEBUG">DEBUG</option>
                            </select>
                            <select id="logLinesLimit" class="input-control px-3 py-2 text-xs font-semibold">
                                <option value="100">100 líneas</option>
                                <option value="500" selected>500 líneas</option>
                                <option value="1000">1000 líneas</option>
                            </select>
                            <input type="text" id="logSearchFilter" class="input-control px-3 py-2 text-xs w-40" placeholder="Buscar en log...">
                            <button type="button" id="btnRefreshLogs"
                                    class="btn-surface font-bold px-4 py-2 rounded-lg uppercase text-xs inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Refrescar
                            </button>
                            <button type="button" id="btnAutoRefreshLog"
                                    class="btn-surface font-bold px-4 py-2 rounded-lg uppercase text-xs inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="play" class="w-4 h-4"></i> Auto-Refresco
                            </button>
                            <button type="button" id="btnExportLog"
                                    class="px-4 py-2 rounded-lg uppercase text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="download" class="w-4 h-4"></i> Exportar
                            </button>
                            <button type="button" id="btnCreateLogBackup"
                                    class="px-4 py-2 rounded-lg uppercase text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="archive" class="w-4 h-4"></i> Respaldar
                            </button>
                            <button type="button" id="btnClearLog"
                                    class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-4 py-2 rounded-lg uppercase text-xs inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm">
                                <i data-lucide="trash-2" class="w-4 h-4"></i> Limpiar
                            </button>
                        </div>
                    </div>
                    <div class="surface-box rounded-xl scroll-area" id="logViewer"
                         style="background-color: var(--log-console); max-height: 600px;">
                        <div class="text-mut text-center py-10 text-sm">Cargando log...</div>
                    </div>
                    <p id="logEntriesCount" class="mt-2 text-xs text-mut"></p>

                    <section class="surface-box rounded-xl mt-6 overflow-hidden" aria-labelledby="logBackupsHeading">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 border-b" style="border-color: var(--border-color);">
                            <div>
                                <h3 id="logBackupsHeading" class="text-xs font-bold uppercase tracking-wide flex items-center gap-2">
                                    <i data-lucide="archive" class="w-4 h-4 text-indigo-500"></i> Respaldos de logs
                                </h3>
                                <p class="mt-1 text-xs text-mut">Descarga o elimina los respaldos guardados en la carpeta de logs.</p>
                            </div>
                            <button type="button" id="btnRefreshLogBackups"
                                    class="btn-surface font-bold px-3 py-2 rounded-lg uppercase text-xs inline-flex items-center justify-center gap-1.5 transition cursor-pointer">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Actualizar
                            </button>
                        </div>
                        <div id="logBackupList">
                            <p class="text-mut text-center py-6 text-sm">Cargando respaldos...</p>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ============ TAB: HERRAMIENTAS ============ -->
            <div class="tab-panel" data-panel="tools">
                <div class="panel-card p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wide mb-5 flex items-center gap-2.5">
                        <i data-lucide="zap" class="w-5 h-5 text-blue-500"></i> Limpieza y Acciones Rápidas
                    </h2>
                    <div class="flex flex-wrap items-start gap-3">
                        <button type="button" onclick="loadDiagnostics()"
                                class="btn-surface font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer justify-center shadow-sm">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i> Recargar Diagnóstico
                        </button>
                        <button type="button" id="btnCleanTemp"
                                class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer justify-center shadow-sm">
                            <i data-lucide="sparkles" class="w-4 h-4"></i> Limpiar .tmp / .cache
                        </button>
                        <button type="button" id="btnCleanTmpPdf"
                                class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer justify-center shadow-sm">
                            <i data-lucide="file-x" class="w-4 h-4"></i> Vaciar uploads/tmp_pdf
                        </button>
                        <button type="button" id="btnCleanOldLogs"
                                class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer justify-center shadow-sm">
                            <i data-lucide="history" class="w-4 h-4"></i> Purgar Logs (+14d)
                        </button>
                        <button type="button" id="btnScanOrphans"
                                class="bg-teal-600 hover:bg-teal-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition cursor-pointer justify-center shadow-sm">
                            <i data-lucide="search-x" class="w-4 h-4"></i> Analizar Huérfanos Uploads
                        </button>
                        <a href="<?php echo URLROOT; ?>/" target="_blank"
                           class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition justify-center shadow-sm">
                            <i data-lucide="external-link" class="w-4 h-4"></i> Abrir Sistema
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- MODAL VISOR / EDITOR DE ARCHIVO -->
    <div id="fileEditorModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4">
        <div class="panel-card max-w-3xl w-full p-6 shadow-2xl flex flex-col max-h-[90vh]">
            <div class="flex items-center justify-between gap-3 pb-3 mb-3 border-b" style="border-color: var(--border-color);">
                <div class="min-w-0">
                    <h3 id="fileEditorTitle" class="text-lg font-extrabold truncate">Archivo</h3>
                    <p id="fileEditorMeta" class="text-xs text-mut font-mono"></p>
                </div>
                <button type="button" id="btnCloseFileEditor" class="btn-surface px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">
                    Cerrar
                </button>
            </div>
            <textarea id="fileEditorTextarea" rows="18" class="w-full input-control p-3.5 font-mono text-xs flex-1 resize-y" spellcheck="false"></textarea>
            <div class="flex justify-end gap-3 mt-4 pt-3 border-t" style="border-color: var(--border-color);">
                <button type="button" id="btnSaveFileEditor"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-bold text-xs uppercase inline-flex items-center gap-2 cursor-pointer">
                    <i data-lucide="save" class="w-4 h-4"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </div>

    <script src="<?php echo URL_JS; ?>form-validation.js"></script>
    <script src="<?php echo URL_JS; ?>app-alert.js"></script>
    <script src="<?php echo URL_JS; ?>utils.js"></script>
    <script src="<?php echo URL_JS; ?>login.js"></script>
    <script>
    const URLROOT = <?php echo json_encode(URLROOT, $jsonFlags); ?>;
    const PANEL_URL = <?php echo json_encode(URLROOT . '/mantenimiento', $jsonFlags); ?>;
    const CSRF_TOKEN = <?php echo json_encode($csrfToken, $jsonFlags); ?>;
    const initialConfig = <?php echo json_encode($config, $jsonFlags); ?>;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function escapeAttribute(text) {
        return escapeHtml(text).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function applyTheme(theme) {
        const clean = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', clean);
        try { localStorage.setItem('mantenimiento_theme', clean); } catch (e) {}
        const icon = document.getElementById('themeIcon');
        const label = document.getElementById('themeLabel');
        if (icon) icon.setAttribute('data-lucide', clean === 'dark' ? 'sun' : 'moon');
        if (label) label.textContent = clean === 'dark' ? 'Modo Claro' : 'Modo Oscuro';
        if (window.lucide) lucide.createIcons();
        updateChartTheme();
    }

    function initThemeToggle() {
        const btn = document.getElementById('btnToggleTheme');
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        applyTheme(current);
        if (btn) {
            btn.addEventListener('click', () => {
                const now = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                applyTheme(now);
            });
        }
    }

    function notifyToast(message, type = 'info') {
        AppUtils.showToast(message, type);
    }

    function setLoading(state, text = 'Procesando...') {
        if (state && window.AppUtils && typeof window.AppUtils.showLoading === 'function') {
            window.AppUtils.showLoading(text);
        } else if (!state && window.AppUtils && typeof window.AppUtils.hideLoading === 'function') {
            window.AppUtils.hideLoading();
        }
    }

    function openConfirmModal(title, text, okText = 'Confirmar') {
        return AppAlert.confirm(title, text, {
            confirmButtonText: okText,
            cancelButtonText: 'Cancelar'
        });
    }

    // ===================== LOGS FUNCTIONS (CORREGIDO) =====================
    let currentLogPath = null;
    let currentLogLevel = 'ALL';
    let currentLogLines = 500;
    let logAutoRefreshInterval = null;

    function loadLogsList() {
        const select = document.getElementById('logFileSelect');
        if (!select) return;
            fetch(`${PANEL_URL}/actionListLogs?_t=${Date.now()}`, { 
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    return res.json();
                })
            .then(data => {
                const files = Array.isArray(data) ? data : (data.data || data.logs || []);
                if (Array.isArray(files) && files.length > 0) {
                    select.innerHTML = '<option value="">Archivo más reciente</option>';
                    files.forEach(log => {
                        const opt = document.createElement('option');
                        opt.value = log.path || log.name;
                        opt.textContent = `${log.name} (${log.size_human || log.size || ''})`;
                        select.appendChild(opt);
                    });
                    select.dispatchEvent(new Event('change'));
                } else {
                    select.innerHTML = '<option value="">No hay logs disponibles</option>';
                }
            })
            .catch(err => console.error('loadLogsList:', err));
    }

    function loadLogBackups() {
        const container = document.getElementById('logBackupList');
        if (!container) return;
        container.innerHTML = '<p class="text-mut text-center py-6 text-sm">Cargando respaldos...</p>';
        fetch(`${PANEL_URL}/actionListLogBackups?_t=${Date.now()}`, { cache: 'no-store' })
            .then(res => res.json())
            .then(data => {
                const backups = Array.isArray(data) ? data : (data.data || data.backups || []);
                if (!Array.isArray(backups) || backups.length === 0) {
                    container.innerHTML = '<p class="text-mut text-center py-6 text-sm">No hay respaldos de logs disponibles.</p>';
                    return;
                }
                container.innerHTML = backups.map(b => `
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 border-b hover:bg-mut/5 transition" style="border-color: var(--border-color);">
                        <div class="flex flex-col gap-1 min-w-0">
                            <span class="font-mono text-xs truncate">${escapeHtml(b.name)}</span>
                            <span class="text-xs text-mut">${escapeHtml(b.modified || b.date || '')} · ${escapeHtml(b.size_human || b.size || '')}</span>
                        </div>
                        <div class="flex gap-2 flex-shrink-0">
                            <a href="${PANEL_URL}/actionDownloadLogBackup/${encodeURIComponent(b.name)}" 
                               class="btn-surface font-bold px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1.5 transition cursor-pointer">
                                <i data-lucide="download" class="w-3 h-3"></i> Descargar
                            </a>
                            <button type="button" onclick="deleteLogBackup('${escapeAttribute(b.name)}')"
                                    class="bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                                <i data-lucide="trash-2" class="w-3 h-3"></i> Eliminar
                            </button>
                        </div>
                    </div>
                `).join('');
                if (window.lucide) lucide.createIcons();
            })
            .catch(err => {
                console.error('loadLogBackups:', err);
                container.innerHTML = '<p class="text-red-500 text-center py-6 text-sm">Error de conexión al cargar respaldos</p>';
            });
    }

    function loadLog() {
        const viewer = document.getElementById('logViewer');
        const select = document.getElementById('logFileSelect');
        const levelFilter = document.getElementById('logLevelFilter');
        const linesLimit = document.getElementById('logLinesLimit');
        const searchFilter = document.getElementById('logSearchFilter');
        const countLabel = document.getElementById('logEntriesCount');
        const label = document.getElementById('logFileLabel');

        if (!viewer) { console.warn('loadLog: falta #logViewer'); return; }

        const file = select ? select.value : '';
        const level = levelFilter ? levelFilter.value : 'ALL';
        const lines = linesLimit ? linesLimit.value : '500';
        const search = searchFilter ? searchFilter.value : '';

        currentLogPath = file || null;
        currentLogLevel = level;
        currentLogLines = parseInt(lines, 10) || 500;

        viewer.innerHTML = '<div class="flex items-center justify-center h-64 text-mut"><i data-lucide="loader-2" class="w-8 h-8 animate-spin"></i></div>';
        if (window.lucide) lucide.createIcons();

        const params = new URLSearchParams();
        if (file) params.set('file', file);
        params.set('level', level);
        params.set('lines', currentLogLines);
        if (search) params.set('search', search);
        params.set('_t', Date.now());

        fetch(`${PANEL_URL}/actionReadLog?${params.toString()}`, { cache: 'no-store' })
            .then(res => res.json())
            .then(data => {
                // El backend puede devolver { success, data: [...] } o { success, lines: [...] }
                const lines = data.lines || data.data || (Array.isArray(data) ? data : []);
                if (!data.success && !Array.isArray(lines)) {
                    viewer.innerHTML = `<div class="text-red-400 text-center py-10 text-sm">${escapeHtml(data.message || 'Error al leer el log')}</div>`;
                    return;
                }
                if (!Array.isArray(lines) || lines.length === 0) {
                    viewer.innerHTML = '<div class="text-mut text-center py-10 text-sm">Sin entradas para los filtros actuales.</div>';
                    if (countLabel) countLabel.textContent = '0 líneas';
                    return;
                }
                viewer.innerHTML = lines.map(line => {
                    // Si el backend devuelve objetos { level, timestamp, message }
                    if (typeof line === 'object' && line !== null) {
                        const lvl = (line.level || 'INFO').toUpperCase();
                        const cls = lvl.includes('ERROR') || lvl.includes('CRITICAL') ? 'log-level-error'
                                  : lvl.includes('WARN') ? 'log-level-warning'
                                  : lvl.includes('DEBUG') ? 'log-level-debug' : 'log-level-info';
                        return `
                            <details class="log-entry px-4 py-2">
                                <summary class="flex items-start gap-2 text-xs">
                                    <span class="log-level-badge ${cls}">${escapeHtml(lvl)}</span>
                                    <span class="font-mono text-slate-400 shrink-0">${escapeHtml(line.timestamp || line.time || '')}</span>
                                    <span class="text-slate-200 flex-1 break-words">${escapeHtml(line.message || '')}</span>
                                </summary>
                                ${line.context ? `<pre class="text-[10px] text-slate-400 mt-2 pl-2 border-l-2 border-slate-600">${escapeHtml(typeof line.context === 'string' ? line.context : JSON.stringify(line.context, null, 2))}</pre>` : ''}
                            </details>`;
                    }
                    // Si es string plano, lo pintamos con detección de nivel
                    const cls = line.includes('[ERROR]') || line.includes('[CRITICAL]') || line.includes('[FATAL]') ? 'log-level-error'
                              : line.includes('[WARNING]') || line.includes('[WARN]') ? 'log-level-warning'
                              : line.includes('[DEBUG]') ? 'log-level-debug' : 'log-level-info';
                    const m = line.match(/\[(ERROR|CRITICAL|WARNING|WARN|INFO|DEBUG|FATAL)\]/);
                    const lvl = m ? m[1] : 'INFO';
                    return `<div class="log-entry px-4 py-2 text-xs flex items-start gap-2">
                                <span class="log-level-badge ${cls}">${escapeHtml(lvl)}</span>
                                <span class="text-slate-200 flex-1 break-words font-mono">${escapeHtml(line)}</span>
                            </div>`;
                }).join('');
                if (countLabel) countLabel.textContent = `${lines.length} líneas mostradas`;
                if (label) label.textContent = file || 'Archivo más reciente';
            })
            .catch(err => {
                console.error('loadLog:', err);
                viewer.innerHTML = '<div class="text-red-400 text-center py-10 text-sm">Error de conexión al leer el log.</div>';
            });
    }

    function startLogAutoRefresh() {
        if (logAutoRefreshInterval) return;
        logAutoRefreshInterval = setInterval(() => {
            if (document.getElementById('logViewer') && !document.hidden) loadLog();
        }, 5000);
    }

    function stopLogAutoRefresh() {
        if (logAutoRefreshInterval) { clearInterval(logAutoRefreshInterval); logAutoRefreshInterval = null; }
    }

    window.deleteLogBackup = function(filename) {
        openConfirmModal('Eliminar respaldo', `¿Eliminar el respaldo "${filename}"? Esta acción no se puede deshacer.`, 'Eliminar')
            .then(confirmed => {
                if (!confirmed) return;
                setLoading(true, 'Eliminando...');
                return fetch(`${PANEL_URL}/actionDeleteLogBackup`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ filename, file: filename })
                }).then(res => res.json());
            })
            .then(data => {
                if (!data) return;
                if (data.success) { notifyToast('Respaldo eliminado', 'success'); loadLogBackups(); }
                else notifyToast(data.message || 'Error al eliminar', 'error');
            })
            .catch(() => notifyToast('Error de conexión', 'error'))
            .finally(() => setLoading(false));
    };

    function createLogBackup() {
        setLoading(true, 'Creando respaldo...');
        fetch(`${PANEL_URL}/actionCreateLogBackup`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ file: currentLogPath || '' })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) { notifyToast('Respaldo creado', 'success'); loadLogBackups(); }
            else notifyToast(data.message || 'Error al crear respaldo', 'error');
        })
        .catch(() => notifyToast('Error de conexión', 'error'))
        .finally(() => setLoading(false));
    }

    function clearLog() {
        openConfirmModal('Limpiar log actual', '¿Eliminar todo el contenido del archivo de log actual? Esta acción no se puede deshacer.', 'Sí, limpiar')
            .then(confirmed => {
                if (!confirmed) return;
                setLoading(true, 'Limpiando...');
                return fetch(`${PANEL_URL}/actionClearLog`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ file: currentLogPath || '' })
                }).then(res => res.json());
            })
            .then(data => {
                if (!data) return;
                if (data.success) { notifyToast('Log limpiado', 'success'); loadLog(); }
                else notifyToast(data.message || 'Error al limpiar', 'error');
            })
            .catch(() => notifyToast('Error de conexión', 'error'))
            .finally(() => setLoading(false));
    }

    function exportLog() {
        const params = new URLSearchParams();
        if (currentLogPath) params.set('file', currentLogPath);
        params.set('level', currentLogLevel);
        params.set('lines', currentLogLines);
        const search = document.getElementById('logSearchFilter')?.value || '';
        if (search) params.set('search', search);
        window.open(`${PANEL_URL}/actionExportLog?${params.toString()}`, '_blank');
    }

    function initTabs() {
        const tabsNav = document.getElementById('tabsNav');
        if (!tabsNav) return;
        const btns = tabsNav.querySelectorAll('.tab-btn');
        const panels = document.querySelectorAll('.tab-panel');

        const switchTab = (target) => {
            btns.forEach(b => b.classList.toggle('active', b.dataset.tab === target));
            panels.forEach(p => p.classList.toggle('active', p.dataset.panel === target));

            if (target === 'files' && !currentNodes.length) loadDir('');
            if (target === 'database') {
                loadBackupsList();
                if (!loadedTables.length) loadDatabaseTables();
            }
            if (target === 'logs') {
                loadLogsList();
                loadLogBackups();
                if (!currentLogPath) loadLog();
            }
        };

        btns.forEach(btn => btn.addEventListener('click', () => switchTab(btn.dataset.tab)));

        window.addEventListener('keydown', (e) => {
            if (e.altKey && !e.ctrlKey && !e.metaKey) {
                const map = {
                    '1': 'dashboard', '2': 'mantenimiento', '3': 'database',
                    '4': 'files', '5': 'logs', '6': 'tools', '7': 'email', '8': 'licencia'
                };
                if (map[e.key]) {
                    e.preventDefault();
                    switchTab(map[e.key]);
                }
            }
        });
    }

    /* ===================== CHART & MONITOR ===================== */
    let chartRam = null;
    let chartDisk = null;
    let monitorInterval = null;
    let monitorPaused = false;
    let monitorMs = 5000;
    let historyHydrated = false;
    const ramHistory = [];
    const diskHistory = [];
    const MAX_POINTS = 40;

    try {
        const savedMs = parseInt(localStorage.getItem('mantenimiento_monitor_ms') || '5000', 10);
        if ([3000, 5000, 10000, 30000].includes(savedMs)) monitorMs = savedMs;
    } catch (e) {}

    function initCharts() {
        const ctxRam = document.getElementById('chartRam');
        const ctxDisk = document.getElementById('chartDisk');
        if (!ctxRam || !ctxDisk || !window.Chart) return;

        const gridColor = getComputedStyle(document.documentElement).getPropertyValue('--chart-grid').trim() || 'rgba(0,0,0,.06)';
        const textColor = getComputedStyle(document.documentElement).getPropertyValue('--text-muted').trim() || '#64748b';

        chartRam = new Chart(ctxRam, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'RAM PHP (%)', data: [], borderColor: '#a855f7', backgroundColor: 'rgba(168,85,247,.12)', fill: true, tension: .35, pointRadius: 0, borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 }, callback: v => v + '%' } },
                    x: { display: false }
                },
                animation: { duration: 250 }
            }
        });
        chartDisk = new Chart(ctxDisk, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Disco Usado (%)', data: [], borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.12)', fill: true, tension: .35, pointRadius: 0, borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 }, callback: v => v + '%' } },
                    x: { display: false }
                },
                animation: { duration: 250 }
            }
        });
    }

    function updateChartTheme() {
        if (!chartRam || !chartDisk) return;
        const gridColor = getComputedStyle(document.documentElement).getPropertyValue('--chart-grid').trim();
        const textColor = getComputedStyle(document.documentElement).getPropertyValue('--text-muted').trim();
        [chartRam, chartDisk].forEach(c => {
            c.options.scales.y.grid.color = gridColor;
            c.options.scales.y.ticks.color = textColor;
            c.update('none');
        });
    }

    function renderUploadsBreakdown(folders) {
        const container = document.getElementById('uploadsBreakdown');
        if (!container || !Array.isArray(folders)) return;
        container.innerHTML = folders.map(f => `
            <div class="p-2.5 rounded-lg border" style="border-color: var(--border-color); background: var(--bg-surface);">
                <div class="font-mono font-bold truncate">${escapeHtml(f.name)}</div>
                <div class="font-bold text-sm mt-0.5">${escapeHtml(f.size_human)}</div>
                <div class="text-mut">${Number(f.files || 0)} archivos</div>
            </div>
        `).join('');
    }

    function renderServiceHealth(services) {
        const container = document.getElementById('serviceHealth');
        const updated = document.getElementById('serviceHealthUpdated');
        if (!container || !Array.isArray(services)) return;

        const styles = {
            ok: ['Operativo', 'text-emerald-500', 'bg-emerald-500/15 border-emerald-500/30'],
            warning: ['Aviso', 'text-amber-500', 'bg-amber-500/15 border-amber-500/30'],
            error: ['Error', 'text-rose-500', 'bg-rose-500/15 border-rose-500/30']
        };
        container.innerHTML = services.map(service => {
            const state = styles[service.status] || ['Sin estado', 'text-mut', 'surface-box'];
            return `
                <div class="rounded-xl border p-3 ${state[2]}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold">${escapeHtml(service.name)}</span>
                        <span class="text-xs font-bold ${state[1]}">${state[0]}</span>
                    </div>
                    <div class="text-xs text-mut mt-1.5 break-words">${escapeHtml(service.detail)}</div>
                </div>
            `;
        }).join('');
        if (updated) updated.textContent = `Última comprobación: ${new Date().toLocaleTimeString('es-ES')}`;
    }

    function setMonitorError() {
        const statusEl = document.getElementById('monitorStatus');
        if (statusEl) {
            statusEl.textContent = 'Error al actualizar · se reintentará';
            statusEl.classList.add('text-rose-500');
        }
    }

    function renderSystemOverview(system) {
        const summary = document.getElementById('systemResourceSummary');
        if (!summary || !system) return;

        const cpu = system.cpu_percent === null || typeof system.cpu_percent === 'undefined'
            ? 'N/D'
            : `${system.cpu_percent}%`;
        const ram = system.ram_total_human
            ? `${system.ram_used_human} / ${system.ram_total_human} (${system.ram_percent}%)`
            : 'N/D en este entorno';
        const load = Array.isArray(system.load_average) ? system.load_average.join(' / ') : 'N/D';
        const cores = system.cpu_cores || 'N/D';

        summary.textContent = [
            `${system.os_name || 'SO'} · ${system.hostname || 'host desconocido'}`,
            `CPU ${cpu} · ${cores} núcleos`,
            `RAM SO ${ram}`,
            `Carga 1/5/15 min ${load}`,
            `Uptime ${system.uptime || 'N/D'}`
        ].join(' · ');
    }

    async function fetchMonitor() {
        if (monitorPaused) return;
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/actionMonitor?_t=${Date.now()}`, {
                cache: 'no-store',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Monitor request failed');
            const resp = await res.json();
            if (!resp.success || !resp.data) throw new Error('Monitor response unavailable');
            const d = resp.data;
            const statusEl = document.getElementById('monitorStatus');
            if (statusEl) {
                statusEl.textContent = `actualizando cada ${Math.round(monitorMs / 1000)}s`;
                statusEl.classList.remove('text-rose-500');
            }

            const elRam = document.getElementById('mRam');
            const elRamBar = document.getElementById('mRamBar');
            const elDisk = document.getElementById('mDisk');
            const elDiskBar = document.getElementById('mDiskBar');
            const elDb = document.getElementById('mDb');
            const elDbMeta = document.getElementById('mDbMeta');
            const elUploads = document.getElementById('mUploads');
            const elUptime = document.getElementById('mUptime');

            if (elRam) elRam.textContent = `${d.memory_usage} / ${d.memory_limit}`;
            if (elRamBar) elRamBar.style.width = Math.min(d.memory_percent || 0, 100) + '%';
            if (elDisk) elDisk.textContent = d.disk_free;
            if (elDiskBar) elDiskBar.style.width = Math.min(d.disk_used_percent || 0, 100) + '%';
            if (elDb) elDb.textContent = d.db_status === 'ok' ? `${d.db_latency_ms ?? '-'} ms` : 'Sin conexión';
            if (elDbMeta) elDbMeta.textContent = d.db_status === 'ok'
                ? `BD: ${d.db_size_human || '-'} (${d.db_tables_count ?? 0} tbl)`
                : (d.db_detail || 'No se pudo consultar la base de datos');
            if (elUploads) elUploads.textContent = d.uploads_total_human || '-';
            const loadAvg = d.system && Array.isArray(d.system.load_average) ? d.system.load_average[0] : 'N/D';
            if (elUptime) elUptime.textContent = `Uptime: ${d.uptime_human || '—'} · Carga: ${loadAvg}`;
            renderSystemOverview(d.system);

            if (!historyHydrated && Array.isArray(d.history) && d.history.length > 0) {
                d.history.slice(-MAX_POINTS).forEach(h => {
                    ramHistory.push(Number(h.ram || 0));
                    diskHistory.push(Number(h.disk || 0));
                });
                historyHydrated = true;
            } else {
                ramHistory.push(d.memory_percent || 0); if (ramHistory.length > MAX_POINTS) ramHistory.shift();
                diskHistory.push(d.disk_used_percent || 0); if (diskHistory.length > MAX_POINTS) diskHistory.shift();
            }

            if (chartRam) {
                chartRam.data.labels = ramHistory.map((_, i) => i);
                chartRam.data.datasets[0].data = [...ramHistory];
                chartRam.update('none');
            }
            if (chartDisk) {
                chartDisk.data.labels = diskHistory.map((_, i) => i);
                chartDisk.data.datasets[0].data = [...diskHistory];
                chartDisk.update('none');
            }

            if (Array.isArray(d.uploads_folders)) {
                renderUploadsBreakdown(d.uploads_folders);
            }
            renderServiceHealth(d.services);

            const dp = document.getElementById('diagPhp');
            const dm = document.getElementById('diagMem');
            const dd = document.getElementById('diagDisk');
            if (dp) dp.textContent = d.php_version || '-';
            if (dm) dm.textContent = `${d.memory_usage} / ${d.memory_limit}`;
            if (dd) dd.textContent = d.disk_free;
        } catch (e) {
            setMonitorError();
        }
    }

    function restartMonitorInterval() {
        if (monitorInterval) {
            clearInterval(monitorInterval);
            monitorInterval = null;
        }
        if (!monitorPaused) {
            monitorInterval = setInterval(fetchMonitor, monitorMs);
        }
        const statusEl = document.getElementById('monitorStatus');
        if (statusEl) statusEl.textContent = `actualizando cada ${Math.round(monitorMs / 1000)}s`;
    }

    function startMonitor() {
        monitorPaused = false;
        fetchMonitor();
        restartMonitorInterval();
        const btn = document.getElementById('btnToggleMonitor');
        if (btn) {
            btn.innerHTML = '<i data-lucide="pause" class="w-4 h-4"></i> Pausar';
            if (window.lucide) lucide.createIcons();
        }
    }

    function toggleMonitor() {
        monitorPaused = !monitorPaused;
        const btn = document.getElementById('btnToggleMonitor');
        if (btn) {
            btn.innerHTML = monitorPaused
                ? '<i data-lucide="play" class="w-4 h-4"></i> Reanudar'
                : '<i data-lucide="pause" class="w-4 h-4"></i> Pausar';
            if (window.lucide) lucide.createIcons();
        }
        restartMonitorInterval();
    }

    function initClock() {
        const el = document.getElementById('liveClock');
        if (!el) return;
        const update = () => { el.textContent = new Date().toLocaleTimeString('es-ES'); };
        update();
        setInterval(update, 1000);
    }

    async function loadDiagnostics() {
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/actionDiagnostics?_t=${Date.now()}`, {
                cache: 'no-store',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const resp = await res.json();
            if (resp.success && resp.data) {
                const d = resp.data;
                const elPhp = document.getElementById('diagPhp');
                const elMem = document.getElementById('diagMem');
                const elDisk = document.getElementById('diagDisk');
                if (elPhp) elPhp.textContent = d.php_version || '-';
                if (elMem) elMem.textContent = `${d.memory_usage} / ${d.memory_limit}`;
                if (elDisk) elDisk.textContent = d.disk_free || '-';
                const dbMessage = d.db_status === 'ok'
                    ? `BD ${d.db_latency_ms} ms · ${d.db_size_human}`
                    : `BD con error: ${d.db_detail || 'sin conexión'}`;
                notifyToast(`Diagnóstico: ${dbMessage}`, d.db_status === 'ok' ? 'info' : 'error');
            }
        } catch (e) { console.error(e); }
    }

    /* ===================== ESTADO / MODOS ===================== */
    function applyTemplate(textareaId, text) {
        const el = document.getElementById(textareaId);
        if (el) {
            el.value = text;
            notifyToast('Plantilla cargada en el editor', 'info');
        }
    }

    function renderStatus(config = {}) {
        const toggleMant = document.getElementById('toggleMantenimiento');
        if (!toggleMant) return;
        const mActive = parseInt(config.modo_mantenimiento || 0, 10) === 1;
        toggleMant.checked = mActive;
        updateToggleUI('Mantenimiento', mActive, 'amber', 'wrench');
        const maintenanceStart = parseScheduleDate(config.inicio_mantenimiento_iso);
        const maintenancePending = mActive && maintenanceStart && maintenanceStart > Date.now();
        if (maintenancePending) document.getElementById('badgeMantenimiento').textContent = 'PROGRAMADO';
        const em = document.getElementById('editorMantenimiento');
        if (em) em.classList.toggle('hidden', !mActive);
        const hasExclusion = Boolean(mActive && !maintenancePending && config.bypass_sesion_activo);
        const ei = document.getElementById('exclusionInfo');
        if (ei) ei.classList.toggle('hidden', !mActive || Boolean(maintenancePending));
        const exclusionTitle = document.getElementById('exclusionSessionTitle');
        if (exclusionTitle) exclusionTitle.textContent = hasExclusion ? 'Este navegador está autorizado:' : 'Este navegador no está autorizado:';
        const exclusionMessage = document.getElementById('exclusionSessionMessage');
        if (exclusionMessage) exclusionMessage.textContent = hasExclusion
            ? ' puede continuar; las demás sesiones y equipos quedan bloqueados.'
            : ' solo el navegador autorizado puede continuar; las demás sesiones y equipos quedan bloqueados.';
        const bypassButton = document.getElementById('btnToggleBypass');
        if (bypassButton) {
            bypassButton.dataset.enabled = hasExclusion ? 'true' : 'false';
            bypassButton.textContent = hasExclusion ? 'Revocar acceso de este navegador' : 'Permitir acceso a este navegador';
        }

        const sActive = parseInt(config.modo_suspendido_pago || 0, 10) === 1;
        const ts = document.getElementById('toggleSuspendido');
        if (ts) ts.checked = sActive;
        updateToggleUI('Suspendido', sActive, 'red', 'ban');
        const suspensionStart = parseScheduleDate(config.inicio_suspendido_pago_iso);
        const suspensionPending = sActive && suspensionStart && suspensionStart > Date.now();
        if (suspensionPending) document.getElementById('badgeSuspendido').textContent = 'PROGRAMADO';
        const es = document.getElementById('editorSuspendido');
        if (es) es.classList.toggle('hidden', !sActive);

        const baseTitle = 'Panel de Mantenimiento / Suspendido';
        let newTitle = baseTitle;
        if (mActive) newTitle = `[MANTENIMIENTO] ${baseTitle}`;
        else if (sActive) newTitle = `[SUSPENDIDO] ${baseTitle}`;
        document.title = newTitle;
    }

    function parseScheduleDate(value) {
        if (!value) return null;
        const timestamp = new Date(String(value).replace(' ', 'T')).getTime();
        return Number.isFinite(timestamp) ? timestamp : null;
    }

    function updateToggleUI(type, active, color, iconName) {
        const iconEl = document.getElementById('icon' + type);
        const badgeEl = document.getElementById('badge' + type);
        if (!iconEl || !badgeEl) return;
        if (active && color === 'amber') {
            iconEl.className = 'w-14 h-14 rounded-2xl flex items-center justify-center bg-amber-500/15 text-amber-500 shrink-0 transition';
            badgeEl.className = 'status-badge bg-amber-500/15 text-amber-500 border border-amber-500/30';
            badgeEl.textContent = 'ACTIVO';
        } else if (active && color === 'red') {
            iconEl.className = 'w-14 h-14 rounded-2xl flex items-center justify-center bg-rose-500/15 text-rose-500 shrink-0 transition';
            badgeEl.className = 'status-badge bg-rose-500/15 text-rose-500 border border-rose-500/30';
            badgeEl.textContent = 'ACTIVO';
        } else {
            iconEl.className = 'w-14 h-14 rounded-2xl flex items-center justify-center surface-box text-mut shrink-0 transition';
            badgeEl.className = 'status-badge surface-box text-mut';
            badgeEl.textContent = 'INACTIVO';
        }
        iconEl.innerHTML = `<i data-lucide="${iconName}" class="w-6 h-6"></i>`;
        if (window.lucide) lucide.createIcons();
    }

    async function toggleMantenimiento(checkbox) {
        const activar = checkbox.checked ? 1 : 0;
        const mensaje = document.getElementById('msgMantenimiento').value || 'El sistema está en mantenimiento. Por favor intente más tarde.';
        const programado_desde = document.getElementById('inicioMantenimiento').value;
        const programado_hasta = document.getElementById('finMantenimiento').value;
        if (activar && programado_desde && !programado_hasta) {
            notifyToast('Si defines una fecha de inicio, también debes definir la fecha de fin.', 'error');
            checkbox.checked = false;
            return;
        }
        const confirmed = await openConfirmModal(
            activar ? '¿Activar Modo Mantenimiento?' : '¿Desactivar Modo Mantenimiento?',
            activar
                ? (programado_desde && programado_hasta
                    ? 'El mantenimiento se activará y finalizará en las fechas indicadas. Afecta el sistema y el catálogo.'
                    : programado_hasta
                        ? 'El mantenimiento se activa de inmediato y finalizará en la fecha indicada.'
                        : 'Los demás verán la pantalla de mantenimiento; tu sesión quedará excluida.')
                : 'El sistema y el catálogo volverán a producción.',
            activar ? 'Sí, activar' : 'Sí, desactivar'
        );
        if (!confirmed) { checkbox.checked = !activar; return; }
        setLoading(true, 'Actualizando...');
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/toggleMantenimiento`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ activar, mensaje, programado_desde, programado_hasta, csrf_token: CSRF_TOKEN })
            });
            const result = await res.json();
            setLoading(false);
            if (result.success) { notifyToast(result.message, 'success'); await loadStatus(); }
            else { notifyToast(result.error || result.message || 'Error', 'error'); checkbox.checked = !activar; }
        } catch (e) { setLoading(false); notifyToast('Error de conexión', 'error'); checkbox.checked = !activar; }
    }

    async function toggleBypassSession() {
        const button = document.getElementById('btnToggleBypass');
        const enabled = !button || button.dataset.enabled !== 'true';
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/actionToggleBypass`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ enabled, csrf_token: CSRF_TOKEN })
            });
            const resp = await res.json();
            notifyToast(resp.message || 'Bypass actualizado', resp.success ? 'success' : 'error');
            if (resp.success) await loadStatus();
        } catch (e) {
            notifyToast('Error al alternar bypass', 'error');
        }
    }

    async function toggleSuspendido(checkbox) {
        const activar = checkbox.checked ? 1 : 0;
        const mensaje = document.getElementById('msgSuspendido').value || 'El servicio ha sido suspendido por falta de pago.';
        const programado_desde = document.getElementById('inicioSuspendido').value;
        const programado_hasta = document.getElementById('finSuspendido').value;
        if (activar && programado_desde && !programado_hasta) {
            notifyToast('Si defines una fecha de inicio, también debes definir la fecha de fin.', 'error');
            checkbox.checked = false;
            return;
        }
        const confirmed = await openConfirmModal(
            activar ? '¿Activar Suspensión?' : '¿Desactivar Suspensión?',
            activar
                ? (programado_desde && programado_hasta
                    ? 'La suspensión se activará y finalizará en las fechas indicadas para el sistema y el catálogo.'
                    : programado_hasta
                        ? 'La suspensión se activa de inmediato y finalizará en la fecha indicada.'
                        : 'Bloqueo general por suspensión.')
                : 'El sistema y el catálogo volverán a estar disponibles.',
            activar ? 'Sí, suspender' : 'Sí, reactivar'
        );
        if (!confirmed) { checkbox.checked = !activar; return; }
        setLoading(true, 'Actualizando...');
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/toggleSuspendido`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ activar, mensaje, programado_desde, programado_hasta, csrf_token: CSRF_TOKEN })
            });
            const result = await res.json();
            setLoading(false);
            if (result.success) { notifyToast(result.message, 'success'); await loadStatus(); }
            else { notifyToast(result.error || result.message || 'Error', 'error'); checkbox.checked = !activar; }
        } catch (e) { setLoading(false); notifyToast('Error de conexión', 'error'); checkbox.checked = !activar; }
    }

    async function saveMessage(tipo) {
        const inputId = tipo === 'mantenimiento' ? 'msgMantenimiento' : 'msgSuspendido';
        const mensaje = document.getElementById(inputId).value;
        setLoading(true, 'Guardando...');
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/actualizarMensaje`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ tipo, mensaje, csrf_token: CSRF_TOKEN })
            });
            const result = await res.json();
            setLoading(false);
            if (result.success) notifyToast(result.message, 'success');
            else notifyToast(result.error || result.message || 'Error', 'error');
        } catch (e) { setLoading(false); notifyToast('Error de conexión', 'error'); }
    }

    async function loadStatus() {
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/estado?_t=${Date.now()}`, { cache: 'no-store' });
            const result = await res.json();
            if (result.success && result.data) {
                renderStatus(result.data);
                return result.data;
            }
        } catch (e) {}
        return null;
    }

    async function resetMaintenancePanel() {
        const config = await loadStatus();
        if (!config) {
            notifyToast('No se pudo consultar el estado del mantenimiento.', 'error');
            return;
        }
        if (parseInt(config.modo_mantenimiento || 0, 10) === 1) {
            notifyToast('El mantenimiento sigue activo; no se restablecieron los controles.', 'info');
            return;
        }

        document.getElementById('inicioMantenimiento').value = '';
        document.getElementById('finMantenimiento').value = '';
        notifyToast('Panel reiniciado: suiche apagado y fechas limpiadas.', 'success');
    }

    /* ===================== LICENCIA ===================== */
    function cargarEstadoLicencia() {
        const container = document.getElementById('licencia-estado-container');
        if (!container) return;

        fetch(`${URLROOT}/mantenimiento/actionGetLicencia?_t=${Date.now()}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    const lic = data.data;
                    const p = lic.payload;
                    const hoy = new Date();
                    const vence = new Date(lic.fecha_vencimiento);
                    const diasRestantes = Math.ceil((vence - hoy) / (1000 * 60 * 60 * 24));
                    
                    let badgeClass = 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20';
                    if (diasRestantes <= 0) badgeClass = 'bg-red-500/10 text-red-500 border border-red-500/20';
                    else if (diasRestantes <= 30) badgeClass = 'bg-yellow-500/10 text-yellow-500 border border-yellow-500/20';

                    container.innerHTML = `
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="block text-xs font-bold text-sec uppercase mb-1">Empresa</span>
                                <p class="font-medium">${p.razon_social || 'N/A'}</p>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-sec uppercase mb-1">RIF</span>
                                <p class="font-medium">${p.rif || 'N/A'}</p>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-sec uppercase mb-1">Tipo de Licencia</span>
                                <p class="font-medium"><span class="px-2 py-0.5 rounded text-xs font-bold bg-blue-500/10 text-blue-500 border border-blue-500/20">${lic.tipo}</span></p>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-sec uppercase mb-1">Fecha de Vencimiento</span>
                                <p class="font-medium">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold ${badgeClass}">
                                        ${lic.fecha_vencimiento} (${diasRestantes} días)
                                    </span>
                                </p>
                            </div>
                            <div class="md:col-span-2">
                                <span class="block text-xs font-bold text-sec uppercase mb-1">Install ID</span>
                                <p class="font-mono text-xs text-mut bg-black/20 p-2 rounded">${lic.install_id}</p>
                            </div>
                        </div>
                    `;
                } else {
                    container.innerHTML = `
                        <div class="flex items-center gap-3 p-4 bg-yellow-500/10 border border-yellow-500/20 rounded-xl text-yellow-500">
                            <i data-lucide="alert-triangle" class="w-5 h-5 flex-shrink-0"></i>
                            <div>
                                <strong class="block text-sm">Modo Trial Activo</strong>
                                <span class="text-xs">No se ha detectado ninguna licencia oficial. El sistema expirará en 30 días.</span>
                            </div>
                        </div>
                    `;
                }
                if (window.lucide) lucide.createIcons();
            })
            .catch(err => {
                container.innerHTML = `<div class="text-red-500 text-sm">Error al cargar el estado de la licencia.</div>`;
            });
    }

    function initLicenciaForm() {
        const formLicencia = document.getElementById('form-licencia');
        if (formLicencia) {
            formLicencia.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                // FORZAR EL TOKEN CSRF EN EL FORM DATA
                const csrfInput = this.querySelector('input[name="csrf_token"]');
                if (csrfInput) {
                    formData.set('csrf_token', csrfInput.value);
                } else {
                    formData.set('csrf_token', CSRF_TOKEN);
                }

                const btn = document.getElementById('btn-subir-licencia');
                const originalHtml = btn.innerHTML;
                
                btn.disabled = true;
                btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Verificando...';
                if (window.lucide) lucide.createIcons();

                fetch(`${URLROOT}/mantenimiento/actionSubirLicencia`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }, // Enviar también por cabecera
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        notifyToast(data.message, 'success');
                        cargarEstadoLicencia(); 
                        formLicencia.reset(); 
                    } else {
                        notifyToast(data.message, 'error');
                    }
                })
                .catch(err => {
                    notifyToast('Error de conexión al subir la licencia.', 'error');
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    if (window.lucide) lucide.createIcons();
                });
            });
        }
    }

    // === INICIALIZACIÓN GLOBAL ===
    document.addEventListener('DOMContentLoaded', () => {
        initThemeToggle();
        initClock();
        initTabs();
        initCharts();
        initLicenciaForm();
        cargarEstadoLicencia(); // Cargar estado inicial
        loadStatus();
        startMonitor();
        
        // Attach listeners to buttons
        const btnToggleMonitor = document.getElementById('btnToggleMonitor');
        if (btnToggleMonitor) btnToggleMonitor.addEventListener('click', toggleMonitor);
        
        // Asignación de eventos para los botones de la UI que faltaban
        const btnSaveMsgMant = document.getElementById('btnSaveMsgMantenimiento');
        if (btnSaveMsgMant) btnSaveMsgMant.addEventListener('click', () => saveMessage('mantenimiento'));
        
        const btnSaveMsgSusp = document.getElementById('btnSaveMsgSuspendido');
        if (btnSaveMsgSusp) btnSaveMsgSusp.addEventListener('click', () => saveMessage('suspendido'));

        const btnResetMant = document.getElementById('btnResetMantenimientoPanel');
        if (btnResetMant) btnResetMant.addEventListener('click', resetMaintenancePanel);
        
        const btnToggleBypass = document.getElementById('btnToggleBypass');
        if (btnToggleBypass) btnToggleBypass.addEventListener('click', toggleBypassSession);

        

        // Los demás listeners se pueden agregar según sea necesario...
                // ─── Logs: listeners ───
        document.getElementById('btnRefreshLogs')?.addEventListener('click', () => loadLog());
        document.getElementById('logFileSelect')?.addEventListener('change', () => loadLog());
        document.getElementById('logLevelFilter')?.addEventListener('change', () => loadLog());
        document.getElementById('logLinesLimit')?.addEventListener('change', () => loadLog());
        let logSearchTimer = null;
        document.getElementById('logSearchFilter')?.addEventListener('input', () => {
            clearTimeout(logSearchTimer);
            logSearchTimer = setTimeout(() => loadLog(), 400);
        });
        document.getElementById('btnAutoRefreshLog')?.addEventListener('click', () => {
            const btn = document.getElementById('btnAutoRefreshLog');
            const activo = logAutoRefreshInterval !== null;
            if (activo) {
                stopLogAutoRefresh();
                if (btn) { btn.innerHTML = '<i data-lucide="play" class="w-4 h-4"></i> Auto-Refresco'; }
                notifyToast('Auto-refresco desactivado', 'info');
            } else {
                startLogAutoRefresh();
                if (btn) { btn.innerHTML = '<i data-lucide="pause" class="w-4 h-4"></i> Detener'; }
                notifyToast('Auto-refresco activado (5s)', 'success');
            }
            if (window.lucide) lucide.createIcons();
        });
        document.getElementById('btnExportLog')?.addEventListener('click', exportLog);
        document.getElementById('btnCreateLogBackup')?.addEventListener('click', createLogBackup);
        document.getElementById('btnClearLog')?.addEventListener('click', clearLog);
        document.getElementById('btnRefreshLogBackups')?.addEventListener('click', () => loadLogBackups());
    });
    </script>
</body>
</html>