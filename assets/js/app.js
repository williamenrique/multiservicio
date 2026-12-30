/**
 * APP CORE - UNIFICADO Y LEGIBLE
 * 
 * v2.7 (2026-10-09) — FIX "Mecánico removido" al asignar:
 *   • El valor del mecánico se captura en el evento `change` del select
 *     (dentro de didOpen), no solo en preConfirm. Así el valor persiste
 *     aunque el select se resetee al cerrar el modal.
 *   • Logs de diagnóstico [Taller] para ver exactamente qué se envía.
 *   • Si el select tiene una opción seleccionada con texto válido pero
 *     value vacío, se usa el fallback.
 * 
 * v2.6: preConfirm valida orden.id. Envío redundante id + orden_id.
 * v2.5: Sin location.reload() al asignar mecánico.
 * v2.4: FIX sidebar (overlay + persistencia).
 * v2.3: PollingManager + DashboardCache.
 * v2.2: AppUtils en utils.js (fuente única).
 */

window.currentLoggedInUser = null;

document.addEventListener("DOMContentLoaded", async () => {
    if (typeof AppUtils === 'undefined') {
        console.error('[app.js] CRÍTICO: AppUtils no está definido. Verifica utils.js.');
        return;
    }
    if (typeof PollingManager === 'undefined') {
        console.error('[app.js] CRÍTICO: PollingManager no está definido. Verifica polling.js.');
        return;
    }

    initClock();
    initSidebar();
    initUserDropdown();
    initGlobalSearch();

    const style = document.createElement('style');
    style.textContent = `
        .tippy-box[data-theme~='taller-dark'] {
            background-color: #000000 !important;
            color: #ffffff !important;
            border-radius: 8px !important;
            font-size: 11px !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            border: 1px solid #334155 !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5) !important;
            opacity: 1 !important;
            text-align: center !important;
        }
        .tippy-box[data-theme~='taller-dark'] .tippy-content {
            padding: 6px 10px !important;
            opacity: 1 !important;
            color: #ffffff !important;
        }
        .tippy-box[data-theme~='taller-dark'] .tippy-arrow {
            color: #000000 !important;
            display: block !important;
        }
        @keyframes alert-shake {
            0% { transform: rotate(0deg); }
            25% { transform: rotate(1.5deg); }
            50% { transform: rotate(0deg); }
            75% { transform: rotate(-1.5deg); }
            100% { transform: rotate(0deg); }
        }
        .alert-shake {
            display: inline-block !important;
            animation: alert-shake 0.4s ease-in-out infinite !important;
        }
    `;
    document.head.appendChild(style);

    await fetchLoggedInUserFromDB();
    document.dispatchEvent(new CustomEvent("userLoaded", { detail: window.currentLoggedInUser }));

    const user = window.currentLoggedInUser;
    const isAdmin = user && (parseInt(user.roleId) === 1 || user.role.toUpperCase() === "ADMINISTRADOR");
    const isMecanico = user && user.role.toUpperCase() === "MECANICO";

    if (isAdmin) {
            PollingManager.register('recovery-notifications', initRecoveryNotifications, 15000);
            PollingManager.register('workshop-alerts',        initWorkshopAlerts,        30000);
            PollingManager.register('pedidos-alerts',         initPedidosAlerts,         30000);
            PollingManager.register('credit-notifications',   initCreditNotifications,   30000);
            PollingManager.register('debtors-card',           initDebtorsCard,          180000);
            PollingManager.register('low-stock-notifications',initLowStockNotifications, 60000);
            PollingManager.register('profitability-card',     initProfitabilityCard,    300000);
            PollingManager.register('facturas-abiertas-badge', actualizarBadgeFacturasAbiertas, 15000);
            PollingManager.register('ordenes-activas-badge',   actualizarBadgeOrdenesActivas,   15000);
            PollingManager.register('proveedores-vencimiento', initProveedoresNotifications, 60000);
    } else if (isMecanico) {
            PollingManager.register('workshop-alerts', initWorkshopAlerts, 30000);
            PollingManager.register('pedidos-alerts',  initPedidosAlerts,  30000);
            PollingManager.register('facturas-abiertas-badge', actualizarBadgeFacturasAbiertas, 15000);
            PollingManager.register('ordenes-activas-badge',   actualizarBadgeOrdenesActivas,   15000);
    }

            console.log('[app.js] PollingManager tasks registered:', PollingManager.tasks.map(t => t.name));
    PollingManager.start();
                console.log('[app.js] PollingManager started, running:', PollingManager.running);

                // Ejecutar notificaciones críticas inmediatamente para carga instantánea
                initRecoveryNotifications();
                initWorkshopAlerts();
                initPedidosAlerts();
                initCreditNotifications();
                actualizarBadgeFacturasAbiertas();
                actualizarBadgeOrdenesActivas();
                initProveedoresNotifications();

    renderTopBarUserInfo();
    window.initGlobalTooltips();
});

window.initGlobalTooltips = function () {
    if (typeof tippy === 'function') {
        const elements = document.querySelectorAll('[title]:not([data-tippy-content])');
        if (elements.length > 0) {
            tippy(elements, {
                theme: 'taller-dark',
                arrow: false,
                animation: 'scale',
                touch: false,
                inertia: true
            });
            elements.forEach(el => el.removeAttribute('title'));
        }
    }
};

window.addEventListener("popstate", () => {
    window.location.reload();
});

function initClock() {
    const clockElement = document.getElementById("digitalClock");
    if (clockElement) {
        setInterval(() => {
            const now = new Date();
            clockElement.textContent = now.toLocaleTimeString("es-CO", { hour12: !0 });
        }, 1000);
    }
}

async function fetchLoggedInUserFromDB() {
    try {
        const response = await fetch(`${URLROOT}/auth/getLoggedInUser`);
        if (response.ok) {
            const result = await response.json();
            if (result.success) window.currentLoggedInUser = result.user;
        }
    } catch (error) {
        window.currentLoggedInUser = null;
    }
}

function initUserDropdown() {
    const trigger = document.getElementById("userDropdownTrigger");
    const menu = document.getElementById("userDropdownMenu");

    if (trigger && menu) {
        trigger.addEventListener("click", (e) => {
            e.stopPropagation();
            const isHidden = menu.classList.contains("hidden");
            menu.classList.toggle("hidden", !isHidden);
            isHidden && window.lucide && lucide.createIcons();
        });

        document.addEventListener("click", (e) => {
            if (!menu.contains(e.target) && !trigger.contains(e.target)) {
                menu.classList.add("hidden");
            }
        });

        document.addEventListener("click", (e) => {
            const logoutBtn = e.target.closest(".logout");
            if (logoutBtn) {
                e.preventDefault();
                const url = logoutBtn.href;
                AppUtils.confirmAction(
                    "¿Cerrar Sesión?",
                    "Tu sesión actual terminará.",
                    () => (window.location.href = url),
                    "question",
                    "Sí, salir",
                    "#ef4444"
                );
            }
        });
    }
}

async function renderTopBarUserInfo() {
    const topbarUsername = document.getElementById("topbar-username");
    const topbarUserrole = document.getElementById("topbar-userrole");

    if (topbarUsername && topbarUserrole) {
        const user = window.currentLoggedInUser;
        if (user) {
            topbarUsername.textContent = (user.staffName || user.username || "Usuario").toUpperCase();
            topbarUserrole.textContent = (user.role || "Sin Rol").toUpperCase();
        } else {
            topbarUsername.textContent = "Invitado";
            topbarUserrole.textContent = "Sin Sesión";
        }
        window.lucide && lucide.createIcons();
    }
}

function initSidebar() {
    const btn = document.getElementById("toggleSidebar");
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");

    if (!btn || !sidebar) return;

    const SIDEBAR_KEY = 'taller_sidebar_collapsed';
    const isMobile = () => window.innerWidth < 1024;

    if (!isMobile()) {
        const wasCollapsed = localStorage.getItem(SIDEBAR_KEY) === '1';
        if (wasCollapsed) {
            sidebar.classList.remove('w-64');
            sidebar.classList.add('w-20');
        } else {
            sidebar.classList.remove('w-20');
            sidebar.classList.add('w-64');
        }
    }

    const openMobileSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        if (overlay) {
            overlay.classList.remove('hidden');
            void overlay.offsetWidth;
            overlay.classList.remove('opacity-0');
        }
    };

    const closeMobileSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        if (overlay) {
            overlay.classList.add('opacity-0');
            setTimeout(() => overlay.classList.add('hidden'), 300);
        }
    };

    btn.addEventListener("click", () => {
        if (isMobile()) {
            if (sidebar.classList.contains('-translate-x-full')) {
                openMobileSidebar();
            } else {
                closeMobileSidebar();
            }
        } else {
            const nowCollapsed = !sidebar.classList.contains('w-20');
            if (nowCollapsed) {
                sidebar.classList.remove('w-64');
                sidebar.classList.add('w-20');
            } else {
                sidebar.classList.remove('w-20');
                sidebar.classList.add('w-64');
            }
            localStorage.setItem(SIDEBAR_KEY, nowCollapsed ? '1' : '0');
        }
    });

    if (overlay) {
        overlay.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener("mousedown", (e) => {
        if (isMobile()
            && !sidebar.contains(e.target)
            && !btn.contains(e.target)
            && !sidebar.classList.contains('-translate-x-full')) {
            closeMobileSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeMobileSidebar();
        }
    });
}

