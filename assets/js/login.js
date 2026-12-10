/**
 * Manejo del formulario de Login mediante Fetch API.
 */
document.addEventListener('DOMContentLoaded', function () {
    const formLogin = document.getElementById('formLogin');
    const btnSubmit = document.getElementById('btnSubmit');

    if (formLogin) {
        formLogin.addEventListener('submit', async function (e) {
            e.preventDefault();

            const usuario = document.getElementById('usuario').value;
            const password = document.getElementById('password').value;
            const csrf_token = document.getElementById('csrf_token').value;

            realizarLogin(usuario, password, csrf_token); // Llamada inicial
        });
    }

    // Botón "Olvidé mi contraseña" o similar
    const btnOlvidar = document.getElementById('btnForgotPassword');
    if (btnOlvidar) {
        btnOlvidar.addEventListener('click', (e) => {
            e.preventDefault();
            abrirModalRecuperacion();
        });
    }

    async function abrirModalRecuperacion() {
        const { value: identificador } = await AppAlert.fire({
            title: 'Recuperar Acceso',
            text: 'Ingrese su Usuario, Correo o Cédula para validar su identidad.',
            input: 'text',
            inputPlaceholder: 'Identificador...',
            showCancelButton: true,
            confirmButtonText: 'Enviar Solicitud',
            confirmButtonColor: '#39FF14',
            cancelButtonText: 'Cancelar',
            inputValidator: (value) => {
                if (!value) return 'Debe ingresar un dato válido';
            }
        });

        if (identificador) {
            try {
                AppUtils.showLoading('Validando...');
                const csrfToken = document.getElementById('csrf_token')?.value || '';
                const res = await fetch(`${URLROOT}/auth/solicitarRecuperacion`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ identificador })
                });

                AppUtils.hideLoading();
                const result = await res.json();

                if (result.success) {
                    AppUtils.showToast(result.mensaje || 'Solicitud enviada al administrador', 'success');
                } else {
                    AppUtils.showToast(result.error || 'No se pudo procesar la solicitud', 'error');
                }
            } catch (error) {
                AppUtils.hideLoading();
                AppUtils.showToast('Error de comunicación con el servidor', 'error');
            }
        }
    }

    /**
     * Realiza la petición asíncrona al servidor.
     * @param {boolean} force - Si es true, el servidor cerrará cualquier sesión previa.
     */
    async function realizarLogin(usuario, password, csrf_token, force = false) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = "Verificando...";
        // Leer si hay una redirección forzada (para el panel de mantenimiento)
        const redirectInput = document.getElementById('redirect_to');
        const redirect_to = redirectInput ? redirectInput.value : null;

        try {
            const response = await fetch(`${URLROOT}/auth/login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    usuario,
                    password,
                    csrf_token,
                    force,
                    redirect_to // <--- Enviar al backend
                })
            });

            const result = await response.json();

            if (!response.ok && !result.session_exists) {
                throw new Error(result.error || 'Error en la autenticación');
            }

            if (response.ok && result.success) {
                // Si las credenciales son válidas, JavaScript redirecciona al Dashboard de inmediato
                window.location.href = result.redirect;
            } else if (result.session_exists) {
                // Caso especial: Sesión abierta detectada
                btnSubmit.disabled = false;
                btnSubmit.textContent = "Ingresar al Sistema";

                const confirmed = await AppAlert.confirm(
                    'Sesión activa',
                    result.error || 'Ya existe una sesión abierta para este usuario.',
                    {
                        confirmButtonText: 'Cerrar sesión remota y entrar aquí',
                        cancelButtonText: 'Cancelar'
                    }
                );
                if (confirmed) await realizarLogin(usuario, password, csrf_token, true);
            } else {
                btnSubmit.disabled = false;
                btnSubmit.textContent = "Ingresar al Sistema";
                AppUtils.showAlert('No se pudo iniciar sesión', result.error || 'Error en la autenticación.', 'error');
            }

        } catch (error) {
            btnSubmit.disabled = false;
            btnSubmit.textContent = "Ingresar al Sistema";
            AppUtils.showAlert('Error de conexión', error.message || 'No se pudo contactar con el servidor.', 'error');
        }
    }
});
