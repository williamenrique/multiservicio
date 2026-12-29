/**
 * taller_detalle_orden.js
 * Controlador de acciones en detalle de Orden de Servicio:
 *   - Aprobación directa de orden (cliente confirmó)
 *   - Solicitar / reenviar cotización y aprobación
 *   - Historial de aprobaciones (sidepanel)
 *   - Eliminación de ítems y gestión de cotizaciones adicionales
 */

(function() {
    'use strict';

    function getBaseUrl() {
        if (typeof URLROOT !== 'undefined' && URLROOT) {
            return String(URLROOT).replace(/\/+$/, '');
        }
        if (typeof window.URLROOT === 'string' && window.URLROOT) {
            return window.URLROOT.replace(/\/+$/, '');
        }
        return '';
    }

    function getCsrfToken() {
        if (typeof window.CSRF_TOKEN_ORDEN === 'string' && window.CSRF_TOKEN_ORDEN.trim() !== '') {
            return window.CSRF_TOKEN_ORDEN.trim();
        }
        if (typeof CSRF_TOKEN !== 'undefined' && CSRF_TOKEN) {
            return String(CSRF_TOKEN).trim();
        }
        return document.querySelector('meta[name="csrf-token"]')?.content?.trim() || '';
    }

    function notify(msg, type = 'info') {
        if (typeof AppUtils !== 'undefined' && typeof AppUtils.showToast === 'function') {
            AppUtils.showToast(msg, type);
            return;
        }
        if (type === 'error') {
            console.error(msg);
        } else {
            console.log(msg);
        }
    }

    async function postJson(url, payload = {}) {
        const csrfToken = getCsrfToken();
        const resp = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                ...payload,
                csrf_token: csrfToken
            })
        });

        const contentType = resp.headers.get('content-type') || '';
        const rawText = await resp.text();
        let data = null;

        if (contentType.includes('application/json') || rawText.trim().startsWith('{')) {
            try {
                data = JSON.parse(rawText);
            } catch (e) {
                throw new Error('Respuesta JSON inválida del servidor');
            }
        } else {
            throw new Error(`HTTP ${resp.status}: ${rawText.slice(0, 180).trim() || 'Respuesta no JSON'}`);
        }

        if (!resp.ok || !data || data.success === false) {
            throw new Error((data && (data.error || data.mensaje)) || `Error HTTP ${resp.status}`);
        }

        return data;
    }

    function setButtonsBusy(selectorList, busy) {
        selectorList.forEach((sel) => {
            const el = document.querySelector(sel);
            if (!el) return;
            el.disabled = busy;
            el.classList.toggle('opacity-60', busy);
            el.classList.toggle('cursor-not-allowed', busy);
        });
    }

    async function executeOrderAction(endpoints, payload, successMessage) {
        const baseUrl = getBaseUrl();
        const ordenId = window.ordenId;
        if (!ordenId) {
            notify('No se encontró el ID de la orden', 'error');
            return null;
        }

        let lastError = null;
        for (const path of endpoints) {
            const url = `${baseUrl}${path.replace('{id}', encodeURIComponent(ordenId))}`;
            try {
                const data = await postJson(url, payload);
                notify(data.mensaje || successMessage, 'success');
                if (typeof recargarItemsOrden === 'function') {
                    await recargarItemsOrden();
                }
                setTimeout(() => {
                    window.location.reload();
                }, 450);
                return data;
            } catch (err) {
                lastError = err;
                if (String(err.message || '').startsWith('HTTP 404')) {
                    continue;
                }
                throw err;
            }
        }

        throw lastError || new Error('No se encontró una ruta válida para la acción');
    }

    window.marcarComoAprobada = async function marcarComoAprobada() {
        const ordenId = window.ordenId;
        if (!ordenId) {
            notify('ID de orden no definido', 'error');
            return;
        }

        const selectors = ['#btnMarcarAprobada', '#btnSolicitarAprobacion', '#btnReenviarCotizacion'];
        setButtonsBusy(selectors, true);

        try {
            await executeOrderAction(
                [
                    '/orden/aprobar/{id}',
                    '/orden/marcarAprobada/{id}',
                    '/taller/aprobarOrden/{id}'
                ],
                {
                    orden_id: ordenId,
                    estado_aprobacion: 'APROBADA',
                    aprobado_por_cliente: 1
                },
                'Orden marcada como aprobada'
            );
        } catch (error) {
            console.error('Error en marcarComoAprobada:', error);
            notify(error.message || 'No se pudo aprobar la orden', 'error');
            setButtonsBusy(selectors, false);
        }
    };

    window.solicitarAprobacion = async function solicitarAprobacion() {
        const selectors = ['#btnSolicitarAprobacion', '#btnMarcarAprobada'];
        setButtonsBusy(selectors, true);
        try {
            await executeOrderAction(
                [
                    '/orden/solicitarAprobacion/{id}',
                    '/orden/enviarAprobacion/{id}'
                ],
                { orden_id: window.ordenId },
                'Solicitud de aprobación enviada'
            );
        } catch (error) {
            console.error('Error en solicitarAprobacion:', error);
            notify(error.message || 'No se pudo enviar la aprobación', 'error');
            setButtonsBusy(selectors, false);
        }
    };

    window.reenviarCotizacion = async function reenviarCotizacion() {
        const selectors = ['#btnReenviarCotizacion'];
        setButtonsBusy(selectors, true);
        try {
            await executeOrderAction(
                [
                    '/orden/reenviarCotizacion/{id}',
                    '/orden/enviarCotizacion/{id}'
                ],
                { orden_id: window.ordenId },
                'Cotización reenviada al cliente'
            );
        } catch (error) {
            console.error('Error en reenviarCotizacion:', error);
            notify(error.message || 'No se pudo reenviar la cotización', 'error');
            setButtonsBusy(selectors, false);
        }
    };

    window.verLogAprobaciones = async function verLogAprobaciones() {
        const panel = document.getElementById('sidepanelAprobaciones');
        const backdrop = document.getElementById('sidepanelAprobacionesBackdrop');
        const drawer = document.getElementById('sidepanelAprobacionesDrawer');
        const content = document.getElementById('sidepanelAprobacionesContent');
        if (!panel || !content) return;

        panel.classList.remove('hidden');
        panel.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => {
            backdrop?.classList.remove('opacity-0');
            drawer?.classList.remove('translate-x-full');
        });

        content.innerHTML = '<div class="text-center py-8 text-slate-500 text-sm">Cargando historial...</div>';

        const baseUrl = getBaseUrl();
        const ordenId = window.ordenId;
        try {
            const resp = await fetch(`${baseUrl}/orden/logAprobaciones/${encodeURIComponent(ordenId)}`, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();
            const logs = Array.isArray(data?.data) ? data.data : (Array.isArray(data?.logs) ? data.logs : []);

            if (!logs.length) {
                content.innerHTML = '<div class="text-center py-8 text-slate-400 text-sm">Sin registros de aprobación</div>';
                return;
            }

            content.innerHTML = logs.map((row) => `
                <div class="mb-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                        <span>${String(row.accion || row.estado || 'EVENTO')}</span>
                        <span class="text-slate-400">${String(row.fecha || row.created_at || '')}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-600">${String(row.detalle || row.comentario || row.observacion || '')}</p>
                </div>
            `).join('');
        } catch (err) {
            content.innerHTML = `<div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700">${err.message || 'No se pudo cargar el historial'}</div>`;
        }
    };

    window.eliminarRepuestoOrden = async function eliminarRepuestoOrden(repuestoId) {
        if (!repuestoId) return;
        const baseUrl = getBaseUrl();
        try {
            await postJson(`${baseUrl}/orden/eliminarRepuesto`, {
                orden_id: window.ordenId,
                repuesto_id: repuestoId,
                id: repuestoId
            });
            notify('Ítem eliminado', 'success');
            if (typeof recargarItemsOrden === 'function') {
                await recargarItemsOrden();
            }
        } catch (err) {
            notify(err.message || 'No se pudo eliminar el ítem', 'error');
        }
    };

    window.enviarCotizacionAdicional = async function enviarCotizacionAdicional(id) {
        const baseUrl = getBaseUrl();
        try {
            await postJson(`${baseUrl}/orden/enviarCotizacionAdicional/${encodeURIComponent(id)}`, { id });
            notify('Cotización adicional enviada', 'success');
            window.location.reload();
        } catch (err) {
            notify(err.message || 'Error al enviar cotización adicional', 'error');
        }
    };

    window.aprobarCotizacionAdicional = async function aprobarCotizacionAdicional(id) {
        const baseUrl = getBaseUrl();
        try {
            await postJson(`${baseUrl}/orden/aprobarCotizacionAdicional/${encodeURIComponent(id)}`, { id });
            notify('Cotización adicional aprobada', 'success');
            window.location.reload();
        } catch (err) {
            notify(err.message || 'Error al aprobar cotización adicional', 'error');
        }
    };

    window.rechazarCotizacionAdicional = async function rechazarCotizacionAdicional(id) {
        const baseUrl = getBaseUrl();
        try {
            await postJson(`${baseUrl}/orden/rechazarCotizacionAdicional/${encodeURIComponent(id)}`, { id });
            notify('Cotización adicional rechazada', 'success');
            window.location.reload();
        } catch (err) {
            notify(err.message || 'Error al rechazar cotización adicional', 'error');
        }
    };

    window.eliminarCotizacionAdicional = async function eliminarCotizacionAdicional(id) {
        const baseUrl = getBaseUrl();
        try {
            await postJson(`${baseUrl}/orden/eliminarCotizacionAdicional/${encodeURIComponent(id)}`, { id });
            notify('Cotización adicional eliminada', 'success');
            window.location.reload();
        } catch (err) {
            notify(err.message || 'Error al eliminar cotización adicional', 'error');
        }
    };
})();