async function initRecoveryNotifications() {
    const bellContainer = document.getElementById("recovery-bell-container");
    if (!bellContainer) return;
    try {
        const response = await fetch(`${URLROOT}/auth/getSolicitudes`);
        if (!response.ok) return;
        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) return;

        const result = await response.json();
        if (result.success && result.data.length > 0) {
            bellContainer.classList.remove('hidden');
            bellContainer.innerHTML = `
            <div class="relative group">
                <button onclick="window.location.href='${URLROOT}/recuperar'" class="p-2 bg-amber-500/10 text-amber-500 rounded-lg alert-shake border border-amber-500/20">
                    <i data-lucide="bell-ring" class="w-5 h-5"></i>
                    <span class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-black px-1.5 rounded-full border-2 border-white">${result.data.length}</span>
                </button>
                <div class="hidden group-hover:block absolute top-full right-0 w-64 pt-2 z-50">
                    <div class="bg-black shadow-2xl rounded-xl p-3 border border-slate-700">
                        <p class="text-[10px] font-bold text-white uppercase mb-2">Solicitudes Pendientes</p>
                        <div class="space-y-2">
                            ${result.data.slice(0, 3).map(s => `
                                <div class="text-xs border-b border-slate-700 pb-1">
                                    <p class="font-bold text-white uppercase">${s.username}</p>
                                    <p class="text-white text-[10px] opacity-80">${s.tipo} - ${new Date(s.fecha).toLocaleTimeString()}</p>
                                </div>`).join("")}
                        </div>
                        <a href="${URLROOT}/recuperar" class="block text-center text-[10px] font-bold text-blue-600 mt-2 uppercase hover:underline">Ver todas</a>
                    </div>
                </div>
            </div>`;
            window.lucide && lucide.createIcons();
        } else {
            bellContainer.innerHTML = "";
            bellContainer.classList.add('hidden');
        }
    } catch (error) {
        console.error('[initRecoveryNotifications] Error:', error);
    }
}

async function initCreditNotifications() {
    const container = document.getElementById("credit-notifications-container");
    if (!container) return;
    try {
        const response = await fetch(`${URLROOT}/facturacion/alertasCredito`, {
            headers: { 'Accept': 'application/json' }
        });

        if (response.status === 404) {
            container.classList.add('hidden');
            const dashContainer = document.getElementById("dashboard-overdue-alert");
            if (dashContainer) dashContainer.innerHTML = "";
            return;
        }

        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            container.classList.add('hidden');
            return;
        }

        const result = await response.json();
        if (result.success && result.data.length > 0) {
            container.classList.remove('hidden');
            container.innerHTML = `
            <div class="relative group">
                <button class="p-2 bg-rose-500/10 text-rose-500 rounded-lg alert-shake border border-rose-500/20" title="Créditos Vencidos">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    <span class="absolute -top-1 -right-1 bg-rose-600 text-white text-[10px] font-black px-1.5 rounded-full border-2 border-white">${result.data.length}</span>
                </button>
                <div class="hidden group-hover:block absolute top-full right-0 w-72 pt-2 z-50">
                    <div class="bg-black shadow-2xl rounded-xl p-3 border border-slate-700">
                        <p class="text-[10px] font-bold text-white uppercase mb-2">Cartera Vencida (+15 días)</p>
                        <div class="max-h-60 overflow-y-auto space-y-2 custom-scrollbar">
                            ${result.data.map(v => `
                                <div class="text-xs border-b border-slate-700 pb-2">
                                    <div class="flex justify-between items-start">
                                        <span class="font-bold text-white uppercase truncate w-40">${v.cliente_nombre || 'Sin Nombre'}</span>
                                        <span class="text-rose-600 font-black">${AppUtils.formatCurrency(v.saldo_pendiente)}</span>
                                    </div>
                                    <p class="text-white opacity-70 text-[10px] flex justify-between mt-0.5">
                                        <span>Placa: ${v.placa}</span>
                                        <span>Hace ${Math.floor((new Date() - new Date(v.fecha)) / (1000 * 60 * 60 * 24))} días</span>
                                    </p>
                                </div>`).join("")}
                        </div>
                        <a href="${URLROOT}/reportes" class="block text-center text-[10px] font-bold text-blue-600 mt-2 uppercase hover:underline">Ver Reporte de Cartera</a>
                    </div>
                </div>
            </div>`;

            const dashContainer = document.getElementById("dashboard-overdue-alert");
            if (dashContainer) {
                dashContainer.innerHTML = `
                <div class="bg-rose-50 border-l-4 border-rose-500 p-4 mb-4 rounded-r-xl shadow-sm animate-in fade-in slide-in-from-left duration-700">
                    <div class="flex items-center gap-4">
                        <div class="p-2 bg-rose-500 text-white rounded-lg">
                            <i data-lucide="alert-octagon" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-rose-800 font-black uppercase text-xs tracking-tight">Alerta de Cartera Crítica</h4>
                            <p class="text-rose-700 text-[11px] font-bold">Se detectaron ${result.data.length} créditos que superan los 15 días. Se recomienda iniciar gestión de cobranza.</p>
                        </div>
                    </div>
                </div>`;
            }
            window.lucide && lucide.createIcons();
        } else {
            container.innerHTML = "";
            container.classList.add('hidden');
            const dashContainer = document.getElementById("dashboard-overdue-alert");
            if (dashContainer) dashContainer.innerHTML = "";
        }
            } catch (error) {
                console.error('[initCreditNotifications] Error:', error);
            }
}

async function initLowStockNotifications() {
    const container = document.getElementById("low-stock-notifications-container");
    const dashContainer = document.getElementById("dashboard-stock-alert");
    if (!container && !dashContainer) return;

    try {
        const result = await DashboardCache.get();
        if (!result) return;
        const lowStock = result.lowStock || [];

        if (container && window.currentLoggedInUser && (parseInt(window.currentLoggedInUser.roleId) === 1 || window.currentLoggedInUser.role.toUpperCase() === "ADMINISTRADOR")) {
            if (lowStock.length > 0) {
                container.classList.remove('hidden');
                container.innerHTML = `
                <div class="relative group">
                    <button class="p-2 bg-amber-500/10 text-amber-500 rounded-lg alert-shake border border-amber-500/20" title="Stock Bajo">
                        <i data-lucide="package-search" class="w-5 h-5"></i>
                        <span class="absolute -top-1 -right-1 bg-amber-600 text-white text-[10px] font-black px-1.5 rounded-full border-2 border-white">${lowStock.length}</span>
                    </button>
                    <div class="hidden group-hover:block absolute top-full right-0 w-64 pt-2 z-50">
                        <div class="bg-black shadow-2xl rounded-xl p-3 border border-slate-700 text-left">
                            <p class="text-[10px] font-bold text-white uppercase mb-2 tracking-widest">Stock Crítico</p>
                            <div class="max-h-60 overflow-y-auto space-y-2">
                                ${lowStock.map(p => `<div class="text-xs border-b border-slate-700 pb-1"><p class="font-bold text-white uppercase leading-tight">${p.nombre}</p><p class="text-white opacity-70 text-[10px]">Stock: <span class="text-rose-500 font-black">${p.stock}</span> / Mín: ${p.stock_minimo}</p></div>`).join("")}
                            </div>
                            <a href="${URLROOT}/inventario" class="block text-center text-[10px] font-black text-blue-600 mt-2 uppercase hover:underline">Ver Inventario</a>
                        </div>
                    </div>
                </div>`;
            } else {
                container.innerHTML = "";
                container.classList.add('hidden');
            }
        }

        if (dashContainer) {
            if (lowStock.length > 0) {
                dashContainer.innerHTML = `
                <div class="bg-amber-50 border-l-4 border-amber-500 p-4 mb-4 rounded-r-xl shadow-sm animate-in fade-in slide-in-from-left duration-500">
                    <div class="flex items-center gap-4">
                        <div class="p-2 bg-amber-500 text-white rounded-lg"><i data-lucide="alert-triangle" class="w-5 h-5"></i></div>
                        <div>
                            <h4 class="text-amber-800 font-black uppercase text-xs tracking-tight">Atención: Reposición de Inventario</h4>
                            <p class="text-amber-700 text-[11px] font-bold">Tienes ${lowStock.length} productos por debajo del límite de seguridad.</p>
                        </div>
                    </div>
                </div>`;
            } else dashContainer.innerHTML = "";
        }
        window.lucide && lucide.createIcons();
            } catch (e) {
                console.error('[initLowStockNotifications] Error:', e);
            }
}

