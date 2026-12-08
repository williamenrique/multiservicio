<?php
class ControllerSetup extends Controller {

    public function index() {
        if (SetupHelper::isInstalled()) {
            redirect('auth');
        }

        if (isset($_GET['step']) && $_GET['step'] == 1) {
            return $this->renderWizard(1, [
                'requisitos' => $this->verificarRequisitos(),
                'dbOk'       => SetupHelper::dbExisteYEsAccesible(),
            ]);
        }

        return $this->renderWizard(0, []);
    }

    private function renderWizard($paso, $data) {
        $data['paso'] = $paso;
        $data['pageTitle'] = 'Configuración inicial';
        $this->view('setup/index', $data);
    }

    // ─── Paso 0: Probar conexión ────────────────────────────
    public function probarConexionDb() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['ok' => false, 'message' => 'Método no permitido.'], 405);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            $dbConfig = $this->validarConexionDb(is_array($input) ? $input : []);
        } catch (InvalidArgumentException $e) {
            return $this->jsonResponse(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        try {
            $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};charset=utf8mb4";
            $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $stmt = $pdo->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :db");
            $stmt->execute([':db' => $dbConfig['name']]);
            $existe = (bool)$stmt->fetchColumn();

            if (!$existe) {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbConfig['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                return $this->jsonResponse([
                    'ok' => true, 
                    'message' => "Conexión exitosa. La BD '{$dbConfig['name']}' no existía y se creó."
                ]);
            }

            return $this->jsonResponse(['ok' => true, 'message' => "Conexión exitosa a '{$dbConfig['name']}'."]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    // ─── Paso 0: Guardar conexión en .env ───────────────────
    public function guardarConexionDb() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['ok' => false, 'message' => 'Método no permitido.'], 405);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            $dbConfig = $this->validarConexionDb(is_array($input) ? $input : []);
        } catch (InvalidArgumentException $e) {
            return $this->jsonResponse(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        try {
            $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};charset=utf8mb4";
            $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbConfig['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            return $this->jsonResponse(['ok' => false, 'message' => 'No se pudo conectar: ' . $e->getMessage()], 400);
        }

        $envPath = dirname(APPROOT) . '/.env';
        try {
            $envContent = $this->generarEnvContent([
                'DB_HOST' => $dbConfig['host'],
                'DB_PORT' => $dbConfig['port'],
                'DB_NAME' => $dbConfig['name'],
                'DB_USER' => $dbConfig['user'],
                'DB_PASS' => $dbConfig['pass'],
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['ok' => false, 'message' => 'No se pudo preparar .env: ' . $e->getMessage()], 500);
        }

        if (file_put_contents($envPath, $envContent, LOCK_EX) !== strlen($envContent)) {
            return $this->jsonResponse([
                'ok' => false, 
                'message' => 'No se pudo escribir el archivo .env. Verifica permisos en la raíz del proyecto.'
            ], 500);
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($envPath, true);
        }

        return $this->jsonResponse([
            'ok' => true, 
            'message' => 'Credenciales guardadas en .env. Ahora instala las tablas.',
            'redirect' => URLROOT . '/setup?step=1'
        ]);
    }

    private function validarConexionDb(array $input): array {
        $host = $input['db_host'] ?? '';
        $portInput = $input['db_port'] ?? '3306';
        $name = $input['db_name'] ?? '';
        $user = $input['db_user'] ?? '';
        $pass = $input['db_pass'] ?? '';

        if (!is_string($host) || !is_string($name) || !is_string($user)
            || (!is_string($portInput) && !is_int($portInput)) || !is_string($pass)) {
            throw new InvalidArgumentException('Los datos de conexión no son válidos.');
        }
        $host = trim($host);
        $portText = trim((string)$portInput);
        $name = trim($name);
        $user = trim($user);
        if ($host === '' || $name === '' || $user === '') {
            throw new InvalidArgumentException('Completa host, nombre de BD y usuario.');
        }
        if (!preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $name)) {
            throw new InvalidArgumentException('El nombre de la BD solo puede contener letras, números y guion bajo (máximo 64 caracteres).');
        }
        if (strlen($host) > 255 || !preg_match('/\A[a-zA-Z0-9._:\-\[\]]+\z/', $host)
            || strlen($user) > 255 || strlen($pass) > 4096
            || preg_match('/[\r\n\x00]/', $user . $pass)) {
            throw new InvalidArgumentException('Los datos de conexión exceden el formato permitido.');
        }
        $port = filter_var($portText, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if ($port === false) {
            throw new InvalidArgumentException('El puerto debe estar entre 1 y 65535.');
        }

        return ['host' => $host, 'port' => (string)$port, 'name' => $name, 'user' => $user, 'pass' => $pass];
    }

    private function generarEnvContent(array $db): string {
        $envPath = dirname(APPROOT) . '/.env';
        $existing = EnvFile::read($envPath);

        $merged = array_merge($existing, $db);

        $defaults = [
            'URLROOT'        => ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
            'SITENAME'       => 'Taller Pro',
            'ENVIRONMENT'    => 'production',
            'TIMEZONE'       => 'America/Caracas',
            'SECRET_KEY'     => bin2hex(random_bytes(32)),
            'SECRET_IV'      => bin2hex(random_bytes(16)),
            'MAIL_HOST'      => 'smtp.gmail.com',
            'MAIL_PORT'      => '587',
            'MAIL_USERNAME'  => '',
            'MAIL_PASSWORD'  => '',
            'MAIL_ENCRYPTION'=> 'tls',
            'MAIL_FROM_ADDRESS' => '',
            'MAIL_FROM_NAME'=> 'Taller Pro',
            'MAIL_ADMIN'     => '',
            'WHATSAPP_API_URL' => 'http://localhost:3000/enviar-pedido',
            'WHATSAPP_TIMEOUT' => '10',
            'WHATSAPP_ADMIN_PHONE' => '',
        ];
        foreach ($defaults as $k => $v) {
            if (!isset($merged[$k]) || $merged[$k] === '') $merged[$k] = $v;
        }

        $lines = [
            "# ============================================",
            "# CONFIGURACIÓN GENERADA POR SETUP",
            "# Fecha: " . date('Y-m-d H:i:s'),
            "# ============================================",
            "",
            "# --- BASE DE DATOS ---",
        ];
        foreach (['DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASS'] as $k) {
            $lines[] = "{$k}=" . EnvFile::quote((string)$merged[$k]);
        }
        $lines[] = "";
        $lines[] = "# --- GENERAL ---";
        foreach (['URLROOT','SITENAME','ENVIRONMENT','TIMEZONE'] as $k) {
            $lines[] = "{$k}=" . EnvFile::quote((string)$merged[$k]);
        }
        $lines[] = "";
        $lines[] = "# --- SEGURIDAD ---";
        foreach (['SECRET_KEY','SECRET_IV'] as $k) {
            $lines[] = "{$k}=" . EnvFile::quote((string)$merged[$k]);
        }
        $lines[] = "";
        $lines[] = "# --- EMAIL ---";
        foreach (['MAIL_HOST','MAIL_PORT','MAIL_USERNAME','MAIL_PASSWORD','MAIL_ENCRYPTION','MAIL_FROM_ADDRESS','MAIL_FROM_NAME','MAIL_ADMIN'] as $k) {
            $lines[] = "{$k}=" . EnvFile::quote((string)$merged[$k]);
        }
        $lines[] = "";
        $lines[] = "# --- WHATSAPP ---";
        foreach (['WHATSAPP_API_URL','WHATSAPP_TIMEOUT','WHATSAPP_ADMIN_PHONE'] as $k) {
            $lines[] = "{$k}=" . EnvFile::quote((string)$merged[$k]);
        }
        $lines[] = "";

        return implode("\n", $lines);
    }

    // ─── Paso 1: Instalar tablas ────────────────────────────
    public function instalar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['ok' => false, 'message' => 'Método no permitido.'], 405);
        }

        $startedAt = microtime(true);
        logSystemEvent('INFO', 'MIGRACION', 'Instalación de schema.sql iniciada.', [
            'ARCHIVO' => 'schema.sql',
        ]);
        try {
            $migrator = new Migrator();
            $log = $migrator->ejecutarPendientes();
        } catch (Throwable $e) {
            logSystemEvent('ERROR', 'MIGRACION', 'No se pudo completar la instalación de schema.sql.', [
                'ARCHIVO' => 'schema.sql',
                'ERROR' => $e->getMessage(),
                'DURACION_MS' => number_format((microtime(true) - $startedAt) * 1000, 2, '.', ''),
            ]);
            return $this->jsonResponse([
                'ok' => false, 
                'message' => 'No se pudo instalar: ' . $e->getMessage()
            ], 500);
        }

        $errCount = count(array_filter($log, fn($l) => !$l['ok']));
        if ($errCount > 0) {
            logSystemEvent('ERROR', 'MIGRACION', 'Instalación de schema.sql finalizada con errores.', [
                'ARCHIVO' => 'schema.sql',
                'RESULTADOS' => count($log),
                'ERRORES' => $errCount,
                'DURACION_MS' => number_format((microtime(true) - $startedAt) * 1000, 2, '.', ''),
            ]);
            return $this->jsonResponse([
                'ok' => false,
                'message' => "Hubo {$errCount} error(es) al crear las tablas.",
                'log' => $log
            ], 500);
        }

        logSystemEvent('INFO', 'MIGRACION', 'schema.sql ejecutado correctamente.', [
            'ARCHIVO' => 'schema.sql',
            'RESULTADOS' => count($log),
            'DURACION_MS' => number_format((microtime(true) - $startedAt) * 1000, 2, '.', ''),
        ]);
        return $this->jsonResponse([
            'ok' => true,
            'message' => 'Base de datos instalada correctamente.',
            'redirect' => URLROOT . '/setup/empresa'
        ]);
    }

    // ─── Paso 2: Empresa ────────────────────────────────────
    public function empresa() {
        if (SetupHelper::isInstalled()) return $this->denegarPorInicializado();
        $this->renderWizard(2, []);
    }

    public function guardarEmpresa() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['ok' => false, 'message' => 'Método no permitido.'], 405);
        }
        $input = json_decode(file_get_contents('php://input'), true);

        $emp = [
            'name'                     => strtoupper(trim($input['name'] ?? '')),
            'nit'                      => strtoupper(trim($input['nit'] ?? '')),
            'iva'                      => (float)($input['iva'] ?? 19),
            'direccion'                => strtoupper(trim($input['direccion'] ?? '')),
            'telefono'                 => trim($input['telefono'] ?? ''),
            'dias_garantia_devolucion' => (int)($input['dias_garantia_devolucion'] ?? 5),
            'dias_garantia_servicio'   => (int)($input['dias_garantia_servicio'] ?? 15),
        ];

        if ($emp['name'] === '') {
            return $this->jsonResponse(['ok' => false, 'message' => 'El nombre de la empresa es obligatorio.'], 422);
        }

        $_SESSION['_setup_empresa'] = $emp;
        return $this->jsonResponse([
            'ok' => true, 
            'message' => 'Datos de la empresa guardados.',
            'redirect' => URLROOT . '/setup/superusuario'
        ]);
    }
    // ─── Paso 3: Superusuario ───────────────────────────────
    public function superusuario() {
        if (SetupHelper::isInstalled()) return $this->denegarPorInicializado();
        $this->renderWizard(3, []);
    }

    public function guardarSuperusuario() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['ok' => false, 'message' => 'Método no permitido.'], 405);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            return $this->jsonResponse(['ok' => false, 'message' => 'Los datos enviados no son válidos.'], 400);
        }

        $readText = static function (string $key) use ($input): string {
            $value = $input[$key] ?? '';
            return is_string($value) ? trim($value) : '';
        };
        $emailInput = $input['email'] ?? '';

        $emp = $_SESSION['_setup_empresa'] ?? null;
        if (!$emp) {
            return $this->jsonResponse(['ok' => false, 'message' => 'Primero guarda los datos de la empresa.'], 400);
        }

        $usr = [
            'cedula'   => strtoupper($readText('cedula')),
            'nombre'   => strtoupper($readText('nombre')),
            'apellido' => strtoupper($readText('apellido')),
            'email'    => $readText('email'),
            'telefono' => $readText('telefono'),
            'username' => strtoupper($readText('username')),
            'password' => $input['password'] ?? '',
            'password2'=> $input['password2'] ?? '',
        ];

        $errores = [];
        if ($usr['cedula'] === '') $errores[] = 'Cédula obligatoria.';
        if ($usr['nombre'] === '') $errores[] = 'Nombre obligatorio.';
        if ($usr['apellido'] === '') $errores[] = 'Apellido obligatorio.';
        if ($usr['username'] === '') $errores[] = 'Usuario obligatorio.';
        if (!is_string($emailInput) || ($usr['email'] !== '' && !Validator::isValidEmail($usr['email']))) {
            $errores[] = 'El correo electrónico no es válido.';
        }
        $errores = array_merge($errores, Validator::passwordErrors($usr['password']));
        if ($usr['password'] !== $usr['password2']) $errores[] = 'Las contraseñas no coinciden.';

        if ($errores) {
            return $this->jsonResponse(['ok' => false, 'message' => implode(' ', $errores)], 422);
        }

        $envPath = dirname(APPROOT) . DIRECTORY_SEPARATOR . '.env';
        $originalEnv = null;
        try {
            $db = Database::getInstance();
            if (!$db->beginTransaction()) {
                throw new RuntimeException('No se pudo iniciar la transacción de instalación.');
            }

            // 1. Empresa (columnas reales del schema)
            $db->query("INSERT INTO table_company_settings 
                        (id, name, nit, iva, direccion, telefono, dias_garantia_devolucion, dias_garantia_servicio) 
                        VALUES (1, :name, :nit, :iva, :dir, :tel, :dias_devolucion, :dias_servicio)");
            $db->bind(':name', $emp['name']);
            $db->bind(':nit',  $emp['nit']);
            $db->bind(':iva',  $emp['iva']);
            $db->bind(':dir',  $emp['direccion']);
            $db->bind(':tel',  $emp['telefono']);
            $db->bind(':dias_devolucion', $emp['dias_garantia_devolucion']);
            $db->bind(':dias_servicio', $emp['dias_garantia_servicio']);
            $db->execute();

            // 2. Staff (id VARCHAR 'STAFF-001')
            $staffId = 'STAFF-001';
            $db->query("INSERT INTO table_staff (id, cedula, nombre, cargo, telefono, email, direccion, foto, estado) 
                                    VALUES (:id, :cedula, :nombre, 'ADMINISTRADOR', :tel, :email, :dir, 'assets/img/default.png', 'ACTIVO')");
            $db->bind(':id', $staffId);
            $db->bind(':cedula', $usr['cedula']);
            $db->bind(':nombre', $usr['nombre'] . ' ' . $usr['apellido']);
            $db->bind(':tel', $usr['telefono']);
            $db->bind(':email', $usr['email']);
            $db->bind(':dir', $emp['direccion']);
            $db->execute();

            // 3. Usuario (sin columnas 'email' ni 'nombre')
            $hash = password_hash($usr['password'], PASSWORD_BCRYPT);
            $db->query("INSERT INTO table_usuarios (staff_id, role_id, username, password, estado) 
                        VALUES (:staff_id, 1, :username, :password, 'ACTIVO')");
            $db->bind(':staff_id', $staffId);
            $db->bind(':username', $usr['username']);
            $db->bind(':password', $hash);
            $db->execute();
            $userId = $db->lastInsertId();

            $originalEnv = EnvFile::updateValues($envPath, ['SITENAME' => $emp['name']]);
            if (!$db->commit()) {
                throw new RuntimeException('No se pudo confirmar la instalación en la base de datos.');
            }
            $originalEnv = null;

            $_SESSION['user_id']       = $userId;
            $_SESSION['user_nick']     = $usr['username'];
            $_SESSION['user_email']    = $usr['email'];
            $_SESSION['user_nombre']   = $usr['nombre'] . ' ' . $usr['apellido'];
            $_SESSION['user_role']     = 'ADMINISTRADOR';
            $_SESSION['user_role_id']  = 1;
            $_SESSION['user_staff_id'] = $staffId;
            $_SESSION['user_foto']     = 'assets/img/default.png';
            $_SESSION['tipo_cliente']  = function_exists('detectarTipoCliente') ? detectarTipoCliente() : 'WEB';

            unset($_SESSION['_setup_empresa']);

            return $this->jsonResponse([
                'ok' => true,
                'message' => 'Sistema inicializado.',
                'redirect' => URLROOT . '/dashboard'
            ]);

        } catch (Throwable $e) {
            if (isset($db) && $db->getConnection()->inTransaction()) {
                try {
                    $db->rollBack();
                } catch (Throwable $rollbackError) {
                    error_log('No se pudo revertir la instalación: ' . $rollbackError->getMessage());
                }
            }
            if (is_string($originalEnv)) {
                try {
                    EnvFile::restoreContents($envPath, $originalEnv);
                } catch (Throwable $restoreError) {
                    error_log('No se pudo restaurar .env durante la instalación: ' . $restoreError->getMessage());
                }
            }
            return $this->jsonResponse(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    private function verificarRequisitos(): array {
        return [
            ['nombre' => 'PHP 8.0+', 'ok' => version_compare(PHP_VERSION, '8.0.0', '>='), 'detalle' => 'Versión: ' . PHP_VERSION],
            ['nombre' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'detalle' => extension_loaded('pdo_mysql') ? 'OK' : 'Falta'],
            ['nombre' => 'mbstring', 'ok' => extension_loaded('mbstring'), 'detalle' => extension_loaded('mbstring') ? 'OK' : 'Falta'],
            ['nombre' => 'GD', 'ok' => extension_loaded('gd'), 'detalle' => extension_loaded('gd') ? 'OK' : 'Falta'],
            ['nombre' => 'Conexión BD', 'ok' => SetupHelper::dbExisteYEsAccesible(), 'detalle' => SetupHelper::dbExisteYEsAccesible() ? 'Conexión OK' : 'Configura la BD'],
        ];
    }

    private function denegarPorInicializado() {
        http_response_code(403);
        echo '<h1>403 · Sistema ya inicializado</h1>';
        exit;
    }
}