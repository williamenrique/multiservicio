/**
 * Lógica para Editar Orden de Servicio
 * v1.0 (2026-12-15)
 */
document.addEventListener('DOMContentLoaded', () => {
    // Inicializar buscador de placa
    const inputPlaca = document.getElementById('inputPlaca');
    window.placaResults = document.getElementById('placa_results');
    window.clienteResults = document.getElementById('cliente_results');

    let searchTimerPlaca;

    inputPlaca?.addEventListener('blur', async function() {
        const placa = this.value.trim().toUpperCase();
        const marcaInput = document.querySelector('[name="marca"]');
        const modeloInput = document.querySelector('[name="modelo"]');
        const anioInput = document.querySelector('[name="anio"]');
        const colorInput = document.querySelector('[name="color"]');

        if (placa.length < 3) {
            if (marcaInput) marcaInput.value = '';
            if (modeloInput) modeloInput.value = '';
            if (anioInput) anioInput.value = '';
            if (colorInput) colorInput.value = '';
            return;
        }

        try {
            const res = await fetchJsonSeguro(`${URLROOT}/taller/obtenerVehiculoPorPlaca/${encodeURIComponent(placa)}`);
            if (res.success && res.data) {
                const v = res.data;
                if (marcaInput) marcaInput.value = v.marca || '';
                if (modeloInput) modeloInput.value = v.modelo || '';
                if (anioInput) anioInput.value = v.anio || '';
                if (colorInput) colorInput.value = v.color || '';
                AppUtils.showToast('Vehículo encontrado: Datos cargados', 'success');
            } else {
                if (marcaInput) marcaInput.value = '';
                if (modeloInput) modeloInput.value = '';
                if (anioInput) anioInput.value = '';
                if (colorInput) colorInput.value = '';
                AppUtils.showToast(`Vehículo con placa "${placa}" no encontrado.`, 'warning');
            }
        } catch (e) {
            console.error('Error buscando placa:', e);
            AppUtils.showToast('Error de conexión al buscar vehículo.', 'error');
        }
    });

    inputPlaca?.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        const term = this.value.trim();
        clearTimeout(searchTimerPlaca);
        if (term.length < 2) {
            window.placaResults?.classList.add('hidden');
            return;
        }
        searchTimerPlaca = setTimeout(async () => {
            try {
                const data = await fetchJsonSeguro(`${URLROOT}/taller/buscar?q=${encodeURIComponent(term)}`);
                if (data.success && Array.isArray(data.results)) {
                    const vehicles = data.results.filter(r => r.tipo === 'placa');
                    if (vehicles.length > 0 && window.placaResults) {
                        window.placaResults.innerHTML = vehicles.map(v => {
                            const placaSegura = String(v.id || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                            return `
                            <div class="p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0 flex items-center gap-3 group"
                                 onclick="seleccionarPlacaDesdeResultados('${placaSegura}')">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-navy-blue group-hover:bg-neon-green transition-colors">
                                    <i data-lucide="truck" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-navy-blue uppercase">${v.title}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">${v.subtitle}</p>
                                </div>
                            </div>`;
                        }).join('');
                        window.placaResults.classList.remove('hidden');
                        if (window.lucide) lucide.createIcons();
                    } else {
                        window.placaResults?.classList.add('hidden');
                    }
                } else {
                    window.placaResults?.classList.add('hidden');
                }
            } catch (e) {
                console.error('Error searching plates:', e);
                window.placaResults?.classList.add('hidden');
            }
        }, 300);
    });

    window.seleccionarPlacaDesdeResultados = function(placa) {
        const ip = document.getElementById('inputPlaca');
        if (!ip) return;
        ip.value = placa;
        window.placaResults?.classList.add('hidden');
        ip.dispatchEvent(new Event('blur'));
    };

    const observacionesEntrada = document.querySelector('textarea[name="observaciones_entrada"]');
    if (observacionesEntrada) {
        observacionesEntrada.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }

    const observaciones = document.querySelector('textarea[name="observaciones"]');
    if (observaciones) {
        observaciones.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }

    const diagnosticoSalida = document.querySelector('textarea[name="diagnostico_salida"]');
    if (diagnosticoSalida) {
        diagnosticoSalida.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
});

async function fetchJsonSeguro(url, options = {}) {
    const resp = await fetch(url, options);
    const contentType = resp.headers.get('content-type') || '';
    if (!resp.ok) {
        const text = await resp.text().catch(() => '');
        throw new Error('HTTP ' + resp.status + ': ' + text.slice(0, 200));
    }
    if (!contentType.includes('application/json')) {
        const text = await resp.text().catch(() => '');
        throw new Error('Respuesta no JSON: ' + text.slice(0, 200));
    }
    return resp.json();
}