async function initDebtorsCard() {
    const container = document.getElementById("dashboard-debtors-card-container");
    if (!container) return;

    try {
        const response = await fetch(`${URLROOT}/facturacion/getDeudoresSummary`, {
            headers: { 'Accept': 'application/json' }
        });

        if (response.status === 404) return;
        if (!response.ok) return;

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) return;

        const result = await response.json();

        if (result.success && result.data.resumen && parseFloat(result.data.resumen.total_deuda) > 0) {
            const totalDeuda = parseFloat(result.data.resumen.total_deuda);
            const cantidadDeudores = parseInt(result.data.resumen.cantidad_deudores);
            const deudores = result.data.lista.filter(v => parseFloat(v.saldo_pendiente) > 0);

            container.innerHTML = `
                <div class="glass-card rounded-2xl border border-rose-100 shadow-sm overflow-hidden animate-in fade-in slide-in-from-top-2 duration-500 h-full flex flex-col">
                    <div class="bg-rose-50/50 px-6 py-4 border-b border-rose-100 flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-rose-500 text-white rounded-lg shadow-sm">
                                <i data-lucide="wallet-cards" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-navy-blue uppercase tracking-tight">Cuentas por Cobrar (Clientes)</h3>
                                <p class="text-xs text-slate-400 font-bold uppercase">${cantidadDeudores} clientes con saldo pendiente</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-black text-rose-600 leading-none">${AppUtils.formatCurrency(totalDeuda)}</p>
                            <p class="text-[11px] font-bold text-rose-400 uppercase tracking-widest mt-1">Total Cartera</p>
                        </div>
                    </div>

                    <div class="flex-1 max-h-[300px] overflow-y-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse">
                            <tbody class="divide-y divide-slate-50">
                                ${deudores.map(v => `
                                    <tr class="hover:bg-slate-50/80 transition-colors group">
                                        <td class="px-6 py-3">
                                            <p class="text-sm font-black ${parseFloat(v.saldo_pendiente) >= 150000 ? 'text-red-600' : (v.cliente_nombre ? 'text-slate-700' : 'text-slate-500')} uppercase group-hover:text-rose-600 transition-colors">${v.cliente_nombre || 'Sin Nombre'}</p>
                                            <p class="text-xs text-slate-400 font-mono font-bold uppercase tracking-tighter">${v.placa || '---'} • ${v.modelo_vehiculo || 'N/A'}</p>
                                        </td>
                                        <td class="px-6 py-3 text-right">
                                            <span class="text-sm font-black ${parseFloat(v.saldo_pendiente) >= 150000 ? 'text-red-600' : 'text-slate-600'}">${AppUtils.formatCurrency(v.saldo_pendiente)}</span>
                                            <p class="text-[11px] text-slate-300 font-bold uppercase">Saldo</p>
                                        </td>
                                        <td class="px-6 py-3 text-right w-20">
                                            <button onclick="window.location.href='${URLROOT}/reportes'" class="p-2 text-slate-300 hover:text-navy-blue transition-colors">
                                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                            </button>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                    <div class="px-6 py-3 bg-slate-50/50 border-t border-slate-100 text-center">
                        <a href="${URLROOT}/reportes" class="text-xs font-black text-blue-600 hover:underline uppercase tracking-widest">
                            Abrir Módulo de Cartera Detallado
                        </a>
                    </div>
                </div>
            `;
            window.lucide && lucide.createIcons();
        } else {
            container.innerHTML = `
                <div class="glass-card rounded-2xl border border-green-100 shadow-sm overflow-hidden animate-in fade-in slide-in-from-top-2 duration-500 h-full flex flex-col">
                    <div class="bg-green-50/50 px-6 py-4 border-b border-green-100 flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-green-500 text-white rounded-lg shadow-sm">
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-navy-blue uppercase tracking-tight">Cuentas por Cobrar (Clientes)</h3>
                                <p class="text-xs text-slate-400 font-bold uppercase">Todo al día</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-black text-green-600 leading-none">${AppUtils.formatCurrency(0)}</p>
                            <p class="text-[11px] font-bold text-green-400 uppercase tracking-widest mt-1">Total Cartera</p>
                        </div>
                    </div>
                    <div class="p-6 text-center flex flex-col items-center justify-center flex-1 min-h-[150px]">
                        <i data-lucide="thumbs-up" class="w-12 h-12 text-green-400 mb-4"></i>
                        <p class="text-sm text-gray-600 font-bold">¡Excelente! No hay deudas pendientes de clientes.</p>
                        <a href="${URLROOT}/reportes" class="mt-4 inline-block text-green-600 hover:underline text-sm font-medium">Ver Reporte de Cartera</a>
                    </div>
                </div>`;
            window.lucide && lucide.createIcons();
        }
    } catch (error) {
        container.innerHTML = `<div class="bg-white p-6 rounded-lg shadow-md border border-gray-200 text-center text-gray-500">Error al cargar datos de deudores.</div>`;
    }
}

async function initProfitabilityCard() {
    const container = document.getElementById("dashboard-profitability-container");
    if (!container) return;

    try {
        const result = await DashboardCache.get();
        if (!result) return;

        if (result.profitability) {
            const p = result.profitability;
            const gastosOperativos = parseFloat(result.gastosMes || 0);
            const totalVentas = parseFloat(p.total_ventas || 0);
            const utilidadBruta = parseFloat(p.utilidad_bruta || 0);
            const utilidadNeta = utilidadBruta - gastosOperativos;

            const margen = totalVentas > 0 ? ((utilidadBruta / totalVentas) * 100).toFixed(1) : 0;

            container.innerHTML = `
                <div class="glass-card rounded-2xl border border-emerald-100 shadow-sm overflow-hidden animate-in fade-in slide-in-from-right-2 duration-500 h-full flex flex-col">
                    <div class="bg-emerald-50/50 px-6 py-4 border-b border-emerald-100 flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-emerald-500 text-white rounded-lg shadow-sm">
                                <i data-lucide="trending-up" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-black text-navy-blue uppercase tracking-tight">Balance de Utilidad Neta</h3>
                                <p class="text-sm text-slate-400 font-bold uppercase">Rendimiento Real del Taller</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-4xl font-black ${utilidadNeta >= 0 ? 'text-emerald-600' : 'text-rose-600'} leading-none">${AppUtils.formatCurrency(utilidadNeta)}</p>
                            <p class="text-xs font-bold ${utilidadNeta >= 0 ? 'text-emerald-400' : 'text-rose-400'} uppercase tracking-widest mt-1">Utilidad Neta Real</p>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-2 flex-1">
                            <span class="text-xs font-black text-slate-400 uppercase">Margen Operativo Bruto</span>
                            <span class="text-base font-black text-emerald-600">${margen}%</span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-full transition-all duration-1000" style="width: ${margen}%"></div>
                        </div>
                        <div class="grid grid-cols-2 gap-x-6 gap-y-4 mt-6 pt-4 border-t border-slate-50">
                            <div class="border-b border-slate-100/50 pb-2">
                                <p class="text-xs font-black text-slate-400 uppercase leading-none mb-1">Total Facturado</p>
                                <p class="text-lg font-bold text-navy-blue">${AppUtils.formatCurrency(totalVentas)}</p>
                            </div>
                            <div class="border-b border-slate-100/50 pb-2">
                                <p class="text-xs font-black text-slate-400 uppercase leading-none mb-1">Costo Repuestos</p>
                                <p class="text-lg font-bold text-rose-500">${AppUtils.formatCurrency(p.total_costos)}</p>
                            </div>
                            <div class="border-b border-slate-100/50 pb-2 col-span-full">
                                <p class="text-xs font-black text-rose-400 uppercase leading-none mb-1">Gastos Operativos (Fijos/Variables)</p>
                                <p class="text-xl font-black text-rose-600">${AppUtils.formatCurrency(gastosOperativos)}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-black text-blue-400 uppercase leading-none mb-1">Ingresos Servicios</p>
                                <p class="text-lg font-bold text-blue-600">${AppUtils.formatCurrency(p.total_servicios)}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-black text-emerald-400 uppercase leading-none mb-1">Ganancia Repuestos</p>
                                <p class="text-lg font-bold text-emerald-600">${AppUtils.formatCurrency(p.ganancia_repuestos)}</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            if (window.lucide) lucide.createIcons();
        } else {
            container.innerHTML = `
                <div class="glass-card rounded-2xl border border-slate-100 shadow-sm overflow-hidden animate-in fade-in slide-in-from-right-2 duration-500 h-full flex flex-col">
                    <div class="bg-slate-50/50 px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-slate-400 text-white rounded-lg shadow-sm">
                                <i data-lucide="trending-up" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-navy-blue uppercase tracking-tight">Utilidad Bruta</h3>
                                <p class="text-xs text-slate-400 font-bold uppercase">Rendimiento de Ventas del Mes</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-black text-slate-600 leading-none">${AppUtils.formatCurrency(0)}</p>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mt-1">Sin Datos</p>
                        </div>
                    </div>
                    <div class="p-6 text-center flex flex-col items-center justify-center flex-1 min-h-[150px]">
                        <i data-lucide="bar-chart-2" class="w-12 h-12 text-slate-300 mb-4"></i>
                        <p class="text-sm text-gray-600 font-bold">No hay datos de ventas para calcular la utilidad este mes.</p>
                    </div>
                </div>`;
        }
            } catch (error) {
                console.error('[initProfitabilityCard] Error:', error);
            }
}

