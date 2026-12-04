<?php
$suspendido = !empty($data['suspendido']);
$titulo = (string)($data['titulo'] ?? ($suspendido ? 'Servicio suspendido' : 'Mantenimiento programado'));
$mensaje = (string)($data['mensaje'] ?? 'Estamos trabajando para restablecer el servicio lo antes posible.');
$tipo = (string)($data['tipo'] ?? ($suspendido ? 'suspendido' : 'mantenimiento'));
$disponibleEn = $data['disponible_en'] ?? null;
$marca = htmlspecialchars((string)SITENAME, ENT_QUOTES, 'UTF-8');
$tituloHtml = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
$mensajeHtml = nl2br(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'));
$estado = $suspendido ? 'Servicio temporalmente suspendido' : 'Estamos realizando mejoras';
$disponibilidad = null;

if (is_string($disponibleEn) && $disponibleEn !== '') {
    try {
        $disponibilidad = (new DateTimeImmutable($disponibleEn))->format('d/m/Y \a \l\a\s H:i');
    } catch (Exception $e) {
        $disponibilidad = null;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#101827">
    <title><?php echo $tituloHtml; ?> | <?php echo $marca; ?></title>
    <style>
        :root {
            color-scheme: dark;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #0b1220;
            color: #f8fafc;
        }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 28px 18px;
            background:
                radial-gradient(ellipse at 12% 8%, rgba(34, 197, 94, .13), transparent 38%),
                radial-gradient(ellipse at 90% 92%, rgba(59, 130, 246, .14), transparent 42%),
                #0b1220;
        }
        .shell { width: min(100%, 760px); }
        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
            color: #dbeafe;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: .13em;
            text-transform: uppercase;
        }
        .brand-mark {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #84cc16;
            box-shadow: 0 0 18px rgba(132, 204, 22, .75);
        }
        .card {
            overflow: hidden;
            border: 1px solid rgba(148, 163, 184, .2);
            border-radius: 28px;
            background: linear-gradient(145deg, rgba(30, 41, 59, .96), rgba(15, 23, 42, .98));
            box-shadow: 0 28px 90px rgba(0, 0, 0, .38);
        }
        .accent { height: 5px; background: <?php echo $suspendido ? '#fb7185' : '#fbbf24'; ?>; }
        .content { padding: clamp(26px, 6vw, 54px); text-align: center; }
        .icon-wrap {
            width: 82px;
            height: 82px;
            display: grid;
            place-items: center;
            margin: 0 auto 23px;
            border: 1px solid <?php echo $suspendido ? 'rgba(251,113,133,.25)' : 'rgba(251,191,36,.25)'; ?>;
            border-radius: 25px;
            background: <?php echo $suspendido ? 'rgba(244,63,94,.12)' : 'rgba(245,158,11,.12)'; ?>;
            font-size: 35px;
        }
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid <?php echo $suspendido ? 'rgba(251,113,133,.28)' : 'rgba(251,191,36,.28)'; ?>;
            border-radius: 999px;
            color: <?php echo $suspendido ? '#fda4af' : '#fcd34d'; ?>;
            background: <?php echo $suspendido ? 'rgba(244,63,94,.08)' : 'rgba(245,158,11,.08)'; ?>;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .09em;
            text-transform: uppercase;
        }
        .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        h1 { margin: 19px 0 12px; font-size: clamp(27px, 5vw, 40px); line-height: 1.12; letter-spacing: -.035em; }
        .lead { max-width: 560px; margin: 0 auto; color: #cbd5e1; font-size: 16px; line-height: 1.75; overflow-wrap: anywhere; }
        .availability {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 13px;
            margin: 30px auto 0;
            padding: 17px 20px;
            max-width: 490px;
            border: 1px solid rgba(148, 163, 184, .17);
            border-radius: 18px;
            background: rgba(2, 6, 23, .3);
            text-align: left;
        }
        .clock {
            display: grid;
            place-items: center;
            width: 43px;
            height: 43px;
            flex: 0 0 auto;
            border-radius: 14px;
            background: rgba(132, 204, 22, .13);
            color: #bef264;
            font-size: 20px;
        }
        .availability-label { color: #94a3b8; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .availability-time { margin-top: 4px; color: #f8fafc; font-size: 15px; font-weight: 800; }
        .connection-note { display: none; margin-top: 10px; color: #fbbf24; font-size: 12px; }
        .footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin-top: 29px;
            color: #94a3b8;
            font-size: 12px;
        }
        .footer-separator { color: #475569; }
        .reload-state { display: none; margin: 24px auto 0; color: #bef264; font-size: 14px; font-weight: 700; }
        .countdown {
            display: inline-grid;
            place-items: center;
            width: 34px;
            height: 34px;
            margin-left: 5px;
            border: 1px solid rgba(190, 242, 100, .35);
            border-radius: 50%;
            font-variant-numeric: tabular-nums;
        }
        .reload-button {
            margin-top: 22px;
            padding: 12px 19px;
            border: 1px solid rgba(148, 163, 184, .27);
            border-radius: 12px;
            color: #e2e8f0;
            background: rgba(148, 163, 184, .08);
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s ease, transform .2s ease;
        }
        .reload-button:hover { transform: translateY(-1px); background: rgba(148, 163, 184, .15); }
        @media (max-width: 480px) {
            body { padding: 20px 14px; }
            .card { border-radius: 22px; }
            .availability { align-items: flex-start; padding: 15px; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
    <main class="shell">
        <div class="brand"><span class="brand-mark" aria-hidden="true"></span><?php echo $marca; ?></div>
        <section class="card" aria-labelledby="page-title">
            <div class="accent"></div>
            <div class="content">
                <div class="icon-wrap" aria-hidden="true">
                    <?php if ($suspendido): ?>
                        <svg width="37" height="37" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="color:#fda4af">
                            <rect x="4" y="10" width="16" height="11" rx="2"></rect>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                            <path d="M12 14v3"></path>
                        </svg>
                    <?php else: ?>
                        <svg width="37" height="37" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="color:#fcd34d">
                            <path d="M14.7 6.3a5 5 0 0 0-6.6 6.6L3 18l3 3 5.1-5.1a5 5 0 0 0 6.6-6.6L14 13l-3-3 3.7-3.7Z"></path>
                            <path d="m18 5 1-1"></path>
                        </svg>
                    <?php endif; ?>
                </div>
                <div class="eyebrow"><span class="dot" aria-hidden="true"></span><?php echo htmlspecialchars($estado, ENT_QUOTES, 'UTF-8'); ?></div>
                <h1 id="page-title"><?php echo $tituloHtml; ?></h1>
                <p class="lead"><?php echo $mensajeHtml; ?></p>

                <div class="availability" aria-live="polite">
                    <span class="clock" aria-hidden="true">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 2"></path>
                        </svg>
                    </span>
                    <div>
                        <div class="availability-label"><?php echo $disponibilidad ? 'Disponibilidad estimada · hora local' : 'Estado del servicio'; ?></div>
                        <div class="availability-time" id="availabilityText">
                            <?php echo $disponibilidad ? 'Disponible el ' . htmlspecialchars($disponibilidad, ENT_QUOTES, 'UTF-8') : 'Volveremos cuando finalicen los trabajos.'; ?>
                        </div>
                    </div>
                </div>

                <div class="reload-state" id="reloadState" role="status" aria-live="assertive">
                    Estado actualizado. Recargando en <span class="countdown" id="countdown">10</span>
                </div>
                <div class="connection-note" id="connectionNote" role="status">No se pudo verificar el estado en este momento; seguiremos intentando.</div>
                <button class="reload-button" type="button" onclick="window.location.reload()">Comprobar nuevamente</button>
                <div class="footer">
                    <span>Sistema y catálogo temporalmente no disponibles</span>
                    <span class="footer-separator" aria-hidden="true">•</span>
                    <span>Esta página se actualizará automáticamente</span>
                </div>
            </div>
        </section>
    </main>
    <script>
        (function () {
            const endpoint = <?php echo json_encode(URLROOT . '/mantenimiento/estado-publico', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const currentType = <?php echo json_encode($tipo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const initialAvailability = <?php echo json_encode($disponibleEn, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const systemTimeZone = <?php echo json_encode(date_default_timezone_get(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const availabilityText = document.getElementById('availabilityText');
            const reloadState = document.getElementById('reloadState');
            const countdown = document.getElementById('countdown');
            const connectionNote = document.getElementById('connectionNote');
            let reloadTimer = null;
            let checking = false;

            function startReloadCountdown() {
                if (reloadTimer) return;
                reloadState.style.display = 'block';
                let remaining = 10;
                countdown.textContent = String(remaining);
                reloadTimer = window.setInterval(function () {
                    remaining -= 1;
                    countdown.textContent = String(Math.max(remaining, 0));
                    if (remaining <= 0) {
                        window.clearInterval(reloadTimer);
                        window.location.reload();
                    }
                }, 1000);
            }

            async function checkStatus() {
                if (checking || reloadTimer) return;
                checking = true;
                try {
                    const response = await fetch(endpoint + '?_=' + Date.now(), {
                        cache: 'no-store',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    if (!response.ok) {
                        connectionNote.style.display = 'block';
                        return;
                    }
                    const result = await response.json();
                    if (!result.success) {
                        connectionNote.style.display = 'block';
                        return;
                    }
                    connectionNote.style.display = 'none';
                    const status = result.estado_publico;
                    if (!status || !status.bloqueado || status.tipo !== currentType) {
                        startReloadCountdown();
                        return;
                    }
                    if (status.disponible_en) {
                        const date = new Date(status.disponible_en);
                        if (!Number.isNaN(date.getTime())) {
                            availabilityText.textContent = 'Disponible el ' + new Intl.DateTimeFormat('es', {
                                dateStyle: 'medium',
                                timeStyle: 'short',
                                timeZone: systemTimeZone
                            }).format(date);
                        }
                    }
                } catch (error) {
                    connectionNote.style.display = 'block';
                } finally {
                    checking = false;
                }
            }

            if (initialAvailability) {
                const end = new Date(initialAvailability).getTime();
                if (Number.isFinite(end) && end <= Date.now()) checkStatus();
            }
            window.setInterval(checkStatus, 5000);
        })();
    </script>
</body>
</html>
