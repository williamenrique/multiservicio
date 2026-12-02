<?php
$titulo = $data['titulo'] ?? 'Panel de Mantenimiento';
$userLogged = !empty($data['user_logged']);
$isAdmin = !empty($data['is_admin']);
$userName = $data['user_name'] ?? '';
$csrfToken = $data['csrf_token'] ?? csrf_token();
$config = $data['config'] ?? [];
$currentIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$currentUserId = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo s($titulo); ?></title>
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>tailwind.min.css">
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            background: #f1f5f9;
            color: #0f172a;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .panel-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06);
        }

        /* Switch / Toggle independiente con CSS puro */
        .ios-switch {
            position: relative;
            display: inline-flex;
            align-items: center;
            width: 56px;
            height: 30px;
            cursor: pointer;
            user-select: none;
        }
        .ios-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }
        .ios-slider {
            position: absolute;
            inset: 0;
            background-color: #cbd5e1;
            border-radius: 9999px;
            transition: background-color 0.25s ease, box-shadow 0.25s ease;
        }
        .ios-slider::before {
            content: "";
            position: absolute;
            width: 24px;
            height: 24px;
            left: 3px;
            top: 3px;
            background-color: #ffffff;
            border-radius: 9999px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: transform 0.25s ease;
        }
        .ios-switch input:checked + .ios-slider::before {
            transform: translateX(26px);
        }
        .switch-amber input:checked + .ios-slider {
            background-color: #f59e0b;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2);
        }
        .switch-red input:checked + .ios-slider {
            background-color: #dc2626;
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.2);
        }
    </style>