window.iniciarDevolucion = async (ventaId, fecha) => {
    try {
        const res = await fetch(`${URLROOT}/facturacion/getItemsDevolucion/${ventaId}`);
        const data = await res.json();

        if (!data.success || !data.items || data.items.length === 0) {
            return AppUtils.showAlert("Sin Repuestos", "Esta factura no tiene repuestos aptos para devolución (solo se devuelven productos, no servicios).", "info");
        }

        const { value: formValues } = await AppAlert.fire({
            title: 'Procesar Devolución',
            html: `
                <div class="text-left space-y-4 pt-2">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Factura #${ventaId}</p>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Repuesto a Devolver</label>
                        <select id="item-select" class="app-alert-input w-full m-0 text-sm">
                            ${data.items.map(it => `<option value="${it.id}">${it.descripcion} (${AppUtils.formatCurrency(it.precio_unitario)})</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Acción con el Repuesto</label>
                        <select id="destino-select" class="app-alert-input w-full m-0 text-sm">
                            <option value="STOCK">Reingresar al Inventario (Buen estado)</option>
                            <option value="DANADO">Garantía / Dañado (No vuelve al stock)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase mb-1">Motivo de la Devolución</label>
                        <textarea id="motivo-devolucion" class="app-alert-input w-full m-0 text-sm" rows="2" placeholder="Describe el motivo de la devolución..."></textarea>
                    </div>
                </div>`,
            showCancelButton: true,
            confirmButtonText: 'PROCESAR DEVOLUCIÓN',
            confirmButtonColor: '#e11d48',
            preConfirm: () => {
                return {
                    detalle_id: document.getElementById('item-select').value,
                    destino: document.getElementById('destino-select').value,
                    motivo: document.getElementById('motivo-devolucion').value
                }
            }
        });

        if (formValues) {
            AppUtils.showLoading();
            const response = await fetch(`${URLROOT}/facturacion/procesarDevolucion`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ ...formValues, venta_id: ventaId })
            });
            const result = await response.json();
            AppUtils.hideLoading();

            if (result.success) {
                AppUtils.showToast(result.mensaje);
                DashboardCache.invalidate();
                if (typeof updateDashboard === 'function') updateDashboard();
                if (typeof cargarReporte === 'function') cargarReporte();
                if (typeof cargarReporteDetallado === 'function') cargarReporteDetallado();
                if (typeof cargarHistorialDevoluciones === 'function') cargarHistorialDevoluciones();
            } else {
                AppUtils.showAlert("Error", result.mensaje, "error");
            }
        }
    } catch (e) {
        AppUtils.hideLoading();
    }
};

window.cargarTablaRecuperacion = async function () {
    const container = document.getElementById("recovery-list-container");
    if (!container) return;
    const response = await fetch(`${URLROOT}/auth/getSolicitudes`);
    const result = await response.json();
    if (result.success && result.data.length > 0) {
        container.innerHTML = result.data.map(s => {
            const isHash = s.password.startsWith('$');
            return `
            <div class="glass-card p-5 rounded-2xl border-l-4 border-neon-green flex justify-between items-center group transition-all hover:scale-[1.01]">
                <div>
                    <span class="text-[10px] font-black bg-slate-100 text-slate-500 px-2 py-0.5 rounded uppercase">${s.tipo}</span>
                    <h3 class="text-lg font-black text-navy-blue mt-1 uppercase">${s.nombre}</h3>
                    <p class="text-sm text-slate-500 font-medium">Usuario: <span class="text-blue-600">${s.username}</span> | Cédula: ${s.cedula}</p>
                    <p class="text-[10px] text-slate-400 font-bold mt-1"><i data-lucide="calendar" class="w-3 h-3 inline"></i> ${new Date(s.fecha).toLocaleString()}</p>
                    <div class="mt-3 flex flex-col gap-2">
                        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 p-2 rounded-xl w-fit">
                            <span class="text-[9px] font-black text-slate-400 uppercase ml-1">${isHash ? 'Estado:' : 'Clave actual:'}</span>
                            <input type="${isHash ? 'text' : 'password'}" value="${isHash ? 'RESETEAR CLAVE' : s.password}" readonly class="bg-transparent border-none text-xs font-bold ${isHash ? 'text-rose-500' : 'text-navy-blue'} w-32 outline-none p-0 h-auto" id="pass-${s.id}">
                            ${!isHash ? `
                                <button onclick="togglePassVisibility(${s.id})" class="p-1 hover:bg-slate-200 rounded-md transition-colors text-slate-500">
                                    <i data-lucide="eye" class="w-4 h-4" id="icon-${s.id}"></i>
                                </button>` : ''}
                        </div>
                        <button onclick="resetearClaveSolicitud(${s.user_id}, ${s.id})" class="text-[10px] font-black text-blue-600 uppercase hover:underline flex items-center gap-1 ml-1">
                            <i data-lucide="key-round" class="w-3 h-3"></i> Asignar nueva clave temporal
                        </button>
                    </div>
                </div>
                <button onclick="confirmarSolicitud(${s.id})" class="flex items-center gap-2 bg-navy-blue text-white px-4 py-2 rounded-xl font-bold text-xs hover:bg-neon-green hover:text-black transition-all shadow-lg shadow-navy-blue/20">
                    <i data-lucide="check-circle" class="w-4 h-4"></i> COMPROBADO
                </button>
            </div>`}).join("");
    } else {
        container.innerHTML = '<div class="text-center py-20 opacity-40"><i data-lucide="shield-check" class="w-20 h-20 mx-auto mb-4"></i><p class="font-bold uppercase tracking-widest">No hay solicitudes pendientes</p></div>';
    }
    window.lucide && lucide.createIcons();
};

window.togglePassVisibility = function (id) {
    const input = document.getElementById(`pass-${id}`);
    const icon = document.getElementById(`icon-${id}`);
    const isPass = input.type === "password";
    input.type = isPass ? "text" : "password";
    icon.setAttribute("data-lucide", isPass ? "eye-off" : "eye");
    window.lucide && lucide.createIcons();
};

window.resetearClaveSolicitud = async function (userId, solicitudId) {
    const { value: newPassword } = await AppAlert.fire({
        title: 'Asignar Nueva Clave',
        input: 'password',
        inputAttributes: {
            'data-password-policy': 'required',
            autocomplete: 'new-password'
        },
        inputLabel: 'Escribe la nueva contraseña para el usuario',
        inputPlaceholder: 'Mín. 6 caracteres, mayúscula y #, $, @ o *',
        showCancelButton: true,
        confirmButtonText: 'Cambiar y Notificar',
        confirmButtonColor: '#10b981',
        inputValidator: (value) => {
            const result = AppValidation.analyzePassword(value);
            return result.errors[0] || undefined;
        }
    });

    if (newPassword) {
        try {
            AppUtils.showLoading('Actualizando...');
            const response = await fetch(`${URLROOT}/auth/resetearClaveAdmin`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": CSRF_TOKEN
                },
                body: JSON.stringify({ user_id: userId, password: newPassword })
            });
            const result = await response.json();
            AppUtils.hideLoading();

            if (result.success) {
                await AppUtils.showAlert("¡Hecho!", `La clave ha sido cambiada a: ${newPassword}. Entrégala al usuario.`, "success");
                confirmarSolicitud(solicitudId);
            } else {
                AppUtils.showAlert("Error", result.error || "No se pudo cambiar la clave", "error");
            }
        } catch (e) {
            AppUtils.hideLoading();
        }
    }
};

window.confirmarSolicitud = async function (id) {
    const response = await fetch(`${URLROOT}/auth/eliminarSolicitud/${id}`, {
        method: "POST",
        headers: { "X-CSRF-TOKEN": CSRF_TOKEN }
    });
    if ((await response.json()).success) {
        AppUtils.showToast("Solicitud procesada");
        cargarTablaRecuperacion();
        initRecoveryNotifications();
    }
};

function initGlobalSearch() {
    const input = document.getElementById('globalSearchInput');
    const results = document.getElementById('globalSearchResults');
    let timeout = null;

    if (!input) return;

    input.addEventListener('input', (e) => {
        clearTimeout(timeout);
        const term = e.target.value.trim();

        if (term.length < 2) {
            results.classList.add('hidden');
            return;
        }

        timeout = setTimeout(async () => {
            try {
                const res = await fetch(`${URLROOT}/search/global?term=${encodeURIComponent(term)}`);
                if (!res.ok) throw new Error('Respuesta no válida');

                const contentType = res.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) throw new Error('No es JSON');

                const data = await res.json();
                if (data.results && data.results.length > 0) {
                    results.innerHTML = data.results.map(item => {
                        const subtitleHtml = item.subtitle
                            ? `<p class="text-[10px] font-semibold text-slate-500 mt-0.5 normal-case tracking-normal">${item.subtitle}</p>`
                            : '';
                        return `
                        <a href="${item.link}" class="block p-3 hover:bg-slate-50 border-b border-slate-50 last:border-0 transition-colors">
                            <p class="text-[10px] font-black text-neon-green uppercase tracking-widest">${item.type}</p>
                            <p class="text-xs font-bold text-navy-blue">${item.title}</p>
                            ${subtitleHtml}
                        </a>
                        `;
                    }).join('');
                    results.classList.remove('hidden');
                } else {
                    results.innerHTML = '<div class="p-4 text-xs text-slate-400 text-center">Sin resultados</div>';
                    results.classList.remove('hidden');
                }
            } catch (err) {
                results.innerHTML = '<div class="p-4 text-xs text-rose-500 text-center font-bold italic uppercase tracking-tighter">Error en el buscador global</div>';
                results.classList.remove('hidden');
            }
        }, 400);
    });
}

window.printInvoice = async (ventaId) => {
    try {
        AppUtils.showLoading('Generando Documento...');
        const res = await fetch(`${URLROOT}/facturacion/generarPdfAjax/${ventaId}`);
        const data = await res.json();
        if (data.success) {
            window.open(data.pdf_url, '_blank');
        } else {
            AppUtils.showAlert("Error", data.mensaje, "error");
        }
    } catch (e) {
        AppUtils.showAlert("Error", "No se pudo conectar con el servidor para generar el PDF", "error");
    } finally {
        AppUtils.hideLoading();
    }
};

const AppNotifications = {
    checkSupplierDebts: async () => {
        const response = await fetch(`${URLROOT}/proveedores/listarDeudas`);
        const result = await response.json();
        const container = document.getElementById("notifications-area");
        if (container && result.success && result.data && result.data.length > 0) {
            const deudas = result.data;
            const totalDeuda = deudas.reduce((sum, d) => sum + parseFloat(d.saldo_pendiente), 0);
            container.innerHTML = `
                <div class="relative group flex items-center">
                    <span class="absolute -top-1 -right-1 flex h-3 w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500"></span>
                    </span>
                    <button onclick="window.location.href='${URLROOT}/proveedores?tab=deudas'" 
                            class="p-2 bg-gray-800 rounded-lg text-error-red border border-red-900/30 hover:bg-red-900/20 transition-all alert-shake">
                        <i data-lucide="bell-ring" class="w-5 h-5"></i>
                    </button>
                    <div class="hidden group-hover:block absolute top-full right-0 w-64 pt-2 z-[100]">
                        <div class="bg-white shadow-2xl rounded-xl p-4 text-xs border border-red-100">
                            <div class="flex items-center gap-2 mb-2 text-error-red font-bold">
                                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                <span>PAGOS VENCIDOS</span>
                            </div>
                            <p class="text-slate-600 mb-1">Hay facturas pendientes de proveedores.</p>
                            <p class="font-bold text-navy-blue">Total: ${AppUtils.formatCurrency(totalDeuda)}</p>
                        </div>
                    </div>
                </div>`;
            window.lucide && lucide.createIcons();
        } else if (container) {
            container.innerHTML = "";
        }
    },
    navigateToDebts: () => {
        if (window.switchProveedorTab) switchProveedorTab("deudas");
    },
};

async function initPedidosAlerts() {
    const containerBell = document.getElementById('pedidos-bell-container');
    const badge = document.getElementById('pedidos-notif-badge');
    const sidebarBadge = document.getElementById('sidebar-pedidos-badge');
    const lista = document.getElementById('pedidos-notif-list');

    if (!containerBell) return;

    try {
        const res = await fetch(`${URLROOT}/catalogo/notificaciones-pedidos`);
        if (!res.ok) return;
        const result = await res.json();

        if (result.success) {
            const data = result.data || [];

            if (result.total > 0) {
                containerBell.classList.remove('hidden');
            } else {
                containerBell.classList.add('hidden');
            }

            if (badge) {
                if (result.total > 0) {
                    badge.textContent = result.total;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            if (sidebarBadge) {
                if (result.total > 0) {
                    sidebarBadge.textContent = result.total;
                    sidebarBadge.classList.remove('hidden');
                } else {
                    sidebarBadge.classList.add('hidden');
                }
            }

            if (lista) {
                lista.innerHTML = data.length === 0
                    ? '<div class="p-8 text-center text-slate-600 italic text-xs">No hay pedidos pendientes</div>'
                    : data.map(item => `
                        <a href="${URLROOT}/catalogo/ver-pedido/${item.id}" class="flex items-center gap-4 p-4 hover:bg-slate-900 border-b border-slate-800/50 transition-colors">
                            <div class="w-1.5 h-10 bg-amber-500 rounded-full shadow-[0_0_10px_rgba(0,0,0,0.5)]"></div>
                            <div class="flex-1">
                                <div class="flex justify-between items-center">
                                    <span class="font-black text-white text-xs tracking-tighter">${item.nombre_cliente}</span>
                                    <span class="text-[10px] text-amber-400 font-mono font-bold">$${parseFloat(item.total).toFixed(2)}</span>
                                </div>
                                <p class="text-[11px] text-slate-300 font-bold leading-tight mt-1 uppercase">${item.total_items} producto(s)</p>
                                <p class="text-[9px] text-slate-500 mt-0.5 font-medium">${item.telefono || ''} &mdash; ${item.fecha_pedido}</p>
                            </div>
                        </a>`).join('');
            }
        }
            } catch (e) {
                console.error('[initPedidosAlerts] Error:', e);
            }
}
/**
 * FIX v3.23: Actualiza el badge del sidebar que muestra cuántas facturas
 * abiertas hay. Consulta al backend desde CUALQUIER página (no depende
 * de la vista de facturación).
 * 
 * Se registra como tarea de PollingManager cada 30s en app.js.
 */
async function actualizarBadgeFacturasAbiertas() {
    const badge = document.getElementById('sidebar-facturacion-badge');
    if (!badge) return;

    try {
        const baseUrl = (typeof URLROOT !== 'undefined' && URLROOT) ? URLROOT : '';
        const res = await fetch(`${baseUrl}/facturacion/contarBorradoresReales`);

        if (!res.ok) return;

        const contentType = res.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) return;

        const data = await res.json();
        if (!data.success) return;

        const total = parseInt(data.total) || 0;

        if (total > 0) {
            badge.textContent = total;
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '';
            badge.classList.add('hidden');
        }
    } catch (e) {
                console.error('[actualizarBadgeFacturasAbiertas] Error:', e);
    }
}
/**
 * FIX v3.24: Actualiza el badge del sidebar que muestra cuántas órdenes
 * de servicio activas hay. Consulta al backend desde CUALQUIER página.
 * 
 * Se registra como tarea de PollingManager cada 30s en app.js.
 */
async function actualizarBadgeOrdenesActivas() {
    const badge = document.getElementById('sidebar-taller-badge');
    if (!badge) return;

    try {
        const baseUrl = (typeof URLROOT !== 'undefined' && URLROOT) ? URLROOT : '';
        const res = await fetch(`${baseUrl}/taller/contarActivas`);

        if (!res.ok) return;

        const contentType = res.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) return;

        const data = await res.json();
        if (!data.success) return;

        const total = parseInt(data.total) || 0;

        if (total > 0) {
            badge.textContent = total;
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '';
            badge.classList.add('hidden');
        }
    } catch (e) {
                console.error('[actualizarBadgeOrdenesActivas] Error:', e);
    }
}
async function initWorkshopAlerts() {
    const btnLlave = document.getElementById('btn-notificaciones-taller');
    const containerBell = document.getElementById('workshop-bell-container');
    const badge = document.getElementById('taller-notif-badge');
    const lista = document.getElementById('taller-notif-list');
    const containerIndex = document.getElementById('alertasEntrega');

    if (!containerBell && !containerIndex) return;

    try {
        const res = await fetch(`${URLROOT}/taller/obtenerAlertas`);
        if (!res.ok) return;
        const result = await res.json();

        if (result.success) {
            const data = result.data || [];

            if (containerBell) {
                if (result.total > 0) {
                    containerBell.classList.remove('hidden');
                } else {
                    containerBell.classList.add('hidden');
                }
            }

            if (badge) {
                if (result.total > 0) {
                    badge.textContent = result.total;
                    badge.classList.remove('hidden');
                    if (btnLlave) btnLlave.classList.add('animate-pulse');
                } else {
                    badge.classList.add('hidden');
                    if (btnLlave) btnLlave.classList.remove('animate-pulse');
                }
            }

            if (lista) {
                lista.innerHTML = data.length === 0
                    ? '<div class="p-8 text-center text-slate-600 italic text-xs">No hay alertas activas</div>'
                    : data.map(item => {
                        const colorCls = item.tipo_alerta === 'SIN_MECANICO' ? 'bg-rose-500' : (item.tipo_alerta === 'VENCIDA' ? 'bg-amber-500' : 'bg-blue-500');
                        return `
                            <a href="${URLROOT}/taller" class="flex items-center gap-4 p-4 hover:bg-slate-900 border-b border-slate-800/50 transition-colors">
                                <div class="w-1.5 h-10 ${colorCls} rounded-full shadow-[0_0_10px_rgba(0,0,0,0.5)]"></div>
                                <div class="flex-1">
                                    <div class="flex justify-between items-center">
                                        <span class="font-black text-white text-xs tracking-tighter">${item.placa}</span>
                                        <span class="text-[10px] text-gray-400 font-mono">${item.estado}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-300 font-bold leading-tight mt-1 uppercase">${item.descripcion_alerta}</p>
                                    <p class="text-[9px] text-slate-500 mt-0.5 font-medium">${item.marca} ${item.modelo}</p>
                                </div>
                            </a>`;
                    }).join('');
            }

            if (containerIndex) {
                containerIndex.classList.remove('hidden');
                containerIndex.innerHTML = `
                    <div class="col-span-full flex flex-wrap gap-3 mb-6">
                        ${data.filter(a => a.tipo_alerta !== 'PENDIENTE').map(a => `
                            <div class="w-fit min-w-[240px] ${a.tipo_alerta === 'VENCIDA' ? 'bg-rose-600' : 'bg-slate-900'} text-white px-4 py-2.5 rounded-xl shadow-lg flex items-center justify-between border border-white/10 animate-in fade-in zoom-in duration-300">
                                <div class="flex items-center gap-3">
                                    <div class="p-1.5 bg-white/10 rounded-lg">
                                        <i data-lucide="${a.tipo_alerta === 'SIN_MECANICO' ? 'user-x' : 'alert-circle'}" class="w-4 h-4 text-neon-green"></i>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-black uppercase tracking-tighter text-white/60 leading-none mb-1">${a.descripcion_alerta}</span>
                                        <span class="text-sm font-black uppercase tracking-tight">${a.placa}</span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <span class="text-[10px] font-bold bg-black/20 px-2 py-1 rounded-md border border-white/5 uppercase">#${a.id}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>`;
            }
        }
        if (window.lucide) lucide.createIcons();
            } catch (e) {
                console.error('[initWorkshopAlerts] Error:', e);
            }
}
/**
 * FIX v3.29: Notificación de facturas de proveedores próximas a vencer
 * o ya vencidas. Muestra un ícono con badge en la barra superior y un
 * dropdown con la lista de facturas al pasar el mouse.
 */
async function initProveedoresNotifications() {
    const container = document.getElementById("proveedores-notifications-container");
    if (!container) return;

    try {
        console.log('[initProveedoresNotifications] Starting...');
        const baseUrl = (typeof URLROOT !== 'undefined' && URLROOT) ? URLROOT : '';
        console.log('[initProveedoresNotifications] URLROOT:', baseUrl);
        const res = await fetch(`${baseUrl}/proveedores/alertasVencimiento?dias=7`);

        if (!res.ok) return;

        const contentType = res.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) return;

        const result = await res.json();
        if (!result.success || !result.data) return;

        const { vencidas, proximas, total_alertas } = result.data;

        if (total_alertas === 0) {
            container.innerHTML = '';
            container.classList.add('hidden');
            return;
        }

        // Color del badge: rojo si hay vencidas, ámbar si solo hay próximas
        const badgeClass = vencidas.length > 0
            ? 'bg-rose-500/10 text-rose-500 border-rose-500/20'
            : 'bg-amber-500/10 text-amber-500 border-amber-500/20';

        const counterClass = vencidas.length > 0 ? 'bg-rose-600' : 'bg-amber-600';
        const icon = vencidas.length > 0 ? 'alert-octagon' : 'clock';

        // Construir HTML de la lista del dropdown
        let listaHtml = '';

        if (vencidas.length > 0) {
            listaHtml += `<p class="text-[9px] font-black text-rose-500 uppercase tracking-widest mb-1 mt-1">⚠ Vencidas (${vencidas.length})</p>`;
            listaHtml += vencidas.slice(0, 4).map(v => `
                <div class="text-xs border-b border-slate-700 pb-2 mb-2">
                    <div class="flex justify-between items-start">
                        <span class="font-bold text-white uppercase truncate w-40">${v.proveedor_nombre}</span>
                        <span class="text-rose-500 font-black">${AppUtils.formatCurrency(v.saldo)}</span>
                    </div>
                    <p class="text-white opacity-70 text-[10px] flex justify-between mt-0.5">
                        <span>Factura #${v.compra_id}</span>
                        <span>Vencio hace ${v.dias_vencido} día(s)</span>
                    </p>
                </div>`).join('');
        }

        if (proximas.length > 0) {
            listaHtml += `<p class="text-[9px] font-black text-amber-400 uppercase tracking-widest mb-1 mt-2">⏰ Por vencer (${proximas.length})</p>`;
            listaHtml += proximas.slice(0, 4).map(p => `
                <div class="text-xs border-b border-slate-700 pb-2 mb-2">
                    <div class="flex justify-between items-start">
                        <span class="font-bold text-white uppercase truncate w-40">${p.proveedor_nombre}</span>
                        <span class="text-amber-400 font-black">${AppUtils.formatCurrency(p.saldo)}</span>
                    </div>
                    <p class="text-white opacity-70 text-[10px] flex justify-between mt-0.5">
                        <span>Factura #${p.compra_id}</span>
                        <span>Vence en ${p.dias_restantes} día(s)</span>
                    </p>
                </div>`).join('');
        }

        container.classList.remove('hidden');
        container.innerHTML = `
            <div class="relative group">
                <button class="p-2 ${badgeClass} rounded-lg border alert-shake" title="Facturas de Proveedores por Vencer">
                    <i data-lucide="${icon}" class="w-5 h-5"></i>
                    <span class="absolute -top-1 -right-1 ${counterClass} text-white text-[10px] font-black px-1.5 rounded-full border-2 border-white">${total_alertas}</span>
                </button>
                <div class="hidden group-hover:block absolute top-full right-0 w-72 pt-2 z-50">
                    <div class="bg-black shadow-2xl rounded-xl p-3 border border-slate-700">
                        <div class="flex justify-between items-center mb-2">
                            <p class="text-[10px] font-bold text-white uppercase">Cuentas por Pagar</p>
                            <span class="text-[9px] text-slate-400 uppercase">${total_alertas} alerta(s)</span>
                        </div>
                        <div class="max-h-72 overflow-y-auto space-y-1 custom-scrollbar">
                            ${listaHtml}
                        </div>
                        <a href="${baseUrl}/proveedores?tab=deudas" class="block text-center text-[10px] font-bold text-blue-500 mt-2 uppercase hover:underline">
                            Ver todas las facturas
                        </a>
                    </div>
                </div>
            </div>`;

        if (window.lucide) lucide.createIcons();
    } catch (e) {
                console.error('[initProveedoresNotifications] Error:', e);
    }
}
/**
 * Modal de gestión de Orden de Servicio en el taller.
 * 
 * FIX v2.8 (2026-10-13) — Edición de fecha de entrega:
 *   • Se agregó input `datetime-local` para editar `fecha_entrega_estimada`.
 *   • Se valida en el frontend que la fecha sea estrictamente mayor a AHORA.
 *   • Se envía a `/taller/actualizarOrden` (reemplaza a `/taller/asignarMecanico`).
 *   • Al guardar exitosamente, se actualiza la fila del taller: mecánico,
 *     fecha de entrega y semáforo (color + badges).
 * 
 * v2.7 (2026-10-09):
 *   • El valor del mecánico se captura en el evento `change` del select.
 *   • Logs de diagnóstico [Taller].
 */
window.verDetalleOrdenTaller = async (id) => {
    try {
        AppUtils.showLoading('Cargando hoja de ruta...');
        const res = await fetch(`${URLROOT}/taller/obtenerDetalle/${id}`);

        if (!res.ok) {
            const errData = await res.json().catch(() => ({ error: 'Error de servidor' }));
            throw new Error(errData.error || `Error ${res.status}`);
        }

        const result = await res.json();
        AppUtils.hideLoading();

        if (!result.success || !result.data) return AppUtils.showToast(result.error || 'No se encontró la información', 'error');

        const orden = result.data;
        const staff = result.staff || [];
        const servicios = result.servicios || [];
        const isAdmin = (parseInt(window.USER_ROLE_ID || 0) === 1 || (window.USER_ROLE || "").toUpperCase() === 'ADMINISTRADOR');

        console.log('[Taller] Orden cargada:', {
            id: orden.id,
            placa: orden.placa,
            mecanico_actual: orden.mecanico_id,
            fecha_entrega: orden.fecha_entrega_estimada,
            staff_count: staff.length
        });

        // ─── Valor inicial de la fecha de entrega (formato datetime-local) ───
        const fechaEntregaActual = orden.fecha_entrega_estimada || '';
        // Convertir 'YYYY-MM-DD HH:MM:SS' → 'YYYY-MM-DDTHH:MM' para <input type="datetime-local">
        const fechaInputValue = fechaEntregaActual
            ? fechaEntregaActual.replace(' ', 'T').substring(0, 16)
            : '';

        // ─── Variable externa que captura el valor del select ───
        let mecanicoSeleccionadoId = orden.mecanico_id || '';
        let mecanicoSeleccionadoNombre = '';

        const statusColors = {
            'RECIBIDO': 'bg-slate-200 text-slate-800 border-slate-300',
            'DIAGNOSTICANDO': 'bg-amber-100 text-amber-900 border-amber-300',
            'EN_REPARACION': 'bg-blue-100 text-blue-900 border-blue-200',
            'LISTO': 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'ENTREGADO': 'bg-indigo-100 text-indigo-800 border-indigo-200'
        };
        const statusClass = statusColors[orden.estado] || 'bg-slate-200 text-slate-800 border-slate-300';

        const servicioStatusColors = {
            'PENDIENTE': 'bg-amber-100 text-amber-900 border-amber-300',
            'EN_PROCESO': 'bg-blue-100 text-blue-900 border-blue-200',
            'COMPLETADO': 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'CANCELADO': 'bg-rose-100 text-rose-900 border-rose-200'
        };

        const serviciosHtml = servicios.length > 0 ? `
            <div class="space-y-2">
                <div class="flex justify-between items-center">
                    <p class="text-[10px] font-black text-slate-700 uppercase tracking-widest ml-1">Servicios / Revisiones Programados</p>
                    <button onclick="agregarServicioModal(${orden.id})" class="text-[9px] bg-blue-700 text-slate-200 px-2 py-1 rounded font-black uppercase hover:bg-blue-600 transition-all">
                        + Agregar
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse" id="servicios-modal-table">
                        <thead>
                            <tr class="bg-slate-800 text-slate-200 uppercase tracking-widest">
                                <th class="p-2 text-center w-8">#</th>
                                <th class="p-2 text-left">Descripción</th>
                                <th class="p-2 text-center w-28">Estado</th>
                                <th class="p-2 text-center w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="servicios-modal-body">
                            ${servicios.map((s, index) => `
                                <tr class="border-t border-slate-700 hover:bg-slate-800" data-servicio-id="${s.id}">
                                    <td class="p-2 text-center font-mono text-green-700">${index + 1}</td>
                                    <td class="p-2 font-medium text-slate-700">${s.descripcion}</td>
                                    <td class="p-2 text-center">
                                        <select class="servicio-estado-select px-2 py-1 rounded text-[9px] font-black border uppercase focus:ring-2 focus:ring-neon-green outline-none ${servicioStatusColors[s.estado] || 'bg-slate-200 text-slate-800 border-slate-300'}"
                                                onchange="actualizarEstadoServicioModal(${s.id}, this.value)" 
                                                ${orden.estado === 'ENTREGADO' ? 'disabled' : ''}>
                                            <option value="PENDIENTE" ${s.estado === 'PENDIENTE' ? 'selected' : ''}>Pendiente</option>
                                            <option value="EN_PROCESO" ${s.estado === 'EN_PROCESO' ? 'selected' : ''}>En Proceso</option>
                                            <option value="COMPLETADO" ${s.estado === 'COMPLETADO' ? 'selected' : ''}>Completado</option>
                                            <option value="CANCELADO" ${s.estado === 'CANCELADO' ? 'selected' : ''}>Cancelado</option>
                                        </select>
                                    </td>
                                    <td class="p-2 text-center">
                                        ${orden.estado !== 'ENTREGADO' ? `
                                            <button onclick="eliminarServicioModal(${s.id})" class="text-rose-700 hover:text-rose-900" title="Eliminar servicio">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        ` : ''}
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        ` : `
            <div class="space-y-2">
                <div class="flex justify-between items-center">
                    <p class="text-[10px] font-black text-slate-700 uppercase tracking-widest ml-1">Servicios / Revisiones Programados</p>
                    <button onclick="agregarServicioModal(${orden.id})" class="text-[9px] bg-blue-700 text-slate-200 px-2 py-1 rounded font-black uppercase hover:bg-blue-600 transition-all">
                        + Agregar
                    </button>
                </div>
                <div class="p-4 bg-slate-800 rounded-xl border border-slate-600 text-center text-slate-200 text-xs italic">
                    No hay servicios agregados a esta orden.
                </div>
            </div>
        `;

        const { value: formValues } = await AppAlert.fire({
            title: `<span class="text-[10px] uppercase text-slate-700 font-black tracking-widest">Gestión Operativa</span><br><span class="text-navy-blue">ORDEN #${orden.id}</span>`,
            html: `
                <div class="text-left space-y-5 pt-4 max-h-[70vh] overflow-y-auto">
                    <div class="grid grid-cols-2 gap-4 bg-slate-800 p-4 rounded-2xl border border-slate-600">
                        <div class="space-y-1">
                            <p class="text-[9px] font-black text-slate-300 uppercase">Vehículo / Placa</p>
                            <p class="text-sm font-bold text-slate-200 uppercase">${orden.marca || ''} ${orden.modelo || ''} <span class="text-neon-green font-mono">[${orden.placa}]</span></p>
                        </div>
                        <div class="space-y-1 text-right">
                            <p class="text-[9px] font-black text-slate-300 uppercase">Estado</p>
                            <span class="px-2 py-1 rounded text-[10px] font-black border uppercase ${statusClass}">${orden.estado}</span>
                        </div>
                        <div class="col-span-2 space-y-1">
                            <p class="text-[9px] font-black text-slate-300 uppercase">Cliente / Propietario</p>
                            <p class="text-sm font-bold text-slate-200 uppercase">${orden.cliente_nombre}</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-[10px] font-black text-slate-700 uppercase tracking-widest ml-1">Asignar Mecánico Responsable</label>
                        <select id="app-alert-mecanico-id" class="w-full p-3 bg-slate-800 border border-slate-600 rounded-xl text-slate-200 font-bold text-sm focus:ring-2 focus:ring-neon-green outline-none transition-all ${!isAdmin ? 'opacity-50 pointer-events-none' : ''}">
                            <option value="">-- SIN ASIGNAR --</option>
                            ${staff.map(s => `<option value="${s.id}" ${orden.mecanico_id === s.id ? 'selected' : ''}>${s.nombre} (${s.cargo})</option>`).join('')}
                        </select>
                        ${!isAdmin ? '<p class="text-[9px] text-amber-700 font-bold italic ml-1">* Solo el administrador puede reasignar mecánicos</p>' : ''}
                    </div>

                    <div class="space-y-2">
                        <label class="block text-[10px] font-black text-slate-700 uppercase tracking-widest ml-1 flex items-center justify-between">
                            <span>Fecha y Hora de Entrega Estimada</span>
                            ${orden.fecha_entrega_estimada ? `<span class="text-[9px] text-slate-600 normal-case font-mono">Actual: ${orden.fecha_entrega_estimada}</span>` : ''}
                        </label>
                        <input type="datetime-local" id="app-alert-fecha-entrega"
                               value="${fechaInputValue}"
                               class="w-full p-3 bg-slate-800 border border-slate-600 rounded-xl text-slate-200 font-bold text-sm focus:ring-2 focus:ring-neon-green outline-none transition-all ${!isAdmin ? 'opacity-50 pointer-events-none' : ''}"
                               ${!isAdmin ? 'disabled' : ''}>
                        <p class="text-[9px] text-slate-600 font-medium italic ml-1">Debe ser mayor a la fecha y hora actual. Formato: YYYY-MM-DD HH:MM.</p>
                    </div>

                    ${serviciosHtml}

                    <div class="space-y-2">
                        <p class="text-[10px] font-black text-slate-700 uppercase tracking-widest ml-1">Diagnóstico de Entrada</p>
                        <div class="p-4 bg-slate-800 rounded-2xl border border-slate-600 text-xs text-slate-200 leading-relaxed italic">
                            "${orden.diagnostico_entrada || 'No se registró un diagnóstico detallado al ingresar el vehículo.'}"
                        </div>
                    </div>
                </div>`,
            showCancelButton: true,
            showConfirmButton: isAdmin,
            confirmButtonText: 'GUARDAR CAMBIOS',
            confirmButtonColor: '#39FF14',
            cancelButtonText: 'CERRAR',
            background: '#000000',
            color: '#ffffff',
            customClass: {
                popup: 'rounded-3xl border border-slate-800 shadow-[0_0_50px_rgba(0,0,0,0.9)] max-w-2xl',
                confirmButton: 'text-black font-black uppercase text-xs tracking-widest px-6 py-3 rounded-xl'
            },
            didOpen: () => {
                if (window.lucide) lucide.createIcons();

                const select = document.getElementById('app-alert-mecanico-id');
                if (select) {
                    mecanicoSeleccionadoId = select.value || '';
                    const opt = select.options[select.selectedIndex];
                    mecanicoSeleccionadoNombre = opt ? opt.text.split('(')[0].trim() : '';

                    console.log('[Taller] Select inicializado:', {
                        value: mecanicoSeleccionadoId,
                        text: mecanicoSeleccionadoNombre,
                        optionCount: select.options.length
                    });

                    select.addEventListener('change', (e) => {
                        mecanicoSeleccionadoId = e.target.value || '';
                        const selectedOpt = e.target.options[e.target.selectedIndex];
                        mecanicoSeleccionadoNombre = selectedOpt ? selectedOpt.text.split('(')[0].trim() : '';

                        console.log('[Taller] Mecánico seleccionado:', {
                            id: mecanicoSeleccionadoId,
                            nombre: mecanicoSeleccionadoNombre,
                            selectedIndex: e.target.selectedIndex
                        });
                    });
                } else {
                    console.error('[Taller] Select #app-alert-mecanico-id NO ENCONTRADO en el modal');
                }
            },
            preConfirm: () => {
                const select = document.getElementById('app-alert-mecanico-id');
                const currentSelectValue = select ? (select.value || '') : '';
                const mecanicoIdFinal = currentSelectValue || mecanicoSeleccionadoId || '';

                let mecanicoNombreFinal = mecanicoSeleccionadoNombre;
                if (!mecanicoNombreFinal && select && select.selectedIndex >= 0) {
                    const opt = select.options[select.selectedIndex];
                    if (opt && opt.value === mecanicoIdFinal) {
                        mecanicoNombreFinal = opt.text.split('(')[0].trim();
                    }
                }

                // ─── Validar fecha de entrega ───
                const fechaInput = document.getElementById('app-alert-fecha-entrega');
                let fechaEntregaFinal = null;

                if (fechaInput && fechaInput.value) {
                    const fechaLocal = fechaInput.value; // 'YYYY-MM-DDTHH:MM'
                    // Convertir a 'YYYY-MM-DD HH:MM:00'
                    const fechaConSegundos = fechaLocal.replace('T', ' ') + ':00';

                    const ahora = new Date();
                    const fechaSeleccionada = new Date(fechaLocal.replace('T', ' '));

                    if (isNaN(fechaSeleccionada.getTime())) {
                        AppAlert.showValidationMessage('Formato de fecha inválido');
                        return false;
                    }

                    if (fechaSeleccionada <= ahora) {
                        AppAlert.showValidationMessage('La fecha de entrega debe ser mayor a la fecha y hora actual');
                        return false;
                    }

                    fechaEntregaFinal = fechaConSegundos;
                }

                const payload = {
                    id: orden.id,
                    orden_id: orden.id,
                    mecanico_id: mecanicoIdFinal,
                    mecanico_nombre: mecanicoNombreFinal,
                    fecha_entrega_estimada: fechaEntregaFinal
                };

                console.log('[Taller] Payload final a enviar:', payload);

                if (!orden.id) {
                    AppAlert.showValidationMessage('Error: no se pudo identificar la orden. Recargue la página.');
                    return false;
                }

                return payload;
            }
        });

        if (formValues && isAdmin) {
            AppUtils.showLoading('Sincronizando...');

            const bodyToSend = {
                id: formValues.id,
                orden_id: formValues.orden_id,
                mecanico_id: formValues.mecanico_id,
                fecha_entrega_estimada: formValues.fecha_entrega_estimada
            };

            console.log('[Taller] Enviando POST a /taller/actualizarOrden con:', bodyToSend);

            const response = await fetch(`${URLROOT}/taller/actualizarOrden`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN || ''
                },
                body: JSON.stringify(bodyToSend)
            });
            const saveResult = await response.json();
            AppUtils.hideLoading();

            console.log('[Taller] Respuesta del servidor:', saveResult);

            if (saveResult.success) {
                AppUtils.showToast(saveResult.mensaje);

                const fila = document.querySelector(`tr[data-orden-id="${formValues.id}"]`);
                if (fila) {
                    // ─── Actualizar celda de mecánico ───
                    const celda = fila.querySelector('.celda-mecanico');
                    if (celda) {
                        if (formValues.mecanico_id && formValues.mecanico_nombre) {
                            celda.innerHTML = `
                                <div class="flex items-center gap-2">
                                    <i data-lucide="user-cog" class="w-4 h-4 text-slate-400"></i>
                                    <span class="font-bold text-slate-700 uppercase">${formValues.mecanico_nombre}</span>
                                </div>`;
                        } else {
                            celda.innerHTML = `
                                <span class="flex items-center gap-1.5 text-rose-500 font-black animate-pulse uppercase tracking-widest text-[10px] bg-rose-50 px-2 py-1 rounded-lg border border-rose-100 w-fit">
                                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Sin Asignar
                                </span>`;
                        }
                    }

                    // ─── Actualizar celda de fecha de entrega (columna 5) ───
                    const celdaFecha = fila.cells[4]; // 0=Orden, 1=Vehículo, 2=Cliente, 3=Estado, 4=Entrega
                    if (celdaFecha) {
                        if (formValues.fecha_entrega_estimada) {
                            const fechaStr = formValues.fecha_entrega_estimada;
                            const fechaObj = new Date(fechaStr.replace(' ', 'T'));
                            const ahora = new Date();
                            const diffMs = fechaObj - ahora;
                            const diffMin = diffMs / 60000;

                            let colorClass = 'text-slate-600';
                            let badgeHtml = '';
                            if (diffMin < 0) {
                                colorClass = 'text-rose-500';
                                badgeHtml = `<span class="text-[9px] font-black text-rose-600 bg-rose-50 px-2 py-0.5 rounded uppercase alert-shake">¡RETRASADO!</span>`;
                            } else if (diffMin < 120) {
                                colorClass = 'text-amber-500';
                                badgeHtml = `<span class="text-[9px] font-black text-amber-600 bg-amber-50 px-2 py-0.5 rounded uppercase animate-pulse">Cerca</span>`;
                            }

                            // Formatear 'DD/MM HH:MM AM/PM' (compacto como en la vista)
                            const dd = String(fechaObj.getDate()).padStart(2, '0');
                            const mm = String(fechaObj.getMonth() + 1).padStart(2, '0');
                            let hh = fechaObj.getHours();
                            const min = String(fechaObj.getMinutes()).padStart(2, '0');
                            const ampm = hh >= 12 ? 'PM' : 'AM';
                            hh = hh % 12; hh = hh === 0 ? 12 : hh;
                            const hhStr = String(hh).padStart(2, '0');
                            const fechaFormateada = `${dd}/${mm} ${hhStr}:${min} ${ampm}`;

                            celdaFecha.innerHTML = `
                                <div class="flex flex-col items-center">
                                    <span class="text-xs font-mono font-bold ${colorClass}">${fechaFormateada}</span>
                                    ${badgeHtml}
                                </div>`;
                        } else {
                            celdaFecha.innerHTML = `<span class="text-slate-300 italic text-xs">Sin fecha</span>`;
                        }
                    }

                    if (window.lucide) lucide.createIcons();

                    // ─── Actualizar botones de facturación si el estado es LISTO ───
                    const selectEstado = fila.querySelector('.status-select');
                    const estadoActual = selectEstado ? selectEstado.value : '';
                    if (estadoActual === 'LISTO') {
                        const btnFacturar = fila.querySelector('.btn-facturar');
                        const btnNoMec = fila.querySelector('.btn-no-mecanico');
                        if (formValues.mecanico_id) {
                            btnFacturar?.classList.remove('hidden');
                            btnNoMec?.classList.add('hidden');
                        } else {
                            btnFacturar?.classList.add('hidden');
                            btnNoMec?.classList.remove('hidden');
                        }
                    }
                }

                if (typeof initWorkshopAlerts === 'function') initWorkshopAlerts();
            } else {
                AppUtils.showToast(saveResult.error || 'Error al actualizar', 'error');
            }
        }
    } catch (err) {
        console.error('[Taller] Error en verDetalleOrdenTaller:', err);
        AppUtils.showToast('Error de comunicación', 'error');
    }
};

