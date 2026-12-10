document.addEventListener('DOMContentLoaded', () => {
    fetch(`${URLROOT}/mantenimiento/actionGetLicencia?_t=${Date.now()}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.data) {
                // HAY LICENCIA
                const lic = data.data;
                const hoy = new Date();
                const vence = new Date(lic.fecha_vencimiento);
                const diasRestantes = Math.ceil((vence - hoy) / (1000 * 60 * 60 * 24));

                if (diasRestantes <= 0) {
                    mostrarBanner('danger', 'Su licencia ha expirado. El sistema se suspenderá en breve. Contacte al proveedor.');
                } else if (diasRestantes <= 15) {
                    mostrarBanner('warning', `Su licencia vencerá en ${diasRestantes} días (${lic.fecha_vencimiento}). Contacte al proveedor para renovar.`);
                }
            } else {
                // MODO TRIAL
                fetch(`${URLROOT}/mantenimiento/actionGetTrialDays`)
                    .then(r => r.json())
                    .then(trial => {
                        if (trial.success && trial.dias_restantes > 0) {
                            mostrarBanner('info', `Modo Trial: Le quedan ${trial.dias_restantes} días de prueba.`);
                            mostrarWatermark(`TRIAL: ${trial.dias_restantes} días`);
                        } else {
                            mostrarBanner('danger', 'Periodo de prueba finalizado. Contacte al proveedor.');
                        }
                    });
            }
        })
        .catch(err => console.error('Error al cargar estado de licencia:', err));
});

function mostrarBanner(tipo, mensaje) {
    const colores = {
        danger: 'background: #fee2e2; color: #991b1b; border-bottom: 2px solid #ef4444;',
        warning: 'background: #fef3c7; color: #92400e; border-bottom: 2px solid #f59e0b;',
        info: 'background: #e0f2fe; color: #075985; border-bottom: 2px solid #0ea5e9;'
    };

    const banner = document.createElement('div');
    banner.style.cssText = `
        position: fixed; top: 0; left: 0; right: 0; z-index: 9999;
        padding: 10px; text-align: center; font-weight: bold; font-size: 14px;
        font-family: sans-serif; box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        ${colores[tipo]}
    `;
    banner.innerHTML = `<i style="margin-right:8px;">⚠️</i> ${mensaje}`;
    document.body.appendChild(banner);
}

function mostrarWatermark(texto) {
    const marca = document.createElement('div');
    marca.style.cssText = `
        position: fixed; bottom: 20px; right: 20px; z-index: 9998;
        background: rgba(0,0,0,0.6); color: white; padding: 8px 16px;
        border-radius: 50px; font-weight: bold; font-size: 12px;
        font-family: monospace; pointer-events: none; letter-spacing: 1px;
        opacity: 0.7;
    `;
    marca.textContent = texto;
    document.body.appendChild(marca);
}