</head>
<body class="min-h-screen py-8 px-4">
    <div class="max-w-4xl mx-auto">
        <?php if (!$userLogged): ?>
            <!-- LOGIN INDEPENDIENTE PARA EL PANEL -->
            <div class="max-w-md mx-auto mt-12">
                <div class="panel-card p-8">
                    <div class="text-center mb-8">
                        <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="shield-check" class="w-8 h-8"></i>
                        </div>
                        <h1 class="text-2xl font-extrabold text-slate-900"><?php echo s($titulo); ?></h1>
                        <p class="text-slate-500 text-sm mt-2">Inicia sesión desde este equipo para administrar el mantenimiento</p>
                    </div>

                    <form id="loginForm" class="space-y-4" action="<?php echo URLROOT; ?>/auth/login" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo s($csrfToken); ?>">

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Usuario</label>
                            <input type="text" name="usuario" id="loginUsuario" required autocomplete="username"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-blue-600 transition"
                                   placeholder="Tu usuario">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Contraseña</label>
                            <input type="password" name="password" id="loginPassword" required autocomplete="current-password"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-blue-600 transition"
                                   placeholder="Tu contraseña">
                        </div>

                        <button type="submit" id="btnLoginSubmit"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl uppercase text-xs flex items-center justify-center gap-2 transition">
                            <i data-lucide="log-in" class="w-4 h-4"></i> Acceder al Panel
                        </button>
                    </form>

                    <div class="mt-6 text-center">
                        <a href="<?php echo URLROOT; ?>/" class="text-slate-500 hover:text-slate-800 text-sm font-medium inline-flex items-center gap-1">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i> Ir al sistema
                        </a>
                    </div>
                </div>
            </div>

        <?php elseif (!$isAdmin): ?>
            <!-- USUARIO SIN PERMISOS -->
            <div class="max-w-md mx-auto mt-12">
                <div class="panel-card p-8 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="lock" class="w-8 h-8"></i>
                    </div>
                    <h1 class="text-2xl font-extrabold text-rose-600">Acceso Denegado</h1>
                    <p class="text-slate-600 mt-2 text-sm">
                        Hola <strong><?php echo s($userName); ?></strong>, tu cuenta no tiene permisos de administrador.
                    </p>
                    <div class="mt-6">
                        <a href="<?php echo URLROOT; ?>/logout"
                           class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-6 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- ENCABEZADO INDEPENDIENTE -->
            <div class="panel-card p-6 mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 mb-2">
                        Consola Independiente de Pruebas
                    </span>
                    <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900"><?php echo s($titulo); ?></h1>
                    <p class="text-slate-500 text-sm mt-1">Bloquea el acceso a los demás usuarios mientras pruebas en este equipo</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-slate-600 text-sm hidden sm:inline">
                        Sesión: <strong><?php echo s($userName); ?></strong>
                    </span>
                    <a href="<?php echo URLROOT; ?>/logout"
                       class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-2.5 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="log-out" class="w-4 h-4"></i> Salir
                    </a>
                </div>
            </div>

            <!-- TARJETAS DE ESTADO -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="panel-card p-6">
                    <div class="flex items-center gap-4">
                        <div id="iconMantenimiento" class="w-14 h-14 rounded-2xl flex items-center justify-center bg-slate-100 text-slate-400 transition">
                            <i data-lucide="wrench" class="w-6 h-6"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-base font-bold text-slate-800">Modo Mantenimiento</h3>
                            <p class="text-slate-500 text-xs mt-1">Oculta el sistema a otros usuarios; excluye tu sesión actual en este equipo.</p>
                        </div>
                        <span id="badgeMantenimiento" class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-slate-100 text-slate-500">
                            INACTIVO
                        </span>
                    </div>
                </div>

                <div class="panel-card p-6">
                    <div class="flex items-center gap-4">
                        <div id="iconSuspendido" class="w-14 h-14 rounded-2xl flex items-center justify-center bg-slate-100 text-slate-400 transition">
                            <i data-lucide="ban" class="w-6 h-6"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-base font-bold text-slate-800">Suspendido por Pago</h3>
                            <p class="text-slate-500 text-xs mt-1">Bloqueo general del servicio para todos los usuarios.</p>
                        </div>
                        <span id="badgeSuspendido" class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-slate-100 text-slate-500">
                            INACTIVO
                        </span>
                    </div>
                </div>
            </div>

            <!-- CONTROL MODO MANTENIMIENTO -->
            <div class="panel-card p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i data-lucide="wrench" class="w-5 h-5 text-amber-600"></i> Modo Mantenimiento
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Al activarlo, se registra tu usuario e IP actuales para que sigas navegando y probando.</p>
                    </div>
                    <label class="ios-switch switch-amber" title="Activar o desactivar Modo Mantenimiento">
                        <input type="checkbox" id="toggleMantenimiento" onchange="toggleMantenimiento(this)">
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <div id="exclusionInfo" class="hidden mb-4 p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-900 text-xs md:text-sm">
                    <div class="flex items-start gap-2">
                        <i data-lucide="shield-check" class="w-4 h-4 mt-0.5 text-emerald-700 shrink-0"></i>
                        <div>
                            <strong>Exclusión activa para pruebas:</strong>
                            Usuario ID <span id="currentUserId" class="font-mono font-bold"></span> e IP <span id="currentIp" class="font-mono font-bold"></span> tienen acceso permitido. Los demás usuarios verán la página de mantenimiento.
                        </div>
                    </div>
                </div>

                <div id="editorMantenimiento" class="hidden space-y-4 pt-4 border-t border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Mensaje que verán los demás usuarios</label>
                        <textarea id="msgMantenimiento" rows="3"
                                  class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-amber-500 transition resize-none"
                                  placeholder="Estamos realizando pruebas y mejoras en el sistema..."></textarea>
                    </div>
                    <div>
                        <button type="button" id="btnSaveMsgMantenimiento"
                                class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                            <i data-lucide="save" class="w-4 h-4"></i> Guardar Mensaje
                        </button>
                    </div>
                </div>
            </div>

            <!-- CONTROL MODO SUSPENDIDO -->
            <div class="panel-card p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i data-lucide="ban" class="w-5 h-5 text-red-600"></i> Suspendido por Pago
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Bloqueo total del servicio.</p>
                    </div>
                    <label class="ios-switch switch-red" title="Activar o desactivar Suspensión por Pago">
                        <input type="checkbox" id="toggleSuspendido" onchange="toggleSuspendido(this)">
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <div id="editorSuspendido" class="hidden space-y-4 pt-4 border-t border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Mensaje de suspensión</label>
                        <textarea id="msgSuspendido" rows="3"
                                  class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 outline-none focus:border-red-600 transition resize-none"
                                  placeholder="El servicio se encuentra suspendido..."></textarea>
                    </div>
                    <div>
                        <button type="button" id="btnSaveMsgSuspendido"
                                class="bg-red-600 hover:bg-red-700 text-white font-bold px-6 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                            <i data-lucide="save" class="w-4 h-4"></i> Guardar Mensaje
                        </button>
                    </div>
                </div>

                <div class="mt-4 p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-900 text-xs md:text-sm">
                    <div class="flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 text-rose-700 shrink-0"></i>
                        <div>
                            <strong>Advertencia:</strong> Al activar la suspensión por pago, se bloquea el acceso general. Para pruebas sin que otros usuarios vean cambios, usa <strong>Modo Mantenimiento</strong>.
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACCIONES RÁPIDAS -->
            <div class="panel-card p-6 mb-6">
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-wide mb-4 flex items-center gap-2">
                    <i data-lucide="zap" class="w-5 h-5 text-blue-600"></i> Acciones Rápidas
                </h2>
                <div class="flex flex-wrap gap-3">
                    <button type="button" onclick="loadStatus()"
                            class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i> Recargar Estado
                    </button>
                    <a href="<?php echo URLROOT; ?>/" target="_blank"
                       class="bg-slate-900 hover:bg-slate-800 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="external-link" class="w-4 h-4"></i> Abrir Sistema (Probar)
                    </a>
                </div>
            </div>

            <!-- ESTADO DE TABLAS PROTEGIDAS -->
            <div class="panel-card p-6 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i data-lucide="shield-alert" class="w-5 h-5 text-emerald-600"></i> Estado de Tablas Protegidas
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Tablas críticas del núcleo bloqueadas contra eliminación masiva</p>
                    </div>
                    <button type="button" id="btnRefreshProtectedTables"
                            class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-2 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition self-start sm:self-auto">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Verificar Tablas
                    </button>
                </div>

                <div id="protectedTablesContainer" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="col-span-full text-xs text-slate-500 py-4 text-center">Cargando estado de tablas protegidas...</div>
                </div>
            </div>

            <!-- HERRAMIENTAS DE SISTEMA: Exportar Base de Datos -->
            <div class="panel-card p-6 mb-6">
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-wide mb-4 flex items-center gap-2">
                    <i data-lucide="database" class="w-5 h-5 text-purple-600"></i> Gestión y Exportación de Base de Datos
                </h2>
                <div class="flex flex-wrap gap-3 mb-4">
                    <button type="button" id="btnLoadTables"
                            class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="list" class="w-4 h-4"></i> Cargar Tablas
                    </button>
                    <button type="button" id="btnExportData"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="download" class="w-4 h-4"></i> Exportar con Datos
                    </button>
                    <button type="button" id="btnExportEmpty"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="file-code" class="w-4 h-4"></i> Exportar Vacía (Estructura)
                    </button>
                    <button type="button" id="btnDeleteTables"
                            class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="trash-2" class="w-4 h-4"></i> Eliminar Tablas
                    </button>
                </div>
                <div class="select-bar" id="selectBar" style="display:none; margin-bottom:10px; font-size:.85rem; gap:8px;">
                    <a id="selectAllTables" href="#" class="text-purple-600 hover:underline cursor-pointer">Seleccionar todas</a>
                    <span>|</span>
                    <a id="deselectAllTables" href="#" class="text-purple-600 hover:underline cursor-pointer">Quitar selección</a>
                </div>
                <div class="tables-list" id="tablesList" style="display:none; max-height:280px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px; padding:12px; font-size:.85rem;"></div>
            </div>

            <!-- HERRAMIENTAS DE SISTEMA: Explorador de Archivos -->
            <div class="panel-card p-6 mb-6">
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-wide mb-4 flex items-center gap-2">
                    <i data-lucide="folder-tree" class="w-5 h-5 text-amber-600"></i> Explorador de Archivos
                </h2>
                <div class="breadcrumb" id="breadcrumb" style="font-size:.85rem; color:#718096; margin-bottom:10px; padding:8px 12px; background:#f7fafc; border-radius:6px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <a data-path="" href="#" class="text-purple-600 hover:underline cursor-pointer">Raíz del proyecto</a>
                </div>
                <div class="file-explorer" id="fileExplorer" style="border:1px solid #e2e8f0; border-radius:8px; max-height:560px; overflow-y:auto; padding:10px; font-size:.88rem;"></div>
            </div>

            <!-- HERRAMIENTAS DE SISTEMA: Gestión de Logs -->
            <div class="panel-card p-6">
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-wide mb-4 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5 text-indigo-600"></i> Gestión de Logs del Sistema
                </h2>
                <div class="flex flex-wrap gap-3 mb-4">
                    <button type="button" id="btnLoadLogs"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i> Cargar Logs
                    </button>
                    <button type="button" id="btnClearAllLogs"
                            class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-5 py-3 rounded-xl uppercase text-xs inline-flex items-center gap-2 transition">
                        <i data-lucide="trash-2" class="w-4 h-4"></i> Limpiar Todos los Logs
                    </button>
                </div>
                <div class="logs-list" id="logsList" style="display:none; max-height:400px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px; padding:12px; font-size:.85rem;"></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL PROPIO DE CONFIRMACIÓN -->
    <div id="customConfirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white border border-slate-200 rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <h3 id="customConfirmTitle" class="text-lg font-extrabold text-slate-900 mb-2">Confirmar acción</h3>
            <p id="customConfirmText" class="text-sm text-slate-600 mb-6"></p>
            <div class="flex justify-end gap-3">
                <button type="button" id="customConfirmCancel"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase transition">
                    Cancelar
                </button>
                <button type="button" id="customConfirmOk"
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase transition">
                    Confirmar
                </button>
            </div>
        </div>
    </div>

    <!-- CONTENEDOR PROPIO DE TOASTS -->
    <div id="fallbackToastContainer" class="fixed top-5 right-5 z-50 space-y-2 pointer-events-none"></div>

    <script src="<?php echo URL_JS; ?>utils.js"></script>
    <script>
    const URLROOT = <?php echo json_encode(URLROOT); ?>;
    const PANEL_URL = <?php echo json_encode(URLROOT . '/mantenimiento'); ?>;
    const CSRF_TOKEN = <?php echo json_encode($csrfToken); ?>;
    const initialConfig = <?php echo json_encode($config, JSON_UNESCAPED_UNICODE); ?>;
    const currentIp = <?php echo json_encode($currentIp); ?>;
    const currentUserId = <?php echo json_encode($currentUserId); ?>;

    function notifyToast(message, type = 'info') {
        if (window.AppUtils && typeof window.AppUtils.showToast === 'function') {
            window.AppUtils.showToast(message, type);
            return;
        }
        const container = document.getElementById('fallbackToastContainer');
        if (!container) return;
        const colorMap = {
            success: 'bg-emerald-600 text-white',
            error: 'bg-rose-600 text-white',
            warning: 'bg-amber-500 text-white',
            info: 'bg-slate-900 text-white'
        };
        const el = document.createElement('div');
        el.className = `px-4 py-3 rounded-xl shadow-lg text-xs font-bold pointer-events-auto transition ${colorMap[type] || colorMap.info}`;
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => el.remove(), 3000);
    }

    function notifyAlert(title, message, type = 'info') {
        if (window.AppUtils && typeof window.AppUtils.showAlert === 'function') {
            window.AppUtils.showAlert(title, message, type);
            return;
        }
        notifyToast(`${title}: ${message}`, type);
    }

    function setLoading(state, text = 'Procesando...') {
        if (state && window.AppUtils && typeof window.AppUtils.showLoading === 'function') {
            window.AppUtils.showLoading(text);
        } else if (!state && window.AppUtils && typeof window.AppUtils.hideLoading === 'function') {
            window.AppUtils.hideLoading();
        }
    }

    function openConfirmModal(title, text, okText = 'Confirmar', okClass = 'bg-blue-600 hover:bg-blue-700 text-white') {
        return new Promise((resolve) => {
            const modal = document.getElementById('customConfirmModal');
            const titleEl = document.getElementById('customConfirmTitle');
            const textEl = document.getElementById('customConfirmText');
            const okBtn = document.getElementById('customConfirmOk');
            const cancelBtn = document.getElementById('customConfirmCancel');

            if (!modal || !titleEl || !textEl || !okBtn || !cancelBtn) {
                resolve(window.confirm(`${title}\n\n${text}`));
                return;
            }

            titleEl.textContent = title;
            textEl.textContent = text;
            okBtn.textContent = okText;
            okBtn.className = `px-5 py-2.5 rounded-xl font-bold text-xs uppercase transition ${okClass}`;

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const cleanup = (result) => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                okBtn.removeEventListener('click', onOk);
                cancelBtn.removeEventListener('click', onCancel);
                resolve(result);
            };

            const onOk = () => cleanup(true);
            const onCancel = () => cleanup(false);

            okBtn.addEventListener('click', onOk);
            cancelBtn.addEventListener('click', onCancel);
        });
    }

    async function enviarLoginJson(usuario, password, force = false) {
        const res = await fetch(`${URLROOT}/auth/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                usuario,
                password,
                force,
                csrf_token: CSRF_TOKEN
            })
        });
        return await res.json();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();

        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const usuario = document.getElementById('loginUsuario').value.trim();
                const password = document.getElementById('loginPassword').value;
                const btn = document.getElementById('btnLoginSubmit');
                const originalHtml = btn ? btn.innerHTML : '';

                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = 'Validando...';
                }
                setLoading(true, 'Iniciando sesión...');

                try {
                    let result = await enviarLoginJson(usuario, password, false);

                    if (!result.success && result.session_exists) {
                        setLoading(false);
                        const forceLogin = await openConfirmModal(
                            'Sesión activa detectada',
                            `${result.error || 'Ya tienes una sesión abierta.'} ¿Deseas continuar e iniciar sesión aquí?`,
                            'Sí, continuar',
                            'bg-blue-600 hover:bg-blue-700 text-white'
                        );
                        if (!forceLogin) return;
                        setLoading(true, 'Iniciando sesión...');
                        result = await enviarLoginJson(usuario, password, true);
                    }

                    setLoading(false);

                    if (result.success) {
                        notifyToast('Sesión iniciada correctamente', 'success');
                        window.location.href = PANEL_URL;
                    } else {
                        let errMsg = result.error || result.message || 'Credenciales inválidas';
                        if (result.errors && typeof result.errors === 'object') {
                            const firstErr = Object.values(result.errors)[0];
                            if (firstErr) errMsg = firstErr;
                        }
                        notifyAlert('Error al iniciar sesión', errMsg, 'error');
                    }
                } catch (err) {
                    setLoading(false);
                    notifyAlert('Error de conexión', 'No se pudo procesar el inicio de sesión.', 'error');
                } finally {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                        if (window.lucide) lucide.createIcons();
                    }
                }
            });
            return;
        }

        const ipEl = document.getElementById('currentIp');
        const uidEl = document.getElementById('currentUserId');
        if (ipEl) ipEl.textContent = currentIp;
        if (uidEl) uidEl.textContent = currentUserId || 'N/A';

        const msgMant = document.getElementById('msgMantenimiento');
        const msgSusp = document.getElementById('msgSuspendido');
        if (msgMant) msgMant.value = initialConfig.mensaje_mantenimiento || '';
        if (msgSusp) msgSusp.value = initialConfig.mensaje_suspendido || '';

        renderStatus(initialConfig);

        const btnSaveMant = document.getElementById('btnSaveMsgMantenimiento');
        const btnSaveSusp = document.getElementById('btnSaveMsgSuspendido');
        if (btnSaveMant) btnSaveMant.addEventListener('click', () => saveMessage('mantenimiento'));
        if (btnSaveSusp) btnSaveSusp.addEventListener('click', () => saveMessage('suspendido'));

        // Cargar estado de tablas protegidas al iniciar
        loadProtectedTablesStatus();
        const btnRefreshProtected = document.getElementById('btnRefreshProtectedTables');
        if (btnRefreshProtected) {
            btnRefreshProtected.addEventListener('click', loadProtectedTablesStatus);
        }

        // Inicializar explorador de archivos
        const $explorer = document.getElementById('fileExplorer');
        if ($explorer) {
            updateBreadcrumb('');
            loadDir('');
        }

        // Botones de base de datos
        const btnLoadTables = document.getElementById('btnLoadTables');
        const btnExportData = document.getElementById('btnExportData');
        const btnExportEmpty = document.getElementById('btnExportEmpty');
        const btnDeleteTables = document.getElementById('btnDeleteTables');
        const selectAllTables = document.getElementById('selectAllTables');
        const deselectAllTables = document.getElementById('deselectAllTables');

        if (btnLoadTables) btnLoadTables.addEventListener('click', loadDatabaseTables);
        if (btnExportData) btnExportData.addEventListener('click', function() { exportTables(true); });
        if (btnExportEmpty) btnExportEmpty.addEventListener('click', function() { exportTables(false); });
        if (btnDeleteTables) btnDeleteTables.addEventListener('click', deleteTablesSubmit);
        if (selectAllTables) {
            selectAllTables.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.table-check:not(:disabled)').forEach(cb => cb.checked = true);
            });
        }
        if (deselectAllTables) {
            deselectAllTables.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.table-check').forEach(cb => cb.checked = false);
            });
        }
    });

    function renderStatus(config = {}) {
        const toggleMant = document.getElementById('toggleMantenimiento');
        if (!toggleMant) return;

        const mActive = parseInt(config.modo_mantenimiento || 0, 10) === 1;
        toggleMant.checked = mActive;
        updateToggleUI('Mantenimiento', mActive, 'amber', 'wrench');
        document.getElementById('editorMantenimiento').classList.toggle('hidden', !mActive);

        const hasExclusion = Boolean(
            mActive && (
                config.ip_excluida_mantenimiento ||
                config.usuario_excluido_mantenimiento ||
                currentUserId
            )
        );
        document.getElementById('exclusionInfo').classList.toggle('hidden', !hasExclusion);

        const sActive = parseInt(config.modo_suspendido_pago || 0, 10) === 1;
        document.getElementById('toggleSuspendido').checked = sActive;
        updateToggleUI('Suspendido', sActive, 'red', 'ban');
        document.getElementById('editorSuspendido').classList.toggle('hidden', !sActive);
    }

    function updateToggleUI(type, active, color, iconName) {
        const iconEl = document.getElementById('icon' + type);
        const badgeEl = document.getElementById('badge' + type);
        if (!iconEl || !badgeEl) return;

        const activeStyles = {
            amber: {
                icon: 'w-14 h-14 rounded-2xl flex items-center justify-center bg-amber-100 text-amber-600 transition',
                badge: 'px-3 py-1 rounded-full text-xs font-bold uppercase bg-amber-100 text-amber-700'
            },
            red: {
                icon: 'w-14 h-14 rounded-2xl flex items-center justify-center bg-red-100 text-red-600 transition',
                badge: 'px-3 py-1 rounded-full text-xs font-bold uppercase bg-red-100 text-red-700'
            }
        };

        if (active && activeStyles[color]) {
            iconEl.className = activeStyles[color].icon;
            badgeEl.className = activeStyles[color].badge;
            badgeEl.textContent = 'ACTIVO';
        } else {
            iconEl.className = 'w-14 h-14 rounded-2xl flex items-center justify-center bg-slate-100 text-slate-400 transition';
            badgeEl.className = 'px-3 py-1 rounded-full text-xs font-bold uppercase bg-slate-100 text-slate-500';
            badgeEl.textContent = 'INACTIVO';
        }

        iconEl.innerHTML = `<i data-lucide="${iconName}" class="w-6 h-6"></i>`;
        if (window.lucide) lucide.createIcons();
    }

    async function toggleMantenimiento(checkbox) {
        const activar = checkbox.checked ? 1 : 0;
        const mensaje = document.getElementById('msgMantenimiento').value ||
            'El sistema está en mantenimiento. Por favor intente más tarde.';

        const confirmed = await openConfirmModal(
            activar ? '¿Activar Modo Mantenimiento?' : '¿Desactivar Modo Mantenimiento?',
            activar
                ? 'Los demás usuarios verán la pantalla de mantenimiento; tu sesión e IP en este equipo quedarán excluidas para pruebas.'
                : 'El sistema volverá a estar disponible para todos los usuarios.',
            activar ? 'Sí, activar' : 'Sí, desactivar',
            activar ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-slate-700 hover:bg-slate-800 text-white'
        );

        if (!confirmed) {
            checkbox.checked = !activar;
            return;
        }

        setLoading(true, 'Actualizando modo mantenimiento...');
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/toggleMantenimiento`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    activar,
                    mensaje,
                    excluir_usuario_id: activar ? currentUserId : null,
                    excluir_ip: activar ? currentIp : null,
                    csrf_token: CSRF_TOKEN
                })
            });
            const result = await res.json();
            setLoading(false);

            if (result.success) {
                notifyToast(result.message || 'Estado actualizado', 'success');
                await loadStatus();
            } else {
                notifyAlert('Error', result.error || result.message || 'No se pudo cambiar el estado', 'error');
                checkbox.checked = !activar;
            }
        } catch (e) {
            setLoading(false);
            notifyAlert('Error de conexión', 'No se pudo actualizar el estado.', 'error');
            checkbox.checked = !activar;
        }
    }

    async function toggleSuspendido(checkbox) {
        const activar = checkbox.checked ? 1 : 0;
        const mensaje = document.getElementById('msgSuspendido').value ||
            'El servicio ha sido suspendido por falta de pago. Contacte al administrador.';

        const confirmed = await openConfirmModal(
            activar ? '¿Activar Suspensión por Pago?' : '¿Desactivar Suspensión por Pago?',
            activar
                ? 'Esto aplicará bloqueo por suspensión.'
                : 'El servicio volverá a estar disponible.',
            activar ? 'Sí, suspender' : 'Sí, reactivar',
            activar ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-emerald-600 hover:bg-emerald-700 text-white'
        );

        if (!confirmed) {
            checkbox.checked = !activar;
            return;
        }

        setLoading(true, 'Actualizando estado de suspensión...');
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/toggleSuspendido`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    activar,
                    mensaje,
                    csrf_token: CSRF_TOKEN
                })
            });
            const result = await res.json();
            setLoading(false);

            if (result.success) {
                notifyToast(result.message || 'Estado actualizado', 'success');
                await loadStatus();
            } else {
                notifyAlert('Error', result.error || result.message || 'No se pudo cambiar el estado', 'error');
                checkbox.checked = !activar;
            }
        } catch (e) {
            setLoading(false);
            notifyAlert('Error de conexión', 'No se pudo actualizar el estado.', 'error');
            checkbox.checked = !activar;
        }
    }

    async function saveMessage(tipo) {
        const inputId = tipo === 'mantenimiento' ? 'msgMantenimiento' : 'msgSuspendido';
        const mensaje = document.getElementById(inputId).value;

        setLoading(true, 'Guardando mensaje...');
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/actualizarMensaje`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    tipo,
                    mensaje,
                    csrf_token: CSRF_TOKEN
                })
            });
            const result = await res.json();
            setLoading(false);

            if (result.success) {
                notifyToast(result.message || 'Mensaje actualizado', 'success');
            } else {
                notifyAlert('Error', result.error || result.message || 'No se pudo guardar', 'error');
            }
        } catch (e) {
            setLoading(false);
            notifyAlert('Error de conexión', 'No se pudo guardar el mensaje.', 'error');
        }
    }

    async function loadStatus() {
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/estado?_t=${Date.now()}`, {
                cache: 'no-store'
            });
            const result = await res.json();
            if (result.success && result.data) {
                renderStatus(result.data);
            }
        } catch (e) {
            console.error('Error cargando estado:', e);
        }
    }

    /* ===================== ESTADO DE TABLAS PROTEGIDAS ===================== */
    let loadedTables = [];
    let protectedTableNames = [];

    function renderProtectedTablesCards(items) {
        const container = document.getElementById('protectedTablesContainer');
        if (!container) return;

        if (!Array.isArray(items) || items.length === 0) {
            container.innerHTML = '<div class="col-span-full text-xs text-slate-500 py-3">No hay tablas protegidas configuradas.</div>';
            return;
        }

        container.innerHTML = items.map(item => {
            const ok = Boolean(item.exists);
            const statusBadge = ok
                ? '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase bg-emerald-100 text-emerald-700">Protegida • Activa</span>'
                : '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase bg-rose-100 text-rose-700">No encontrada</span>';
            const borderClass = ok ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40';

            return `
                <div class="border ${borderClass} rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-mono text-sm font-bold text-slate-900">${item.table}</div>
                            <p class="text-xs text-slate-600 mt-0.5">${item.description || ''}</p>
                        </div>
                        ${statusBadge}
                    </div>
                    <div class="flex items-center gap-4 text-[11px] text-slate-500 pt-2 border-t border-slate-200/70">
                        <span><strong>Registros:</strong> ${item.rows ?? 0}</span>
                        <span><strong>Motor:</strong> ${item.engine || 'N/A'}</span>
                        <span><strong>Tamaño:</strong> ${item.size_kb ?? 0} KB</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function loadProtectedTablesStatus() {
        const container = document.getElementById('protectedTablesContainer');
        if (container) {
            container.innerHTML = '<div class="col-span-full text-xs text-slate-500 py-3 text-center">Verificando estado de tablas protegidas...</div>';
        }
        try {
            const res = await fetch(`${URLROOT}/mantenimiento/actionProtectedTablesStatus?_t=${Date.now()}`, {
                cache: 'no-store',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const resp = await res.json();
            if (resp.success && Array.isArray(resp.data)) {
                protectedTableNames = resp.data.map(i => i.table);
                renderProtectedTablesCards(resp.data);
            } else if (container) {
                container.innerHTML = `<div class="col-span-full text-xs text-rose-600 py-3">${resp.message || 'No se pudo obtener el estado.'}</div>`;
            }
        } catch (e) {
            if (container) {
                container.innerHTML = '<div class="col-span-full text-xs text-rose-600 py-3">Error de conexión al verificar tablas protegidas.</div>';
            }
        }
    }

    /* ===================== EXPORTAR / ELIMINAR BASE DE DATOS ===================== */
    function loadDatabaseTables() {
        fetch(`${URLROOT}/mantenimiento/actionGetTables`, {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(resp => {
            if (resp.success && Array.isArray(resp.data)) {
                loadedTables = resp.data;
                if (Array.isArray(resp.protected_tables)) {
                    protectedTableNames = resp.protected_tables;
                }
                if (Array.isArray(resp.protected_status)) {
                    renderProtectedTablesCards(resp.protected_status);
                }
                renderTablesList();
            } else {
                notifyToast(resp.message || 'No se pudieron obtener las tablas.', 'warning');
            }
        })
        .catch(() => notifyToast('No se pudo conectar con el servidor.', 'error'));
    }

    function renderTablesList() {
        const $list = document.getElementById('tablesList');
        $list.innerHTML = '';
        loadedTables.forEach(function(t) {
            const isProtected = protectedTableNames.includes(t);
            const div = document.createElement('div');
            div.className = 'table-item';
            div.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 8px;border-bottom:1px solid #f0f0f0;font-size:.85rem';
            div.innerHTML = `
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="checkbox" class="table-check" value="${t}" style="cursor:pointer">
                    <span class="font-mono">${t}</span>
                </label>
                ${isProtected
                    ? '<span style="font-size:.7rem;background:#d1fae5;color:#065f46;padding:2px 8px;border-radius:9999px;font-weight:700;">Protegida (No borrable)</span>'
                    : '<span style="font-size:.7rem;background:#f1f5f9;color:#64748b;padding:2px 8px;border-radius:9999px;">Normal</span>'
                }
            `;
            $list.appendChild(div);
        });
        $list.style.display = 'block';
        document.getElementById('selectBar').style.display = 'flex';
    }

    function getSelectedTables() {
        return Array.from(document.querySelectorAll('.table-check:checked')).map(cb => cb.value);
    }

    function exportTables(withData) {
        const selected = getSelectedTables();
        if (selected.length === 0) {
            notifyToast('Selecciona al menos una tabla para exportar.', 'info');
            return;
        }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `${URLROOT}/mantenimiento/actionExportTables`;
        form.innerHTML = '<input type="hidden" name="tables" value=\'' + JSON.stringify(selected) + '\'>' +
                         '<input type="hidden" name="withData" value="' + (withData ? '1' : '0') + '">' +
                         '<input type="hidden" name="csrf_token" value="' + CSRF_TOKEN + '">';
        document.body.appendChild(form);
        form.submit();
        form.remove();
    }

    function deleteTablesSubmit() {
        const selected = getSelectedTables();
        if (selected.length === 0) {
            notifyToast('Selecciona al menos una tabla para eliminar.', 'info');
            return;
        }
        openConfirmModal(
            '¿Eliminar tablas seleccionadas?',
            'Las tablas marcadas como protegidas serán omitidas automáticamente.',
            'Sí, eliminar',
            'bg-rose-600 hover:bg-rose-700 text-white'
        ).then(function(confirmed) {
            if (!confirmed) return;
            setLoading(true, 'Eliminando tablas...');
            fetch(`${URLROOT}/mantenimiento/actionDeleteTables`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ tables: selected, csrf_token: CSRF_TOKEN })
            })
            .then(res => res.json())
            .then(resp => {
                setLoading(false);
                notifyToast(resp.message, resp.success ? 'success' : 'error');
                if (resp.success) {
                    loadDatabaseTables();
                    loadProtectedTablesStatus();
                }
            })
            .catch(() => {
                setLoading(false);
                notifyToast('No se pudo completar la solicitud.', 'error');
            });
        });
    }

    /* ===================== EXPLORADOR DE ARCHIVOS ===================== */
    let currentPath = "";
    let historyStack = [];
    let forwardStack = [];

    function updateBreadcrumb(path) {
        const $bc = document.getElementById('breadcrumb');
        $bc.innerHTML = '';
        const $home = document.createElement('a');
        $home.href = '#';
        $home.dataset.path = '';
        $home.textContent = 'Raíz del proyecto';
        $home.className = 'text-purple-600 hover:underline cursor-pointer font-semibold';
        $home.onclick = function(e) { e.preventDefault(); navigateTo(''); };
        $bc.appendChild($home);

        if (path) {
            const parts = path.split('/');
            let acc = '';
            parts.forEach(function(p) {
                acc = acc ? acc + '/' + p : p;
                $bc.appendChild(document.createTextNode(' / '));
                const $a = document.createElement('a');
                $a.href = '#';
                $a.dataset.path = acc;
                $a.textContent = p;
                $a.className = 'text-purple-600 hover:underline cursor-pointer';
                $a.onclick = function(e) { e.preventDefault(); navigateTo(acc); };
                $bc.appendChild($a);
            });
        }

        const $nav = document.createElement('span');
        $nav.style.cssText = 'margin-left:auto;display:flex;gap:6px';

        const $back = document.createElement('button');
        $back.type = 'button';
        $back.className = 'px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold disabled:opacity-40';
        $back.title = 'Atrás';
        $back.textContent = '←';
        $back.disabled = historyStack.length === 0;
        $back.onclick = goBack;

        const $fwd = document.createElement('button');
        $fwd.type = 'button';
        $fwd.className = 'px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold disabled:opacity-40';
        $fwd.title = 'Adelante';
        $fwd.textContent = '→';
        $fwd.disabled = forwardStack.length === 0;
        $fwd.onclick = goForward;

        const $up = document.createElement('button');
        $up.type = 'button';
        $up.className = 'px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold disabled:opacity-40';
        $up.title = 'Subir un nivel';
        $up.textContent = '↑';
        $up.disabled = path === '';
        $up.onclick = function() {
            if (!path) return;
            const parts = path.split('/');
            parts.pop();
            navigateTo(parts.join('/'));
        };

        $nav.append($back, $fwd, $up);
        $bc.appendChild($nav);
    }

    function renderTree(nodes, $container) {
        $container.innerHTML = '';
        if (!nodes || nodes.length === 0) {
            $container.innerHTML = '<div style="padding:30px;text-align:center;color:#718096;font-size:.9rem">Esta carpeta está vacía.</div>';
            return;
        }
        nodes.forEach(function(node) {
            const $row = document.createElement('div');
            $row.className = 'tree-item hover:bg-slate-50';
            $row.style.cssText = 'display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:6px;transition:background .15s';

            const $icon = document.createElement('span');
            $icon.style.cssText = 'width:20px;text-align:center';
            $icon.textContent = node.type === 'folder' ? '📁' : '📄';

            const $name = document.createElement('span');
            $name.style.cssText = 'flex:1;word-break:break-all';
            $name.textContent = node.name;

            if (node.type === 'folder') {
                $row.style.cursor = 'pointer';
                $name.className = 'font-semibold text-slate-800';
                $row.append($icon, $name);
                $row.onclick = function(e) {
                    if (e.target.closest('.actions')) return;
                    navigateTo(node.path);
                };
            } else {
                const ext = node.name.split('.').pop().toLowerCase();
                const $extBadge = document.createElement('span');
                $extBadge.style.cssText = 'font-size:.7rem;background:#e2e8f0;color:#64748b;padding:1px 6px;border-radius:10px;margin-left:6px';
                $extBadge.textContent = ext;
                $name.appendChild($extBadge);
                $row.append($icon, $name);
            }

            const $actions = document.createElement('span');
            $actions.className = 'actions';
            $actions.style.cssText = 'display:flex;gap:6px;';

            if (node.protected) {
                const $badge = document.createElement('span');
                $badge.style.cssText = 'font-size:.68rem;background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:9999px;font-weight:700';
                $badge.textContent = 'Protegido';
                $actions.appendChild($badge);
            } else {
                const $renameBtn = document.createElement('button');
                $renameBtn.type = 'button';
                $renameBtn.className = 'px-2 py-1 text-xs rounded bg-amber-50 hover:bg-amber-100 text-amber-700 font-semibold';
                $renameBtn.textContent = 'Renombrar';
                $renameBtn.onclick = function(e) { e.stopPropagation(); handleRename(node); };

                const $deleteBtn = document.createElement('button');
                $deleteBtn.type = 'button';
                $deleteBtn.className = 'px-2 py-1 text-xs rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold';
                $deleteBtn.textContent = 'Eliminar';
                $deleteBtn.onclick = function(e) { e.stopPropagation(); handleDelete(node); };

                $actions.append($renameBtn, $deleteBtn);
            }
            $row.appendChild($actions);
            $container.appendChild($row);
        });
    }

    function navigateTo(relPath, pushHistory) {
        if (pushHistory !== false && currentPath !== relPath) {
            historyStack.push(currentPath);
            forwardStack = [];
        }
        currentPath = relPath || '';
        updateBreadcrumb(currentPath);
        loadDir(currentPath);
    }

    function loadDir(relPath) {
        const $explorer = document.getElementById('fileExplorer');
        $explorer.innerHTML = '<div style="padding:20px;text-align:center;color:#718096">Cargando...</div>';
        fetch(`${URLROOT}/mantenimiento/actionList?path=${encodeURIComponent(relPath)}`, {
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(resp => {
            if (resp.success && Array.isArray(resp.data)) {
                renderTree(resp.data, $explorer);
            } else {
                $explorer.innerHTML = '';
                notifyToast(resp.message || 'No se pudo listar el directorio.', 'warning');
            }
        })
        .catch(() => {
            $explorer.innerHTML = '';
            notifyToast('No se pudo cargar el directorio.', 'error');
        });
    }

    function goBack() {
        if (historyStack.length === 0) return;
        forwardStack.push(currentPath);
        currentPath = historyStack.pop();
        updateBreadcrumb(currentPath);
        loadDir(currentPath);
    }

    function goForward() {
        if (forwardStack.length === 0) return;
        historyStack.push(currentPath);
        currentPath = forwardStack.pop();
        updateBreadcrumb(currentPath);
        loadDir(currentPath);
    }

    function handleDelete(node) {
        openConfirmModal(
            '¿Eliminar ' + (node.type === 'folder' ? 'carpeta' : 'archivo') + '?',
            node.path,
            'Sí, eliminar',
            'bg-rose-600 hover:bg-rose-700 text-white'
        ).then(function(confirmed) {
            if (!confirmed) return;
            const endpoint = node.type === 'folder' ? 'actionDeleteDirectory' : 'actionDeleteFile';
            setLoading(true, 'Eliminando...');
            fetch(`${URLROOT}/mantenimiento/${endpoint}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ path: node.path, csrf_token: CSRF_TOKEN })
            })
            .then(res => res.json())
            .then(resp => {
                setLoading(false);
                notifyToast(resp.message, resp.success ? 'success' : 'error');
                if (resp.success) loadDir(currentPath);
            })
            .catch(() => {
                setLoading(false);
                notifyToast('No se pudo completar.', 'error');
            });
        });
    }

    function handleRename(node) {
        const newName = prompt('Nuevo nombre para "' + node.name + '":', node.name);
        if (!newName) return;
        const cleanName = newName.trim();
        if (!cleanName || cleanName === node.name) return;
        if (/[\\/]/.test(cleanName)) {
            notifyToast('El nombre no puede contener barras', 'error');
            return;
        }
        openConfirmModal(
            'Confirmar renombrado',
            `¿Renombrar "${node.name}" a "${cleanName}"?`,
            'Renombrar',
            'bg-amber-500 hover:bg-amber-600 text-white'
        ).then(function(confirmed) {
            if (!confirmed) return;
            setLoading(true, 'Renombrando...');
            fetch(`${URLROOT}/mantenimiento/actionRename`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ oldPath: node.path, newName: cleanName, csrf_token: CSRF_TOKEN })
            })
            .then(res => res.json())
            .then(resp => {
                setLoading(false);
                notifyToast(resp.message, resp.success ? 'success' : 'error');
                if (resp.success) loadDir(currentPath);
            })
            .catch(() => {
                setLoading(false);
                notifyToast('No se pudo completar.', 'error');
            });
        });
    }

    /* ===================== GESTIÓN DE LOGS ===================== */
    function loadLogs() {
        const $list = document.getElementById('logsList');
        $list.style.display = 'block';
        $list.innerHTML = '<div style="padding:20px;text-align:center;color:#718096">Cargando logs...</div>';
        
        fetch(`${URLROOT}/mantenimiento/actionListLogs`, {
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(resp => {
            if (!resp.success || !resp.data.length) {
                $list.innerHTML = '<div style="padding:20px;text-align:center;color:#718096">No hay archivos de log</div>';
                return;
            }
            
            $list.innerHTML = resp.data.map(log => `
                <div class="log-item" style="display:flex;align-items:center;gap:12px;padding:10px;border-bottom:1px solid #f0f0f0;flex-wrap:wrap;">
                    <div style="flex:1;min-width:200px;">
                        <div class="font-mono text-sm font-bold text-slate-700">${log.name}</div>
                        <div class="text-[10px] text-slate-400 uppercase tracking-wider">${log.modified} · ${log.size_human}</div>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button onclick="readLog('${log.path}')" class="px-3 py-1.5 text-xs font-bold bg-indigo-100 text-indigo-700 rounded hover:bg-indigo-200 transition">Ver</button>
                        <button onclick="exportLog('${log.path}')" class="px-3 py-1.5 text-xs font-bold bg-emerald-100 text-emerald-700 rounded hover:bg-emerald-200 transition">Exportar</button>
                        <button onclick="clearLog('${log.path}', '${log.name}')" class="px-3 py-1.5 text-xs font-bold bg-rose-100 text-rose-700 rounded hover:bg-rose-200 transition">Limpiar</button>
                    </div>
                </div>
            `).join('');
        })
        .catch(() => {
            $list.innerHTML = '<div style="padding:20px;text-align:center;color:#ef4444">Error al cargar logs</div>';
        });
    }

    function readLog(path) {
        const $list = document.getElementById('logsList');
        $list.innerHTML = '<div style="padding:20px;text-align:center;color:#718096">Cargando contenido...</div>';
        
        fetch(`${URLROOT}/mantenimiento/actionReadLog?path=${encodeURIComponent(path)}`, {
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(resp => {
            if (!resp.success) {
                $list.innerHTML = '<div style="padding:20px;text-align:center;color:#ef4444">' + (resp.message || 'Error al leer log') + '</div>';
                return;
            }
            
            const lines = resp.data.map(line => {
                // Resaltar niveles de log
                let color = '#374151';
                if (line.includes('[ERROR]') || line.includes('[CRITICAL]')) color = '#dc2626';
                else if (line.includes('[WARNING]') || line.includes('[WARN]')) color = '#f59e0b';
                else if (line.includes('[INFO]')) color = '#2563eb';
                else if (line.includes('[DEBUG]')) color = '#6b7280';
                
                return `<div style="font-family:monospace;font-size:11px;line-height:1.5;padding:2px 8px;border-bottom:1px solid #f3f4f6;color:${color};white-space:pre-wrap;word-break:break-all;">${escapeHtml(line)}</div>`;
            }).join('');
            
            $list.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid #e2e8f0;">
                    <span class="font-bold text-slate-700">${path}</span>
                    <div style="display:flex;gap:6px;">
                        <button onclick="loadLogs()" class="px-3 py-1.5 text-xs font-bold bg-slate-100 text-slate-700 rounded hover:bg-slate-200 transition">Volver</button>
                        <button onclick="exportLog('${path}')" class="px-3 py-1.5 text-xs font-bold bg-emerald-100 text-emerald-700 rounded hover:bg-emerald-200 transition">Exportar</button>
                        <button onclick="clearLog('${path}', '${path.split('/').pop()}')" class="px-3 py-1.5 text-xs font-bold bg-rose-100 text-rose-700 rounded hover:bg-rose-200 transition">Limpiar</button>
                    </div>
                </div>
                <div style="max-height:300px;overflow-y:auto;background:#1e293b;border-radius:6px;padding:10px;font-family:monospace;font-size:11px;line-height:1.5;color:#e5e7eb;">
                    ${lines || '<div style="color:#6b7280;text-align:center;padding:20px;">Log vacío</div>'}
                </div>
            `;
        })
        .catch(() => {
            $list.innerHTML = '<div style="padding:20px;text-align:center;color:#ef4444">Error al leer log</div>';
        });
    }

    function exportLog(path) {
        window.location.href = `${URLROOT}/mantenimiento/actionExportLog?path=${encodeURIComponent(path)}`;
    }

    function clearLog(path, name) {
        openConfirmModal(
            '¿Limpiar log?',
            `Se vaciará el archivo "${name}". Esta acción no se puede deshacer.`,
            'Sí, limpiar',
            'bg-rose-600 hover:bg-rose-700 text-white'
        ).then(function(confirmed) {
            if (!confirmed) return;
            setLoading(true, 'Limpiando log...');
            fetch(`${URLROOT}/mantenimiento/actionClearLog`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ path: path, csrf_token: CSRF_TOKEN })
            })
            .then(res => res.json())
            .then(resp => {
                setLoading(false);
                notifyToast(resp.message, resp.success ? 'success' : 'error');
                if (resp.success) loadLogs();
            })
            .catch(() => {
                setLoading(false);
                notifyToast('No se pudo completar.', 'error');
            });
        });
    }

    function clearAllLogs() {
        openConfirmModal(
            '¿Limpiar TODOS los logs?',
            'Se eliminarán TODOS los archivos de log del sistema. Esta acción no se puede deshacer.',
            'Sí, eliminar todo',
            'bg-rose-600 hover:bg-rose-700 text-white'
        ).then(function(confirmed) {
            if (!confirmed) return;
            setLoading(true, 'Limpiando todos los logs...');
            fetch(`${URLROOT}/mantenimiento/actionClearAllLogs`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ csrf_token: CSRF_TOKEN })
            })
            .then(res => res.json())
            .then(resp => {
                setLoading(false);
                notifyToast(resp.message, resp.success ? 'success' : 'error');
                if (resp.success) loadLogs();
            })
            .catch(() => {
                setLoading(false);
                notifyToast('No se pudo completar.', 'error');
            });
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Initialize log management buttons
    document.addEventListener('DOMContentLoaded', function() {
        const btnLoadLogs = document.getElementById('btnLoadLogs');
        const btnClearAllLogs = document.getElementById('btnClearAllLogs');
        
        if (btnLoadLogs) btnLoadLogs.addEventListener('click', loadLogs);
        if (btnClearAllLogs) btnClearAllLogs.addEventListener('click', clearAllLogs);
    });
    </script>
</body>
</html>