window.agregarServicioModal = async (ordenId) => {
    const { value: formValues } = await AppAlert.fire({
        title: 'Agregar Servicio / Revisión',
        html: `
            <div class="text-left space-y-4 pt-2">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Descripción *</label>
                    <textarea id="app-alert-servicio-desc" class="w-full p-3 bg-black border border-slate-700 rounded-xl text-white text-sm focus:ring-2 focus:ring-neon-green outline-none resize-none" rows="3" placeholder="Ej: Cambio de aceite y filtro, Revisión de frenos, Alineación y balanceo..."></textarea>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'AGREGAR',
        confirmButtonColor: '#3b82f6',
        cancelButtonText: 'CANCELAR',
        background: '#000000',
        color: '#ffffff',
        customClass: {
            popup: 'rounded-3xl border border-slate-800 shadow-[0_0_50px_rgba(0,0,0,0.9)]',
            confirmButton: 'text-white font-black uppercase text-xs tracking-widest px-6 py-3 rounded-xl'
        },
        preConfirm: () => {
            const descripcion = document.getElementById('app-alert-servicio-desc').value.trim();
            if (!descripcion) {
                AppAlert.showValidationMessage('La descripción es obligatoria');
                return false;
            }
            return {
                orden_id: ordenId,
                descripcion: descripcion,
                estado: 'PENDIENTE'
            };
        }
    });

    if (formValues) {
        AppUtils.showLoading('Agregando servicio...');
        try {
            const response = await fetch(`${URLROOT}/taller/guardarServicio`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN || ''
                },
                body: JSON.stringify(formValues)
            });
            const result = await response.json();
            AppUtils.hideLoading();

            if (result.success) {
                AppUtils.showToast('Servicio agregado correctamente');
                window.verDetalleOrdenTaller(ordenId);
            } else {
                AppUtils.showToast(result.error || 'Error al agregar servicio', 'error');
            }
        } catch (err) {
            AppUtils.hideLoading();
            AppUtils.showToast('Error de comunicación', 'error');
        }
    }
};

window.actualizarEstadoServicioModal = async (servicioId, estado) => {
    try {
        const response = await fetch(`${URLROOT}/taller/actualizarEstadoServicio`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN || ''
            },
            body: JSON.stringify({ id: servicioId, estado: estado })
        });
        const result = await response.json();

        if (result.success) {
            const select = document.querySelector(`tr[data-servicio-id="${servicioId}"] .servicio-estado-select`);
            if (select) {
                const servicioStatusColors = {
                    'PENDIENTE': 'bg-amber-100 text-amber-900 border-amber-300',
                    'EN_PROCESO': 'bg-blue-100 text-blue-900 border-blue-200',
                    'COMPLETADO': 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'CANCELADO': 'bg-rose-100 text-rose-900 border-rose-200'
                };
                select.className = `servicio-estado-select px-2 py-1 rounded text-[9px] font-black border uppercase focus:ring-2 focus:ring-neon-green outline-none ${servicioStatusColors[estado] || 'bg-slate-200 text-slate-800 border-slate-300'}`;
            }
            AppUtils.showToast('Estado actualizado');
        } else {
            AppUtils.showToast(result.mensaje || 'Error al actualizar', 'error');
            window.verDetalleOrdenTaller(document.querySelector('#app-alert-mecanico-id')?.dataset?.ordenId || 0);
        }
    } catch (err) {
        AppUtils.showToast('Error de comunicación', 'error');
    }
};

window.eliminarServicioModal = async (servicioId) => {
    const confirmed = await AppAlert.fire({
        title: 'Eliminar Servicio',
        text: '¿Está seguro de eliminar este servicio? Esta acción no se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ELIMINAR',
        confirmButtonColor: '#ef4444',
        cancelButtonText: 'CANCELAR',
        background: '#000000',
        color: '#ffffff',
        customClass: {
            popup: 'rounded-3xl border border-slate-800',
            confirmButton: 'text-white font-black uppercase text-xs tracking-widest px-6 py-3 rounded-xl'
        }
    });

    if (confirmed.isConfirmed) {
        AppUtils.showLoading('Eliminando servicio...');
        try {
            const response = await fetch(`${URLROOT}/taller/eliminarServicio`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN || ''
                },
                body: JSON.stringify({ id: servicioId })
            });
            const result = await response.json();
            AppUtils.hideLoading();

            if (result.success) {
                AppUtils.showToast('Servicio eliminado');
                AppUtils.showToast('Vuelva a abrir el detalle para ver los cambios', 'info');
            } else {
                AppUtils.showToast(result.mensaje || 'Error al eliminar', 'error');
            }
        } catch (err) {
            AppUtils.hideLoading();
            AppUtils.showToast('Error de comunicación', 'error');
        }
    }
};

window.abrirModalDetalleOrden = window.verDetalleOrdenTaller;