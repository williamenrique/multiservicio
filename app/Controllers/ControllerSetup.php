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
        
        $host = trim($input['db_host'] ?? '');
        $port = trim($input['db_port'] ?? '3306');
        $dbname = trim($input['db_name'] ?? '');
        $user = trim($input['db_user'] ?? '');
        $pass = $input['db_pass'] ?? '';

        if (empty($host) || empty($dbname) || empty($user)) {
            return $this->jsonResponse(['ok' => false, 'message' => 'Completa host, nombre de BD y usuario.'], 422);
        }

        try {
            $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $stmt = $pdo->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :db");
            $stmt->execute([':db' => $dbname]);
            $existe = (bool)$stmt->fetchColumn();

            if (!$existe) {
                $safeDb = str_replace('`', '', $dbname);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                return $this->jsonResponse([
                    'ok' => true, 
                    'message' => "Conexión exitosa. La BD '{$dbname}' no existía y se creó."
                ]);
            }

            return $this->jsonResponse(['ok' => true, 'message' => "Conexión exitosa a '{$dbname}'."]);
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
        
        $host = trim($input['db_host'] ?? '');
        $port = trim($input['db_port'] ?? '3306');
        $dbname = trim($input['db_name'] ?? '');
        $user = trim($input['db_user'] ?? '');
        $pass = $input['db_pass'] ?? '';

        try {
            $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $safeDb = str_replace('`', '', $dbname);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            return $this->jsonResponse(['ok' => false, 'message' => 'No se pudo conectar: ' . $e->getMessage()], 400);
        }

        $envPath = dirname(APPROOT) . '/.env';
        $envContent = $this->generarEnvContent([
            'DB_HOST' => $host,
            'DB_PORT' => $port,
            'DB_NAME' => $dbname,
            'DB_USER' => $user,
            'DB_PASS' => $pass,
        ]);

        if (file_put_contents($envPath, $envContent) === false) {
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

    private function generarEnvContent(array $db): string {
        $envPath = dirname(APPROOT) . '/.env';
        $existing = [];
        if (file_exists($envPath)) {
            foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                $key = trim($k);
                $value = trim($v);
                if (in_array($key, ['MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_ENCRYPTION', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME', 'MAIL_ADMIN'], true)) {
                    if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
                        $value = stripcslashes(substr($value, 1, -1));
                    } elseif (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'") {
                        $value = substr($value, 1, -1);
                    }
                }
                $existing[$key] = $value;
            }
        }

        $merged = array_merge($existing, $db);

        $defaults = [
            'URLROOT'        => (isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] : 'http://localhost'),
            'SITENAME'       => 'Taller Pro',
            'ENVIRONMENT'    => 'development',
            'TIMEZONE'       => 'America/Caracas',
            'SECRET_KEY'     => '$multi$erc10',
            'SECRET_IV'      => '20242025',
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
            $lines[] = "{$k}={$merged[$k]}";
        }
        $lines[] = "";
        $lines[] = "# --- GENERAL ---";
        foreach (['URLROOT','SITENAME','ENVIRONMENT','TIMEZONE'] as $k) {
            $lines[] = "{$k}={$merged[$k]}";
        }
        $lines[] = "";
        $lines[] = "# --- SEGURIDAD ---";
        foreach (['SECRET_KEY','SECRET_IV'] as $k) {
            $lines[] = "{$k}={$merged[$k]}";
        }
        $lines[] = "";
        $lines[] = "# --- EMAIL ---";
        foreach (['MAIL_HOST','MAIL_PORT','MAIL_USERNAME','MAIL_PASSWORD','MAIL_ENCRYPTION','MAIL_FROM_ADDRESS','MAIL_FROM_NAME','MAIL_ADMIN'] as $k) {
            $lines[] = "{$k}=" . $this->quoteEnvValue((string)$merged[$k]);
        }
        $lines[] = "";
        $lines[] = "# --- WHATSAPP ---";
        foreach (['WHATSAPP_API_URL','WHATSAPP_TIMEOUT','WHATSAPP_ADMIN_PHONE'] as $k) {
            $lines[] = "{$k}={$merged[$k]}";
        }
        $lines[] = "";

        return implode("\n", $lines);
    }

    private function quoteEnvValue(string $value): string {
        if (preg_match('/[\r\n\x00]/', $value)) {
            throw new InvalidArgumentException('Los parámetros de correo no pueden contener saltos de línea.');
        }
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }

    // ─── Paso 1: Instalar tablas ────────────────────────────
    public function instalar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['ok' => false, 'message' => 'Método no permitido.'], 405);
        }

        try {
            $migrator = new Migrator();
            $log = $migrator->ejecutarPendientes();
        } catch (Throwable $e) {
            return $this->jsonResponse([
                'ok' => false, 
                'message' => 'No se pudo instalar: ' . $e->getMessage()
            ], 500);
        }

        $errCount = count(array_filter($log, fn($l) => !$l['ok']));
        if ($errCount > 0) {
            return $this->jsonResponse([
                'ok' => false,
                'message' => "Hubo {$errCount} error(es) al crear las tablas.",
                'log' => $log
            ], 500);
        }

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

        $emp = $_SESSION['_setup_empresa'] ?? null;
        if (!$emp) {
            return $this->jsonResponse(['ok' => false, 'message' => 'Primero guarda los datos de la empresa.'], 400);
        }

        $usr = [
            'cedula'   => strtoupper(trim($input['cedula'] ?? '')),
            'nombre'   => strtoupper(trim($input['nombre'] ?? '')),
            'apellido' => strtoupper(trim($input['apellido'] ?? '')),
            'email'    => trim($input['email'] ?? ''),
            'telefono' => trim($input['telefono'] ?? ''),
            'username' => strtoupper(trim($input['username'] ?? '')),
            'password' => $input['password'] ?? '',
            'password2'=> $input['password2'] ?? '',
        ];

        $errores = [];
        if ($usr['cedula'] === '') $errores[] = 'Cédula obligatoria.';
        if ($usr['nombre'] === '') $errores[] = 'Nombre obligatorio.';
        if ($usr['apellido'] === '') $errores[] = 'Apellido obligatorio.';
        if ($usr['username'] === '') $errores[] = 'Usuario obligatorio.';
        if (strlen($usr['password']) < 8) $errores[] = 'Contraseña mínimo 8 caracteres.';
        if ($usr['password'] !== $usr['password2']) $errores[] = 'Las contraseñas no coinciden.';

        if ($errores) {
            return $this->jsonResponse(['ok' => false, 'message' => implode(' ', $errores)], 422);
        }

        try {
            $db = Database::getInstance();
            $db->beginTransaction();

            // 1. Empresa (columnas reales del schema)
            $db->query("INSERT INTO table_company_settings 
                        (id, name, nit, iva, direccion, telefono, dias_garantia_devolucion, dias_garantia_servicio) 
                        VALUES (1, :name, :nit, 19.00, :dir, :tel, 5, 15)");
            $db->bind(':name', $emp['nombre']);
            $db->bind(':nit',  $emp['rif']);
            $db->bind(':dir',  $emp['direccion']);
            $db->bind(':tel',  $emp['telefono']);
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

            $db->commit();

            SetupHelper::crearLock();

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
            if (isset($db)) @$db->rollBack();
            return $this->jsonResponse(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    private function verificarRequisitos(): array {
        return [
            ['nombre' => 'PHP 7.4+', 'ok' => version_compare(PHP_VERSION, '7.4.0', '>='), 'detalle' => 'Versión: ' . PHP_VERSION],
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