<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Configuración Inicial' ?> - <?= SITENAME ?></title>
    <link rel="stylesheet" href="<?php echo URL_CSS; ?>app-alert.css">
    <script src="<?php echo URL_JS; ?>app-alert.js"></script>
    <style>
        /* =========================================
           RESET Y BASE
           ========================================= */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            background-color: #f3f4f6; 
            font-family: 'Inter', system-ui, -apple-system, sans-serif; 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            color: #1f2937;
        }

        /* =========================================
           CONTENEDOR PRINCIPAL
           ========================================= */
        .wizard-wrapper { width: 100%; max-width: 820px; }

        /* =========================================
           HEADER
           ========================================= */
        .wizard-header { text-align: center; margin-bottom: 2rem; }
        .wizard-header .icon-circle {
            display: inline-flex; align-items: center; justify-content: center;
            width: 64px; height: 64px; border-radius: 50%;
            background-color: #f0fdfa; margin-bottom: 1rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .wizard-header .icon-circle svg { width: 32px; height: 32px; color: #0d9488; }
        .wizard-header h1 { font-size: 1.875rem; font-weight: 700; color: #111827; margin-bottom: 0.5rem; }
        .wizard-header p { color: #6b7280; font-size: 0.95rem; }

        /* =========================================
           STEPPER
           ========================================= */
        .stepper {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 2rem; padding: 0 1rem;
        }
        .step-item { display: flex; flex-direction: column; align-items: center; }
        .step-circle {
            width: 40px; height: 40px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.875rem; margin-bottom: 0.5rem;
            border: 2px solid;
        }
        .step-circle.active { background-color: #0d9488; color: white; border-color: #0d9488; }
        .step-circle.inactive { background-color: #e5e7eb; color: #6b7280; border-color: #e5e7eb; }
        .step-label { font-size: 0.75rem; font-weight: 600; letter-spacing: 0.05em; }
        .step-label.active { color: #0d9488; }
        .step-label.inactive { color: #9ca3af; }
        .step-line { flex: 1; height: 2px; background-color: #e5e7eb; margin: 0 1rem; }

        /* =========================================
           CARD
           ========================================= */
        .wizard-card {
            background: white; border-radius: 12px; padding: 2rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
        }
        .wizard-card h2 { font-size: 1.25rem; font-weight: 600; color: #1f2937; margin-bottom: 0.5rem; }
        .wizard-card p.desc { font-size: 0.875rem; color: #6b7280; margin-bottom: 1.5rem; }

        /* =========================================
           FORMULARIOS
           ========================================= */
        .form-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; margin-bottom: 1rem; }
        @media (min-width: 768px) { .form-grid.cols-2 { grid-template-columns: 1fr 1fr; } }
        
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: 0.875rem; font-weight: 500; color: #374151; margin-bottom: 0.35rem; }
        .form-input {
            width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #d1d5db;
            border-radius: 0.5rem; font-size: 0.875rem; outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fff; color: #1f2937;
        }
        .form-input:focus { border-color: #0d9488; box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.2); }

        /* =========================================
           RADIO BUTTONS
           ========================================= */
        .radio-group { display: flex; gap: 1.5rem; margin-top: 0.5rem; flex-wrap: wrap; }
        .radio-group label { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer; color: #374151; }
        .radio-group input[type="radio"] { accent-color: #0d9488; }

        /* =========================================
           FOOTER DE LA CARD
           ========================================= */
        .card-footer {
            display: flex; align-items: center; justify-content: space-between;
            border-top: 1px solid #e5e7eb; padding-top: 1.25rem; margin-top: 1.5rem;
            flex-wrap: wrap; gap: 0.75rem;
        }
        .msg-container { font-size: 0.875rem; font-weight: 500; flex: 1; min-width: 200px; }
        .msg-success { color: #0d9488; }
        .msg-error { color: #dc2626; }
        .msg-info { color: #6b7280; }

        .btn-group { display: flex; gap: 0.75rem; flex-wrap: wrap; }
        
        /* BOTÓN SECUNDARIO */
        .btn-outline {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.55rem 1rem; border: 1px solid #d1d5db; border-radius: 0.5rem;
            background-color: #ffffff; color: #374151; font-size: 0.875rem; font-weight: 500;
            cursor: pointer; transition: all 0.2s;
        }
        .btn-outline:hover { background-color: #f9fafb; border-color: #9ca3af; }
        .btn-outline svg { width: 16px; height: 16px; }

        /* BOTÓN PRIMARIO (VERDE TEAL) */
        .btn-primary {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.55rem 1rem; border: none; border-radius: 0.5rem;
            background-color: #0f766e !important;
            color: #ffffff !important; font-size: 0.875rem; font-weight: 500;
            cursor: pointer; transition: background-color 0.2s;
            box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05);
        }
        .btn-primary:hover { background-color: #115e59 !important; }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-primary svg { width: 16px; height: 16px; }

        /* BOTÓN LINK */
        .btn-link {
            padding: 0.55rem 1rem; color: #4b5563; font-size: 0.875rem; font-weight: 500;
            text-decoration: none; transition: color 0.2s;
            display: inline-flex; align-items: center;
        }
        .btn-link:hover { color: #1f2937; text-decoration: underline; }

        /* =========================================
           REQUISITOS
           ========================================= */
        .req-list { display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem; }
        .req-item {
            display: flex; align-items: flex-start; padding: 1rem; border-radius: 0.5rem; border: 1px solid;
        }
        .req-item.ok { background-color: #f0fdfa; border-color: #ccfbf1; }
        .req-item.fail { background-color: #fef2f2; border-color: #fee2e2; }
        .req-icon { margin-right: 0.75rem; margin-top: 0.125rem; flex-shrink: 0; }
        .req-icon svg { width: 20px; height: 20px; }
        .req-item.ok .req-icon svg { color: #0d9488; }
        .req-item.fail .req-icon svg { color: #dc2626; }
        .req-title { font-size: 0.875rem; font-weight: 600; color: #1f2937; }
        .req-desc { font-size: 0.75rem; color: #6b7280; margin-top: 0.15rem; }

        /* Footer final */
        .wizard-footer { text-align: center; font-size: 0.75rem; color: #9ca3af; margin-top: 1.5rem; }
    </style>
</head>
<body>

    <div class="wizard-wrapper">
        <!-- Header -->
        <div class="wizard-header">
            <div class="icon-circle">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
            </div>
            <h1>Configuración inicial</h1>
            <p>Bienvenido. Vamos a preparar tu sistema paso a paso.</p>
        </div>

        <!-- Stepper -->
        <div class="stepper">
            <?php 
            $steps = [
                0 => 'BASE DE DATOS',
                1 => 'REQUISITOS',
                2 => 'EMPRESA',
                3 => 'SUPERUSUARIO'
            ];
            foreach ($steps as $i => $label): 
                $isActive = ($paso == $i);
                $isCompleted = ($paso > $i);
                $cls = ($isActive || $isCompleted) ? 'active' : 'inactive';
            ?>
                <div class="step-item">
                    <div class="step-circle <?= $cls ?>">
                        <?= $isCompleted ? '✓' : $i ?>
                    </div>
                    <span class="step-label <?= $cls ?>"><?= $label ?></span>
                </div>
                <?php if ($i < 3): ?>
                    <div class="step-line"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- Card Principal -->
        <div class="wizard-card">
            <?php if ($paso == 0): ?>
                <!-- PASO 0: Base de Datos -->
                <h2>Configuración de la base de datos</h2>
                <p class="desc">Ingresa los datos de conexión. Si la base de datos no existe y el usuario tiene permisos, se creará automáticamente.</p>
                
                <form id="form-db">
                    <div class="form-grid cols-2">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Host / Servidor *</label>
                            <input type="text" name="db_host" value="127.0.0.1" class="form-input" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Puerto *</label>
                            <input type="text" name="db_port" value="3306" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: 1rem;">
                        <label>Nombre de la base de datos *</label>
                        <input type="text" name="db_name" value="multiservicio" class="form-input" required>
                    </div>
                    
                    <div class="form-grid cols-2">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Usuario *</label>
                            <input type="text" name="db_user" value="root" class="form-input" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Contraseña</label>
                            <input type="password" name="db_pass" class="form-input">
                        </div>
                    </div>
                    
                    <div class="card-footer">
                        <div id="db-msg" class="msg-container"></div>
                        <div class="btn-group">
                            <button type="button" id="btn-test-db" class="btn-outline">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                Probar conexión
                            </button>
                            <button type="submit" class="btn-primary">
                                Guardar y continuar
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </button>
                        </div>
                    </div>
                </form>

            <?php elseif ($paso == 1): ?>
                <!-- PASO 1: Requisitos -->
                <h2>Verificación del entorno</h2>
                <p class="desc">Antes de continuar, confirmemos que tu servidor cumple con los requisitos.</p>
                
                <div class="req-list">
                    <?php foreach ($requisitos as $req): ?>
                        <div class="req-item <?= $req['ok'] ? 'ok' : 'fail' ?>">
                            <div class="req-icon">
                                <?php if ($req['ok']): ?>
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <?php else: ?>
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="req-title"><?= $req['nombre'] ?></div>
                                <div class="req-desc"><?= $req['detalle'] ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card-footer">
                    <div id="install-msg" class="msg-container"></div>
                    <button type="button" id="btn-install" class="btn-primary">
                        Instalar base de datos
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    </button>
                </div>

            <?php elseif ($paso == 2): ?>
            <!-- PASO 2: Empresa -->
            <h2>Datos de la empresa</h2>
            <p class="desc">Esta información se mostrará en la cabecera y en los reportes. Podrás editarla después.</p>
            
            <form id="form-empresa">
                <div class="form-grid cols-2">
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Nombre de la empresa *</label>
                        <input type="text" name="name" class="form-input" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>RIF / NIT</label>
                        <input type="text" name="nit" placeholder="J-00000000-0" class="form-input">
                    </div>
                </div>
                
                <div class="form-grid cols-2" style="margin-top:1rem;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label>IVA (%)</label>
                        <input type="number" name="iva" value="19" step="0.01" min="0" max="100" class="form-input">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Teléfono</label>
                        <input type="text" name="telefono" class="form-input">
                    </div>
                </div>
                
                <div class="form-group" style="margin-top:1rem;">
                    <label>Dirección</label>
                    <input type="text" name="direccion" class="form-input">
                </div>
                
                <div class="form-grid cols-2" style="margin-top:1rem;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Días de garantía (devolución)</label>
                        <input type="number" name="dias_garantia_devolucion" value="5" min="0" class="form-input">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Días de garantía (servicio)</label>
                        <input type="number" name="dias_garantia_servicio" value="15" min="0" class="form-input">
                    </div>
                </div>

                <div class="card-footer">
                    <a href="<?= URLROOT ?>/setup?step=1" class="btn-link">← Atrás</a>
                    <button type="submit" class="btn-primary">Continuar →</button>
                </div>
            </form>

            <?php elseif ($paso == 3): ?>
                <!-- PASO 3: Superusuario -->
                <h2>Crear superusuario</h2>
                <p class="desc">Este será el administrador principal del sistema.</p>
                
                <form id="form-superusuario">
                    <div class="form-grid cols-2">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Cédula *</label>
                            <input type="text" name="cedula" class="form-input" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Usuario *</label>
                            <input type="text" name="username" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-grid cols-2" style="margin-top:1rem;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" class="form-input" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Apellido *</label>
                            <input type="text" name="apellido" class="form-input" required>
                        </div>
                    </div>
                    
                    <div class="form-grid cols-2" style="margin-top:1rem;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Correo</label>
                            <input type="email" name="email" class="form-input">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Teléfono</label>
                            <input type="text" name="telefono" class="form-input">
                        </div>
                    </div>
                    
                    <div class="form-grid cols-2" style="margin-top:1rem;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Contraseña *</label>
                            <input type="password" name="password" class="form-input" data-password-policy="required" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Repetir Contraseña *</label>
                            <input type="password" name="password2" class="form-input" required>
                        </div>
                    </div>

                    <div class="card-footer">
                        <a href="<?= URLROOT ?>/setup/empresa" class="btn-link">← Atrás</a>
                        <button type="submit" class="btn-primary">Finalizar instalación ✓</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <p class="wizard-footer">Una vez creado el primer usuario, esta pantalla queda deshabilitada permanentemente.</p>
    </div>

    <script src="<?= URL_JS ?>form-validation.js"></script>
    <script>
        const URLROOT = '<?= URLROOT ?>';
        
        function getFormData(form) {
            const fd = new FormData(form);
            return Object.fromEntries(fd.entries());
        }

        // --- Paso 0: Base de Datos ---
        const formDb = document.getElementById('form-db');
        const btnTestDb = document.getElementById('btn-test-db');
        const dbMsg = document.getElementById('db-msg');

        if (btnTestDb) {
            btnTestDb.addEventListener('click', async () => {
                dbMsg.textContent = 'Probando conexión...';
                dbMsg.className = 'msg-container msg-info';
                try {
                    const res = await fetch(`${URLROOT}/setup/probarConexionDb`, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(getFormData(formDb))
                    });
                    const data = await res.json();
                    dbMsg.textContent = data.message;
                    dbMsg.className = data.ok ? 'msg-container msg-success' : 'msg-container msg-error';
                } catch (e) {
                    dbMsg.textContent = 'Error de red.';
                    dbMsg.className = 'msg-container msg-error';
                }
            });
        }

        if (formDb) {
            formDb.addEventListener('submit', async (e) => {
                e.preventDefault();
                dbMsg.textContent = 'Guardando...';
                dbMsg.className = 'msg-container msg-info';
                try {
                    const res = await fetch(`${URLROOT}/setup/guardarConexionDb`, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(getFormData(formDb))
                    });
                    const data = await res.json();
                    if (data.ok) {
                        window.location.href = data.redirect;
                    } else {
                        dbMsg.textContent = data.message;
                        dbMsg.className = 'msg-container msg-error';
                    }
                } catch (e) {
                    dbMsg.textContent = 'Error al guardar.';
                    dbMsg.className = 'msg-container msg-error';
                }
            });
        }

        // --- Paso 1: Instalar ---
        const btnInstall = document.getElementById('btn-install');
        const installMsg = document.getElementById('install-msg');
        if (btnInstall) {
            btnInstall.addEventListener('click', async () => {
                btnInstall.disabled = true;
                installMsg.textContent = 'Instalando tablas...';
                installMsg.className = 'msg-container msg-success';
                try {
                    const res = await fetch(`${URLROOT}/setup/instalar`, { method: 'POST' });
                    const data = await res.json();
                    if (data.ok) {
                        window.location.href = data.redirect;
                    } else {
                        installMsg.textContent = data.message;
                        installMsg.className = 'msg-container msg-error';
                        btnInstall.disabled = false;
                    }
                } catch (e) {
                    installMsg.textContent = 'Error de red.';
                    installMsg.className = 'msg-container msg-error';
                    btnInstall.disabled = false;
                }
            });
        }

        // --- Paso 2: Empresa ---
        const formEmpresa = document.getElementById('form-empresa');
        if (formEmpresa) {
            formEmpresa.addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    const res = await fetch(`${URLROOT}/setup/guardarEmpresa`, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(getFormData(formEmpresa))
                    });
                    const data = await res.json();
                    if (data.ok) {
                        window.location.href = data.redirect;
                    } else {
                        AppAlert.fire({icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#0f766e'});
                    }
                } catch (e) {
                    AppAlert.fire({icon: 'error', title: 'Error de conexión', text: 'No se pudo contactar con el servidor.', confirmButtonColor: '#0f766e'});
                }
            });
        }

        // --- Paso 3: Superusuario ---
        const formSuper = document.getElementById('form-superusuario');
        if (formSuper) {
            formSuper.addEventListener('submit', async (e) => {
                e.preventDefault();
                const password = formSuper.querySelector('[name="password"]').value;
                const confirmation = formSuper.querySelector('[name="password2"]').value;
                if (password !== confirmation) {
                    AppAlert.fire({icon: 'error', title: 'Error', text: 'Las contraseñas no coinciden.'});
                    return;
                }
                try {
                    const res = await fetch(`${URLROOT}/setup/guardarSuperusuario`, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(getFormData(formSuper))
                    });
                    const data = await res.json();
                    if (data.ok) {
                        AppAlert.fire({
                            icon: 'success',
                            title: '¡Instalación completada!',
                            text: data.message,
                            confirmButtonColor: '#0f766e',
                            confirmButtonText: 'Ir al dashboard'
                        }).then(() => {
                            window.location.href = data.redirect;
                        });
                    } else {
                        AppAlert.fire({icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#0f766e'});
                    }
                } catch (e) {
                    AppAlert.fire({icon: 'error', title: 'Error de conexión', text: 'No se pudo contactar con el servidor.', confirmButtonColor: '#0f766e'});
                }
            });
        }
    </script>
</body>
</html>