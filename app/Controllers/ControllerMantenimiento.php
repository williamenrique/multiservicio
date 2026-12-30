<?php
/**
 * Controlador de Mantenimiento / Suspendido
 * Panel administrativo independiente para controlar disponibilidad, monitoreo,
 * mantenimiento de BD/archivos/logs, backups/restauración SQL, limpieza y edición.
 */
class ControllerMantenimiento extends Controller {
    private $db;
    private $isAdmin = false;

    // Directorios y elementos protegidos (no se pueden borrar/renombrar/editar)
    private const PROTECTED_DIRS = ['app', 'vendor', 'sql'];
    // Elementos sueltos protegidos: solo se protege el elemento exacto.
    private const PROTECTED_ITEMS = [
        'accion.php',
        'composer.json',
        'composer.lock',
        '.env',
        '.htaccess',
    ];
    // Extensiones editables en archivos NO protegidos
    private const EDITABLE_EXTENSIONS = [
        'txt', 'md', 'json', 'log', 'sql', 'csv', 'xml', 'yml', 'yaml', 'ini', 'conf', 'js', 'css'
    ];
    // Tablas que NUNCA se pueden eliminar desde el panel.
    private const PROTECTED_TABLES = [
        'table_roles',
        'table_staff',
        'table_usuarios',
        'table_config_sistema',
        'table_config_email',
    ];

    public function __construct() {
        $this->db = Database::getInstance();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->isAdmin = isset($_SESSION['user_id']) && isset($_SESSION['user_role_id']) && (int)$_SESSION['user_role_id'] === 1;
    }

    public function index() {
        $config = $this->obtenerConfig();
        $emailConfig = $this->isAdmin ? $this->getEmailConfigForForm() : [];

        $data = [
            'titulo' => 'Panel de Mantenimiento / Suspendido',
            'config' => $config,
            'email_config' => $emailConfig,
            'csrf_token' => $_SESSION['csrf_token'] ?? csrf_token(),
            'is_admin' => $this->isAdmin,
            'user_logged' => isset($_SESSION['user_id']),
            'user_name' => $_SESSION['user_nick'] ?? ($_SESSION['user_nombre'] ?? 'Administrador'),
        ];

        $this->view('mantenimiento/index', $data);
    }

    public function estado() {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        $config = $this->obtenerConfig();
        return $this->jsonResponse([
            'success' => true,
            'data' => $config,
            'estado_publico' => MaintenanceGuard::resolveStatus($config),
        ]);
    }

    public function estadoPublico() {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        $config = $this->obtenerConfig();
        return $this->jsonResponse([
            'success' => true,
            'estado_publico' => MaintenanceGuard::resolveStatus($config),
        ]);
    }

    private function getRequestInput(): array {
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        return is_array($_POST) ? $_POST : [];
    }

    private function verifyCsrfToken(array $input = []): bool {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $bodyToken = $input['csrf_token'] ?? ($_POST['csrf_token'] ?? '');
        $provided = is_string($headerToken) && $headerToken !== '' ? $headerToken : (is_string($bodyToken) ? $bodyToken : '');
        return $provided !== '' && hash_equals($sessionToken, $provided);
    }

    private function requireAdminPost(array $input = []): ?array {
        $authError = $this->requireAdmin();
        if ($authError) return $authError;

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return ['success' => false, 'message' => 'Método no permitido', 'error' => 'Método no permitido', 'code' => 405];
        }

        if (!$this->verifyCsrfToken($input)) {
            return ['success' => false, 'message' => 'Token CSRF inválido o expirado.', 'error' => 'Token CSRF inválido o expirado.', 'code' => 419];
        }

        return null;
    }

    private function parseScheduleInput(array $input): array {
        $startInput = trim((string)($input['programado_desde'] ?? ''));
        $endInput = trim((string)($input['programado_hasta'] ?? ''));

        if ($startInput === '' && $endInput === '') {
            return ['desde' => null, 'hasta' => null];
        }
        if ($startInput !== '' && $endInput === '') {
            return ['error' => 'Si defines una fecha de inicio, también debes definir la fecha de fin. Para iniciar de inmediato, deja el inicio vacío y define solo el fin.'];
        }
        if (
            ($startInput !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $startInput))
            || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $endInput)
        ) {
            return ['error' => 'La fecha u hora programada no es válida.'];
        }

        $timezone = new DateTimeZone(date_default_timezone_get());
        $start = $startInput !== ''
            ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $startInput, $timezone)
            : null;
        $startErrors = $startInput !== '' ? DateTimeImmutable::getLastErrors() : false;
        $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $endInput, $timezone);
        $endErrors = DateTimeImmutable::getLastErrors();

        if (
            ($startInput !== '' && (
                !$start
                || ($startErrors !== false && ($startErrors['warning_count'] > 0 || $startErrors['error_count'] > 0))
                || $start->format('Y-m-d\TH:i') !== $startInput
            ))
            || !$end
            || ($endErrors !== false && ($endErrors['warning_count'] > 0 || $endErrors['error_count'] > 0))
            || $end->format('Y-m-d\TH:i') !== $endInput
        ) {
            return ['error' => 'La fecha u hora programada no es válida.'];
        }
        if ($start !== null && $start >= $end) {
            return ['error' => 'La fecha de fin debe ser posterior a la fecha de inicio.'];
        }
        if ($end <= new DateTimeImmutable('now', $timezone)) {
            return ['error' => 'La fecha de fin debe estar en el futuro.'];
        }

        return [
            'desde' => $start ? $start->format('Y-m-d H:i:s') : null,
            'hasta' => $end->format('Y-m-d H:i:s'),
        ];
    }

    private function hasMaintenanceScheduleColumns(PDO $pdo): bool {
        $stmt = $pdo->query('SHOW COLUMNS FROM table_config_sistema');
        $columns = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        return count(array_intersect([
            'inicio_mantenimiento',
            'fin_mantenimiento',
            'inicio_suspendido_pago',
            'fin_suspendido_pago',
        ], $columns)) === 4;
    }

    private function hasMaintenanceSessionHashColumn(PDO $pdo): bool {
        $stmt = $pdo->query('SHOW COLUMNS FROM table_config_sistema');
        $columns = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        return in_array('hash_sesion_excluida_mantenimiento', $columns, true);
    }

    private function scheduleDateIso($value): ?string {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            trim($value),
            new DateTimeZone(date_default_timezone_get())
        );
        return $date ? $date->format(DateTimeInterface::ATOM) : null;
    }

    private function pdo(): PDO {
        if ($this->db instanceof PDO) {
            return $this->db;
        }
        if (is_object($this->db) && method_exists($this->db, 'getConnection')) {
            $conn = $this->db->getConnection();
            if ($conn instanceof PDO) {
                return $conn;
            }
        }
        if (is_object($this->db) && isset($this->db->dbh) && $this->db->dbh instanceof PDO) {
            return $this->db->dbh;
        }
        throw new RuntimeException('No se pudo obtener la conexión PDO.');
    }

    private function getEmailConfigFromEnv(): array {
        return [
            'smtp_host' => MAIL_HOST,
            'smtp_port' => MAIL_PORT,
            'smtp_username' => MAIL_USERNAME,
            'smtp_password' => MAIL_PASSWORD,
            'smtp_encryption' => MAIL_ENCRYPTION,
            'from_address' => MAIL_FROM_ADDRESS,
            'from_name' => MAIL_FROM_NAME,
            'admin_email' => MAIL_ADMIN,
        ];
    }

    private function getEmailPasswordFromDatabase(): string {
        try {
            $statement = $this->pdo()->query('SELECT `smtp_password` FROM `table_config_email` WHERE `id` = 1 LIMIT 1');
            if ($statement === false) {
                throw new RuntimeException('No se pudo consultar la contraseña de correo guardada.');
            }
            $password = $statement->fetchColumn();
            return is_string($password) ? $password : '';
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                return '';
            }
            throw $e;
        }
    }

    private function getEmailConfigForForm(): array {
        $config = $this->getEmailConfigFromEnv();
        $passwordSet = $config['smtp_password'] !== '' || $this->getEmailPasswordFromDatabase() !== '';
        unset($config['smtp_password']);
        $config['password_set'] = $passwordSet;
        return $config;
    }

    private function validateEmailConfigInput(array $input, array $stored): array {
        $readText = static function(string $key, int $maxLength, string $default = '') use ($input): string {
            $value = $input[$key] ?? $default;
            if (!is_string($value) && !is_numeric($value)) {
                throw new InvalidArgumentException("El campo {$key} no es válido.");
            }
            $value = (string)$value;
            if (strlen($value) > $maxLength || preg_match('/[\r\n\x00]/', $value)) {
                throw new InvalidArgumentException("El campo {$key} excede el formato permitido.");
            }
            return $value;
        };

        $host = trim($readText('smtp_host', 255));
        $username = trim($readText('smtp_username', 255));
        $passwordInput = $readText('smtp_password', 4096);
        $password = $passwordInput !== '' ? $passwordInput : (string)($stored['smtp_password'] ?? '');
        $encryption = strtolower(trim($readText('smtp_encryption', 10, 'tls')));
        $fromAddress = trim($readText('from_address', 255));
        $fromName = trim($readText('from_name', 255));
        $adminEmail = trim($readText('admin_email', 255));
        $portText = trim($readText('smtp_port', 5, '587'));
        $port = filter_var($portText, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);

        if ($host === '' || $port === false) {
            throw new InvalidArgumentException('Indica un servidor SMTP y un puerto entre 1 y 65535.');
        }
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            throw new InvalidArgumentException('El cifrado debe ser TLS, SSL o ninguno.');
        }
        if (!Validator::isValidEmail($fromAddress)) {
            throw new InvalidArgumentException('El correo remitente no es válido.');
        }
        if ($adminEmail !== '' && !Validator::isValidEmail($adminEmail)) {
            throw new InvalidArgumentException('El correo administrador no es válido.');
        }

        return [
            'smtp_host' => $host,
            'smtp_port' => (int)$port,
            'smtp_username' => $username,
            'smtp_password' => $password,
            'smtp_encryption' => $encryption,
            'from_address' => $fromAddress,
            'from_name' => $fromName !== '' ? $fromName : SITENAME,
            'admin_email' => $adminEmail,
        ];
    }

    private function createConfiguredMailer(array $config): \PHPMailer\PHPMailer\PHPMailer {
        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $config['smtp_host'];
        $mailer->Port = (int)$config['smtp_port'];
        $mailer->SMTPAuth = $config['smtp_username'] !== '';
        $mailer->Username = $config['smtp_username'];
        $mailer->Password = $config['smtp_password'];
        $mailer->SMTPSecure = $config['smtp_encryption'] === 'none' ? '' : $config['smtp_encryption'];
        $mailer->CharSet = 'UTF-8';
        $mailer->Timeout = 10;
        $mailer->SMTPDebug = 0;
        $mailer->setFrom($config['from_address'], $config['from_name']);
        // $mailer->SMTPOptions = [
        //     'ssl' => [
        //         'verify_peer' => false,
        //         'verify_peer_name' => false,
        //         'allow_self_signed' => true,
        //     ],
        // ];
        return $mailer;
    }

    private function logEmailMaintenanceResult(string $action, bool $success, string $details): void {
        $details = preg_replace('/[\r\n\x00]+/', ' ', $details) ?? '';
        $details = mb_substr($details, 0, 1000, 'UTF-8');
        $result = $success ? 'correcta' : 'fallida';
        logAction('MANTENIMIENTO', $action, "Prueba de correo {$result}: {$details}");
    }

    private function captureSmtpErrorReplies(\PHPMailer\PHPMailer\PHPMailer $mailer, array &$replies): void {
        $mailer->SMTPDebug = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
        $mailer->Debugoutput = static function(string $message, int $level) use (&$replies): void {
            if ($level !== \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER) {
                return;
            }

            foreach (preg_split('/\r\n|\r|\n/', $message) as $line) {
                if (preg_match('/(?:SERVER -> CLIENT:\s*)?([45]\d{2}[- ][^\r\n]+)/', $line, $matches)) {
                    $replies[] = trim($matches[1]);
                    if (count($replies) > 5) {
                        array_shift($replies);
                    }
                }
            }
        };
    }

    private function smtpFailureMessage(Throwable $error, array $replies): string {
        $message = $error->getMessage();
        if ($replies) {
            $reply = preg_replace('/[\r\n\x00]+/', ' ', implode(' | ', $replies)) ?? '';
            $message .= ' Respuesta SMTP: ' . mb_substr($reply, 0, 500, 'UTF-8');
        }
        return $message;
    }

    private function updateEmailEnvFile(array $config): void {
        $envPath = dirname(APPROOT) . DIRECTORY_SEPARATOR . '.env';
        $original = @file_get_contents($envPath);
        if (!is_string($original)) {
            throw new RuntimeException('No se pudo leer el archivo .env.');
        }

        $envValues = [
            'MAIL_HOST' => $config['smtp_host'],
            'MAIL_PORT' => (string)$config['smtp_port'],
            'MAIL_USERNAME' => $config['smtp_username'],
            'MAIL_PASSWORD' => $config['smtp_password'],
            'MAIL_ENCRYPTION' => $config['smtp_encryption'],
            'MAIL_FROM_ADDRESS' => $config['from_address'],
            'MAIL_FROM_NAME' => $config['from_name'],
            'MAIL_ADMIN' => $config['admin_email'],
        ];
        $lines = preg_split('/\r\n|\n|\r/', $original);
        $updated = [];
        $writtenKeys = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*(MAIL_HOST|MAIL_PORT|MAIL_USERNAME|MAIL_PASSWORD|MAIL_ENCRYPTION|MAIL_FROM_ADDRESS|MAIL_FROM_NAME|MAIL_ADMIN)\s*=/', $line, $matches)) {
                $key = $matches[1];
                $updated[] = $key . '=' . EnvFile::quote($envValues[$key]);
                $writtenKeys[$key] = true;
            } else {
                $updated[] = $line;
            }
        }
        foreach ($envValues as $key => $value) {
            if (!isset($writtenKeys[$key])) {
                $updated[] = $key . '=' . EnvFile::quote($value);
            }
        }
        $contents = rtrim(implode(PHP_EOL, $updated), "\r\n") . PHP_EOL;
        $bytes = @file_put_contents($envPath, $contents, LOCK_EX);
        if ($bytes !== strlen($contents)) {
            $restoredBytes = @file_put_contents($envPath, $original, LOCK_EX);
            if ($restoredBytes !== strlen($original)) {
                throw new RuntimeException('Falló la escritura de .env y no se pudo restaurar su contenido anterior.');
            }
            throw new RuntimeException('No se pudo actualizar el archivo .env; verifica los permisos de escritura.');
        }

    }

    private function saveEmailConfigToDatabase(array $config): void {
        $pdo = $this->pdo();
        $statement = $pdo->prepare(
            'INSERT INTO `table_config_email`
                (`id`, `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password`, `smtp_encryption`, `from_address`, `from_name`, `admin_email`, `updated_by`)
             VALUES
                (1, :smtp_host, :smtp_port, :smtp_username, :smtp_password, :smtp_encryption, :from_address, :from_name, :admin_email, :updated_by)
             ON DUPLICATE KEY UPDATE
                `smtp_host` = VALUES(`smtp_host`),
                `smtp_port` = VALUES(`smtp_port`),
                `smtp_username` = VALUES(`smtp_username`),
                `smtp_password` = VALUES(`smtp_password`),
                `smtp_encryption` = VALUES(`smtp_encryption`),
                `from_address` = VALUES(`from_address`),
                `from_name` = VALUES(`from_name`),
                `admin_email` = VALUES(`admin_email`),
                `updated_by` = VALUES(`updated_by`)'
        );
        $statement->execute([
            ':smtp_host' => $config['smtp_host'],
            ':smtp_port' => $config['smtp_port'],
            ':smtp_username' => $config['smtp_username'],
            ':smtp_password' => $config['smtp_password'],
            ':smtp_encryption' => $config['smtp_encryption'],
            ':from_address' => $config['from_address'],
            ':from_name' => $config['from_name'],
            ':admin_email' => $config['admin_email'],
            ':updated_by' => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        ]);
    }

    private function persistEmailConfig(array $config): void {
        $envPath = dirname(APPROOT) . DIRECTORY_SEPARATOR . '.env';
        $originalEnv = @file_get_contents($envPath);
        if (!is_string($originalEnv)) {
            throw new RuntimeException('No se pudo leer el archivo .env.');
        }

        $pdo = $this->pdo();
        $transactionStarted = false;
        try {
            if (!$pdo->beginTransaction()) {
                throw new RuntimeException('No se pudo iniciar la transacción para guardar el correo.');
            }
            $transactionStarted = true;
            $this->saveEmailConfigToDatabase($config);
            $this->updateEmailEnvFile($config);
            if (!$pdo->commit()) {
                throw new RuntimeException('No se pudo confirmar la configuración de correo en la base de datos.');
            }
            $transactionStarted = false;
        } catch (Throwable $e) {
            $rollbackError = null;
            if ($transactionStarted && $pdo->inTransaction()) {
                try {
                    if (!$pdo->rollBack()) {
                        $rollbackError = new RuntimeException('No se pudo revertir la transacción de correo.');
                    }
                } catch (Throwable $error) {
                    $rollbackError = $error;
                }
            }

            $currentEnv = @file_get_contents($envPath);
            if (!is_string($currentEnv) || $currentEnv !== $originalEnv) {
                $restoredBytes = @file_put_contents($envPath, $originalEnv, LOCK_EX);
                if ($restoredBytes !== strlen($originalEnv)) {
                    throw new RuntimeException('Falló el guardado y no se pudo restaurar el archivo .env anterior.', 0, $e);
                }
            }
            if ($rollbackError !== null) {
                throw new RuntimeException('No se pudo completar o revertir el guardado de correo en la base de datos: ' . $rollbackError->getMessage(), 0, $e);
            }
            throw $e;
        }
    }

    public function actionSaveEmailConfig() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $stored = $this->getEmailConfigFromEnv();
            $passwordInput = $input['smtp_password'] ?? '';
            if ($passwordInput === '' && $stored['smtp_password'] === '') {
                $stored['smtp_password'] = $this->getEmailPasswordFromDatabase();
            }
            $config = $this->validateEmailConfigInput($input, $stored);
            $this->persistEmailConfig($config);
            logAction('MANTENIMIENTO', 'CONFIG_EMAIL', 'Configuración SMTP actualizada.');

            $config['password_set'] = $config['smtp_password'] !== '';
            unset($config['smtp_password']);
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Configuración de correo guardada en .env y en la base de datos.',
                'data' => $config,
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Falta la tabla table_config_email. Ejecuta sql/migration_email_config.sql y vuelve a guardar.',
                ], 500);
            }
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se pudo guardar la configuración en la base de datos: ' . $e->getMessage(),
            ], 500);
        } catch (Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se pudo guardar la configuración de correo: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function actionTestEmailConnection() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $smtpReplies = [];
        try {
            $stored = $this->getEmailConfigFromEnv();
            $config = $this->validateEmailConfigInput($stored, $stored);
            $mailer = $this->createConfiguredMailer($config);
            $this->captureSmtpErrorReplies($mailer, $smtpReplies);
            try {
                if (!$mailer->smtpConnect()) {
                    throw new RuntimeException('El servidor SMTP rechazó la conexión.');
                }
            } finally {
                $mailer->smtpClose();
            }
            $this->logEmailMaintenanceResult('PRUEBA_CONEXION_SMTP', true, 'Conexión SMTP establecida correctamente.');
            return $this->jsonResponse(['success' => true, 'message' => 'Conexión SMTP establecida correctamente.']);
        } catch (InvalidArgumentException $e) {
            $this->logEmailMaintenanceResult('PRUEBA_CONEXION_SMTP', false, $e->getMessage());
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            $message = $this->smtpFailureMessage($e, $smtpReplies);
            $this->logEmailMaintenanceResult('PRUEBA_CONEXION_SMTP', false, $message);
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se pudo conectar al servidor SMTP: ' . $message,
            ], 502);
        }
    }

    public function actionSendTestEmail() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $smtpReplies = [];
        try {
            $stored = $this->getEmailConfigFromEnv();
            $config = $this->validateEmailConfigInput($stored, $stored);
            $recipientValue = $input['test_recipient'] ?? '';
            if (!is_string($recipientValue)) {
                throw new InvalidArgumentException('Indica un correo válido para recibir la prueba.');
            }
            $recipient = trim($recipientValue);
            if (!Validator::isValidEmail($recipient)) {
                throw new InvalidArgumentException('Indica un correo válido para recibir la prueba.');
            }

            $mailer = $this->createConfiguredMailer($config);
            $this->captureSmtpErrorReplies($mailer, $smtpReplies);
            $mailer->addAddress($recipient);
            $mailer->isHTML(true);
            $mailer->Subject = 'Prueba de configuración de correo - ' . SITENAME;
            $mailer->Body = '<p>La configuración SMTP de <strong>' . htmlspecialchars(SITENAME, ENT_QUOTES, 'UTF-8') . '</strong> funciona correctamente.</p>';
            $mailer->AltBody = 'La configuración SMTP de ' . SITENAME . ' funciona correctamente.';
            $mailer->send();

            $this->logEmailMaintenanceResult('ENVIO_PRUEBA_EMAIL', true, 'Correo de prueba enviado a ' . $recipient . '.');
            return $this->jsonResponse(['success' => true, 'message' => 'Correo de prueba enviado a ' . $recipient . '.']);
        } catch (InvalidArgumentException $e) {
            $this->logEmailMaintenanceResult('ENVIO_PRUEBA_EMAIL', false, $e->getMessage());
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            $message = $this->smtpFailureMessage($e, $smtpReplies);
            $this->logEmailMaintenanceResult('ENVIO_PRUEBA_EMAIL', false, $message);
            return $this->jsonResponse([
                'success' => false,
                'message' => 'No se pudo enviar el correo de prueba: ' . $message,
            ], 502);
        }
    }

    private function getBackupsDir(): string {
        $dir = dirname(APPROOT) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function safeBackupFilePath(string $fileName): string {
        $clean = basename(str_replace('\\', '/', trim($fileName)));
        if ($clean === '' || !preg_match('/^[a-zA-Z0-9._-]+\.sql$/i', $clean)) {
            throw new RuntimeException('Nombre de archivo de respaldo inválido.');
        }
        $backupsDir = realpath($this->getBackupsDir()) ?: $this->getBackupsDir();
        $full = $backupsDir . DIRECTORY_SEPARATOR . $clean;
        $normFull = str_replace('\\', '/', $full);
        $normDir = rtrim(str_replace('\\', '/', $backupsDir), '/') . '/';
        if (strpos($normFull, $normDir) !== 0) {
            throw new RuntimeException('Ruta de respaldo fuera del directorio permitido.');
        }
        return $full;
    }

    // =====================================================================
    // INFORMACIÓN DE BASE DE DATOS
    // =====================================================================

    public function actionGetDatabaseInfo() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $pdo = $this->pdo();
            
            // Obtener información de la conexión actual
            $dbHost = defined('DB_HOST') ? DB_HOST : 'No configurado';
            $dbPort = defined('DB_PORT') ? DB_PORT : 'No configurado';
            $dbName = defined('DB_NAME') ? DB_NAME : 'No configurado';
            $dbUser = defined('DB_USER') ? DB_USER : 'No configurado';
            
            // Obtener versión de MySQL
            $stmt = $pdo->query("SELECT VERSION() as version");
            $version = $stmt ? $stmt->fetchColumn() : 'Desconocida';
            
            // Obtener charset y collation
            $stmt = $pdo->query("SELECT @@character_set_database as charset, @@collation_database as collation");
            $charsetInfo = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : ['charset' => 'N/A', 'collation' => 'N/A'];
            
            // Obtener zona horaria
            $stmt = $pdo->query("SELECT @@time_zone as timezone");
            $timezone = $stmt ? $stmt->fetchColumn() : 'SYSTEM';
            
            // Obtener tamaño de la base de datos
            $sizeBytes = 0;
            $tablesCount = 0;
            if ($dbName !== 'No configurado' && $dbName !== '') {
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) AS tbl_count, COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS total_bytes
                     FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema"
                );
                $stmt->execute([':schema' => $dbName]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $tablesCount = (int)($row['tbl_count'] ?? 0);
                    $sizeBytes = (int)($row['total_bytes'] ?? 0);
                }
            }

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'host' => $dbHost,
                    'port' => $dbPort,
                    'name' => $dbName,
                    'user' => $dbUser,
                    'version' => $version,
                    'charset' => $charsetInfo['charset'] ?? 'N/A',
                    'collation' => $charsetInfo['collation'] ?? 'N/A',
                    'timezone' => $timezone,
                    'size_bytes' => $sizeBytes,
                    'size_human' => $this->formatBytes((float)$sizeBytes),
                    'tables_count' => $tablesCount,
                    'driver' => 'PDO MySQL',
                    'php_version' => PHP_VERSION,
                ]
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al obtener información de la base de datos: ' . $e->getMessage()], 500);
        }
    }

    // =====================================================================
    // MONITOREO, DIAGNÓSTICO Y LIMPIEZA
    // =====================================================================

    public function actionDiagnostics() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $root = dirname(APPROOT);
        $freeBytes = @disk_free_space($root);
        $dbStats = $this->getDatabaseSummary();

        return $this->jsonResponse([
            'success' => true,
            'data' => [
                'php_version' => PHP_VERSION,
                'memory_usage' => $this->formatBytes(memory_get_usage(true)),
                'memory_limit' => (string)ini_get('memory_limit'),
                'disk_free' => is_numeric($freeBytes) ? $this->formatBytes((float)$freeBytes) : 'N/A',
                'client_ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'db_latency_ms' => $dbStats['latency_ms'],
                'db_status' => $dbStats['status'],
                'db_detail' => $dbStats['detail'],
                'db_size_human' => $dbStats['size_human'],
                'db_tables_count' => $dbStats['tables_count'],
            ]
        ]);
    }

    public function actionMonitor() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $root = dirname(APPROOT);
            $memUsage = memory_get_usage(true);
            $memLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
            $memPercent = $memLimit > 0 ? min(round(($memUsage / $memLimit) * 100, 1), 100) : 0;

            $totalBytes = @disk_total_space($root) ?: 0;
            $freeBytes = @disk_free_space($root) ?: 0;
            $usedBytes = max(0, $totalBytes - $freeBytes);
            $diskUsedPercent = $totalBytes > 0 ? round(($usedBytes / $totalBytes) * 100, 1) : 0;
            $system = $this->getSystemOverview();

            $dbStats = $this->getDatabaseSummary();
            $uploadsSummary = $this->getUploadsSummary($root);
            $history = $this->recordAndGetMetricHistory($memPercent, $diskUsedPercent);
            $uploadsPath = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads';
            $backupsPath = $uploadsPath . DIRECTORY_SEPARATOR . 'backups';
            $serverName = trim((string)($_SERVER['SERVER_SOFTWARE'] ?? 'Servidor web'));
            $workerStatus = $dbStats['status'] === 'ok'
                ? \App\Services\WorkerHeartbeat::getStatus()
                : [
                    'status' => 'error',
                    'detail' => 'MySQL no disponible; no se puede consultar la tarea programada.',
                    'last_run' => null,
                ];

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'php_version' => PHP_VERSION,
                    'memory_usage' => $this->formatBytes($memUsage),
                    'memory_limit' => (string)ini_get('memory_limit'),
                    'memory_percent' => $memPercent,
                    'disk_free' => $this->formatBytes($freeBytes),
                    'disk_used_percent' => $diskUsedPercent,
                    'disk_total' => $this->formatBytes($totalBytes),
                    'load_avg' => $system['load_average'][0] ?? 'N/D',
                    'cpu_percent' => $system['cpu_percent'],
                    'uptime_human' => $system['uptime'],
                    'system' => $system,
                    'client_ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                    'db_latency_ms' => $dbStats['latency_ms'],
                    'db_name' => $dbStats['name'],
                    'db_status' => $dbStats['status'],
                    'db_detail' => $dbStats['detail'],
                    'db_size_human' => $dbStats['size_human'],
                    'db_tables_count' => $dbStats['tables_count'],
                    'uploads_folders' => $uploadsSummary['folders'],
                    'uploads_total_human' => $uploadsSummary['total_human'],
                    'services' => [
                        [
                            'name' => 'PHP / Web',
                            'status' => 'ok',
                            'detail' => PHP_VERSION . ' · ' . PHP_SAPI . ($serverName !== '' ? ' · ' . $serverName : ''),
                        ],
                        [
                            'name' => 'MySQL',
                            'status' => $dbStats['status'],
                            'detail' => $dbStats['status'] === 'ok'
                                ? 'Conectado · ' . $dbStats['latency_ms'] . ' ms'
                                : $dbStats['detail'],
                        ],
                        [
                            'name' => 'Almacenamiento de uploads',
                            'status' => is_dir($uploadsPath) && is_writable($uploadsPath) ? 'ok' : 'error',
                            'detail' => is_dir($uploadsPath) && is_writable($uploadsPath)
                                ? 'Directorio disponible y escribible'
                                : 'Directorio no disponible o sin permiso de escritura',
                        ],
                        [
                            'name' => 'Almacenamiento de respaldos',
                            'status' => !is_dir($backupsPath)
                                ? 'warning'
                                : (is_writable($backupsPath) ? 'ok' : 'error'),
                            'detail' => !is_dir($backupsPath)
                                ? 'Aún no se ha creado el directorio'
                                : (is_writable($backupsPath)
                                    ? 'Directorio disponible y escribible'
                                    : 'Sin permiso de escritura'),
                        ],
                        [
                            'name' => 'Notificación diaria a proveedores',
                            'status' => $workerStatus['status'],
                            'detail' => $workerStatus['detail'],
                        ],
                    ],
                    'history' => $history,
                ]
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function getSystemOverview(): array {
        $overview = [
            'os_name' => PHP_OS_FAMILY,
            'hostname' => function_exists('gethostname') ? (gethostname() ?: 'N/D') : 'N/D',
            'cpu_cores' => null,
            'cpu_percent' => null,
            'ram_total_human' => null,
            'ram_used_human' => null,
            'ram_percent' => null,
            'load_average' => null,
            'uptime' => 'N/D',
        ];

            if (PHP_OS_FAMILY === 'Linux') {
                // Leer CPU desde /proc/cpuinfo
                if (is_readable('/proc/cpuinfo')) {
                    $cpuInfo = @file_get_contents('/proc/cpuinfo');
                    if (is_string($cpuInfo) && preg_match_all('/^processor\s*:/m', $cpuInfo, $matches)) {
                        $overview['cpu_cores'] = count($matches[0]);
                    }
            }

                // Leer RAM desde /proc/meminfo
                if (is_readable('/proc/meminfo')) {
                    $memInfo = @file_get_contents('/proc/meminfo');
                    if (is_string($memInfo)
                        && preg_match('/^MemTotal:\s+(\d+)\s+kB$/m', $memInfo, $totalMatch)
                        && preg_match('/^MemAvailable:\s+(\d+)\s+kB$/m', $memInfo, $availableMatch)) {
                        $totalBytes = (int)$totalMatch[1] * 1024;
                        $availableBytes = (int)$availableMatch[1] * 1024;
                        $usedBytes = max(0, $totalBytes - $availableBytes);
                        $overview['ram_total_human'] = $this->formatBytes((float)$totalBytes);
                        $overview['ram_used_human'] = $this->formatBytes((float)$usedBytes);
                        $overview['ram_percent'] = $totalBytes > 0
                            ? round(($usedBytes / $totalBytes) * 100, 1)
                            : null;
                    }
            }

                if (function_exists('sys_getloadavg')) {
                    $load = @sys_getloadavg();
                    if (is_array($load)) {
                        $overview['load_average'] = array_map(
                            static fn($value) => number_format((float)$value, 2),
                            array_slice($load, 0, 3)
                        );
                    }
            }

                if (is_readable('/proc/uptime')) {
                    $uptimeContent = @file_get_contents('/proc/uptime');
                    if (is_string($uptimeContent) && preg_match('/^(\d+(?:\.\d+)?)/', $uptimeContent, $match)) {
                        $upSecs = (int)$match[1];
                        $days = intdiv($upSecs, 86400);
                        $hours = intdiv($upSecs % 86400, 3600);
                        $minutes = intdiv($upSecs % 3600, 60);
                        $overview['uptime'] = ($days > 0 ? "{$days}d " : '') . "{$hours}h {$minutes}m";
                    }
            }

                if (is_readable('/proc/stat')) {
                    $statContent = @file_get_contents('/proc/stat');
                    if (is_string($statContent) && preg_match('/^cpu\s+(.+)$/m', $statContent, $match)) {
                        $times = array_map('intval', preg_split('/\s+/', trim($match[1])));
                        if (count($times) >= 4) {
                            $total = array_sum($times);
                            $idle = $times[3] + ($times[4] ?? 0);
                            $previous = $_SESSION['_maintenance_cpu_times'] ?? null;
                            $_SESSION['_maintenance_cpu_times'] = ['total' => $total, 'idle' => $idle];
                            if (is_array($previous)) {
                                $totalDelta = $total - (int)($previous['total'] ?? $total);
                                $idleDelta = $idle - (int)($previous['idle'] ?? $idle);
                                if ($totalDelta > 0 && $idleDelta >= 0) {
                                    $overview['cpu_percent'] = max(
                                        0,
                                        min(100, round((($totalDelta - $idleDelta) / $totalDelta) * 100, 1))
                                    );
                                }
                        }
                    }
                }
            }
            } elseif (PHP_OS_FAMILY === 'Windows') {
                // Windows: leer CPU desde PowerShell
                $cpu = shell_exec('powershell -Command "(Get-CimInstance Win32_Processor).Name"');
                if ($cpu) {
                    $overview['cpu_cores'] = 'No disponible';
                    $overview['cpu_percent'] = trim((string) $cpu);
                }

                // Leer RAM desde PowerShell
                $ramBytes = shell_exec('powershell -Command "(Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory"');
                if ($ramBytes) {
                    $overview['ram_total_human'] = $this->formatBytes((float) trim($ramBytes));
                }

                // Discos en Windows (unidad C:)
                $overview['disk_total_gb'] = round(disk_total_space('C:') / (1024 ** 3), 2);
                $overview['disk_free_gb'] = round(disk_free_space('C:') / (1024 ** 3), 2);

                // Cargar promedio en Windows (no típicamente disponible sin WSL)
                $overview['load_average'] = ['0.00', '0.00', '0.00'];

                // Tiempo de actividad en Windows
                $uptime = shell_exec('powershell -Command "(Get-CimInstance Win32_OperatingSystem).LastBootUpTime"');
                if ($uptime) {
                    $bootTime = trim((string) $uptime);
                    if (preg_match('/(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/', $bootTime, $matches)) {
                        $bootTimestamp = mktime((int)$matches[4], (int)$matches[5], (int)$matches[6],
                            (int)$matches[2], (int)$matches[3], (int)$matches[1]);
                        $uptimeSeconds = time() - $bootTimestamp;
                        $days = intdiv($uptimeSeconds, 86400);
                        $hours = intdiv($uptimeSeconds % 86400, 3600);
                        $minutes = intdiv($uptimeSeconds % 3600, 60);
                        $overview['uptime'] = ($days > 0 ? "{$days}d " : '') . "{$hours}h {$minutes}m";
                    }
                }
        }

        return $overview;
    }

    private function getDatabaseSummary(): array {
        $start = microtime(true);
        $sizeBytes = 0;
        $tablesCount = 0;
        $status = 'ok';
        $detail = 'Conectado';
        try {
            $pdo = $this->pdo();
            $pdo->query('SELECT 1');
            $dbName = defined('DB_NAME') && DB_NAME !== '' ? DB_NAME : null;
            if ($dbName) {
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) AS tbl_count, COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS total_bytes
                     FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema"
                );
                $stmt->execute([':schema' => $dbName]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $tablesCount = (int)($row['tbl_count'] ?? 0);
                    $sizeBytes = (int)($row['total_bytes'] ?? 0);
                }
            } else {
                $detail = 'Conectado; nombre de BD no configurado';
            }
        } catch (Throwable $e) {
            $status = 'error';
            $detail = 'No se pudo consultar la base de datos: ' . $e->getMessage();
            error_log('Mantenimiento::getDatabaseSummary - ' . $e->getMessage());
        }
        $latencyMs = round((microtime(true) - $start) * 1000, 1);
        return [
            'latency_ms' => $latencyMs,
            'name' => defined('DB_NAME') ? DB_NAME : '',
            'size_human' => $this->formatBytes((float)$sizeBytes),
            'tables_count' => $tablesCount,
            'status' => $status,
            'detail' => $detail,
        ];
    }

    private function getUploadsSummary(string $projectRoot): array {
        $targetDirs = ['tmp_pdf', 'logs', 'backups', 'inventario', 'emails', 'emails_attachments', 'logo', 'perfiles'];
        $baseUploads = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads';
        $folders = [];
        $grandTotalBytes = 0;

        foreach ($targetDirs as $sub) {
            $dir = $baseUploads . DIRECTORY_SEPARATOR . $sub;
            $stats = ['files' => 0, 'bytes' => 0];
            if (is_dir($dir)) {
                $stats = $this->measureDirectory($dir);
            }
            $grandTotalBytes += $stats['bytes'];
            $folders[] = [
                'name' => $sub,
                'path' => 'assets/uploads/' . $sub,
                'files' => $stats['files'],
                'size_human' => $this->formatBytes((float)$stats['bytes']),
            ];
        }

        return [
            'folders' => $folders,
            'total_human' => $this->formatBytes((float)$grandTotalBytes),
        ];
    }

    private function measureDirectory(string $dir): array {
        $files = 0;
        $bytes = 0;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($it as $info) {
            if ($info->isFile()) {
                $files++;
                $bytes += (int)@$info->getSize();
            }
        }
        return ['files' => $files, 'bytes' => $bytes];
    }

    private function recordAndGetMetricHistory(float $memPercent, float $diskPercent): array {
        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $histFile = $logDir . 'monitor_history.json';
        $entries = [];
        if (is_file($histFile)) {
            $decoded = json_decode((string)@file_get_contents($histFile), true);
            if (is_array($decoded)) {
                $entries = $decoded;
            }
        }

        $nowTs = time();
        $lastTs = !empty($entries) ? (int)($entries[count($entries) - 1]['ts'] ?? 0) : 0;
        if ($nowTs - $lastTs >= 25) {
            $entries[] = [
                'ts' => $nowTs,
                'time' => date('H:i:s', $nowTs),
                'ram' => $memPercent,
                'disk' => $diskPercent,
            ];
            $entries = array_slice($entries, -60);
            @file_put_contents($histFile, json_encode($entries, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        return $entries;
    }

    public function actionCleanTemp() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $mode = (string)($input['mode'] ?? 'temp_files');
        $olderDays = max(1, min(365, (int)($input['older_days'] ?? 14)));
        $projectRoot = realpath(dirname(APPROOT)) ?: dirname(APPROOT);
        $normRoot = rtrim(str_replace('\\', '/', $projectRoot), '/') . '/';
        $removedCount = 0;
        $freedBytes = 0;

        if ($mode === 'tmp_pdf') {
            $tmpPdfDir = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tmp_pdf';
            if (is_dir($tmpPdfDir)) {
                $it = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($tmpPdfDir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($it as $info) {
                    if ($info->isFile()) {
                        $size = (int)@$info->getSize();
                        if (@unlink($info->getPathname())) {
                            $removedCount++;
                            $freedBytes += $size;
                        }
                    }
                }
            }
            $msg = "PDF temporales limpiados: $removedCount archivos (" . $this->formatBytes((float)$freedBytes) . " liberados).";
            logAction('MANTENIMIENTO', 'LIMPIAR_TMP_PDF', $msg);
            return $this->jsonResponse(['success' => true, 'message' => $msg]);
        }

        if ($mode === 'old_logs') {
            $logDir = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'logs';
            $cutoff = time() - ($olderDays * 86400);
            if (is_dir($logDir)) {
                foreach (scandir($logDir) as $item) {
                    if ($item === '.' || $item === '..' || $item === 'monitor_history.json') continue;
                    $full = $logDir . DIRECTORY_SEPARATOR . $item;
                    if (is_file($full) && (int)@filemtime($full) < $cutoff) {
                        $size = (int)@filesize($full);
                        if (@unlink($full)) {
                            $removedCount++;
                            $freedBytes += $size;
                        }
                    }
                }
            }
            $msg = "Logs con más de {$olderDays} días eliminados: $removedCount archivos (" . $this->formatBytes((float)$freedBytes) . " liberados).";
            logAction('MANTENIMIENTO', 'LIMPIAR_LOGS_ANTIGUOS', $msg);
            return $this->jsonResponse(['success' => true, 'message' => $msg]);
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($projectRoot, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) continue;
            $absNorm = str_replace('\\', '/', $fileInfo->getPathname());
            $relPath = ltrim(str_replace($normRoot, '', $absNorm), '/');

            if ($this->isProtected($relPath)) continue;

            $ext = strtolower($fileInfo->getExtension());
            if (in_array($ext, ['tmp', 'cache'], true)) {
                $size = (int)@$fileInfo->getSize();
                if (@unlink($fileInfo->getPathname())) {
                    $removedCount++;
                    $freedBytes += $size;
                }
            }
        }

        $msg = "Temporales limpiados: $removedCount archivos (" . $this->formatBytes((float)$freedBytes) . " liberados).";
        logAction('MANTENIMIENTO', 'LIMPIAR_TEMPORALES', $msg);
        return $this->jsonResponse(['success' => true, 'message' => $msg]);
    }

    public function actionCleanOrphanUploads() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $dryRun = !array_key_exists('dry_run', $input) ? true : (bool)$input['dry_run'];
        $minAgeHours = max(1, min(720, (int)($input['min_age_hours'] ?? 24)));
        $cutoff = time() - ($minAgeHours * 3600);

        $projectRoot = realpath(dirname(APPROOT)) ?: dirname(APPROOT);
        $uploadsRoot = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads';
        $referenced = $this->collectReferencedUploadFilenames();

        $candidates = [];
        $totalBytes = 0;
        $deletedCount = 0;

        $subFolders = ['inventario', 'logo', 'perfiles'];
        foreach ($subFolders as $sub) {
            $dir = $uploadsRoot . DIRECTORY_SEPARATOR . $sub;
            if (!is_dir($dir)) continue;

            foreach (scandir($dir) as $file) {
                if ($file === '.' || $file === '..' || $file === '.gitkeep') continue;
                $full = $dir . DIRECTORY_SEPARATOR . $file;
                if (!is_file($full)) continue;
                if ((int)@filemtime($full) > $cutoff) continue;

                $relKey = $sub . '/' . $file;
                $isUsed = isset($referenced[$file]) || isset($referenced[$relKey]) || isset($referenced['assets/uploads/' . $relKey]);
                if (!$isUsed) {
                    $size = (int)@filesize($full);
                    $totalBytes += $size;
                    $candidates[] = [
                        'path' => 'assets/uploads/' . $relKey,
                        'size_human' => $this->formatBytes((float)$size),
                    ];
                    if (!$dryRun && @unlink($full)) {
                        $deletedCount++;
                    }
                }
            }
        }

        return $this->jsonResponse([
            'success' => true,
            'dry_run' => $dryRun,
            'candidates_count' => count($candidates),
            'deleted_count' => $deletedCount,
            'total_size_human' => $this->formatBytes((float)$totalBytes),
            'samples' => array_slice($candidates, 0, 50),
            'message' => $dryRun
                ? ('Análisis listo: ' . count($candidates) . ' archivos sin referencia (' . $this->formatBytes((float)$totalBytes) . ').')
                : ("Eliminados $deletedCount archivos huérfanos (" . $this->formatBytes((float)$totalBytes) . ').'),
        ]);
    }

    private function collectReferencedUploadFilenames(): array {
        $found = [];
        try {
            $pdo = $this->pdo();
            $queries = [
                "SELECT imagen FROM table_productos WHERE imagen IS NOT NULL AND imagen != ''",
                "SELECT logo FROM table_empresa WHERE logo IS NOT NULL AND logo != ''",
                "SELECT avatar FROM table_usuarios WHERE avatar IS NOT NULL AND avatar != ''",
            ];
            foreach ($queries as $sql) {
                try {
                    $stmt = $pdo->query($sql);
                    if ($stmt) {
                        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $val) {
                            $clean = trim((string)$val);
                            if ($clean !== '') {
                                $found[$clean] = true;
                                $found[basename($clean)] = true;
                            }
                        }
                    }
                } catch (Throwable $e) {
                    // Ignorar si la tabla/columna varía en algún entorno
                }
            }
        } catch (Throwable $e) {
            // Si no hay BD disponible, no marcar nada como huérfano por seguridad
        }
        return $found;
    }

    // =====================================================================
    // EXPLORADOR DE ARCHIVOS (LECTURA, EDICIÓN, RENOMBRADO, ELIMINACIÓN)
    // =====================================================================

    public function actionList() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $rel = $_GET['path'] ?? '';
            $projectRoot = dirname(APPROOT);
            $dir = $rel === '' ? $projectRoot : $this->safePath($rel, $projectRoot);

            if (!is_dir($dir)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No es un directorio válido.']);
            }

            $data = $this->buildFileList($dir, $projectRoot);
            return $this->jsonResponse(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionReadFile() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $rel = trim((string)($_GET['path'] ?? ''));
            if ($rel === '') {
                return $this->jsonResponse(['success' => false, 'message' => 'Ruta requerida.'], 400);
            }
            if (preg_match('/^\.env(?:\..*)?$/i', basename(str_replace('\\', '/', $rel)))) {
                return $this->jsonResponse(['success' => false, 'message' => 'El archivo .env no se puede consultar desde el explorador.'], 403);
            }

            $projectRoot = dirname(APPROOT);
            $abs = $this->safePath($rel, $projectRoot);
            if (!is_file($abs) || !is_readable($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Archivo no legible.'], 404);
            }

            $size = (int)@filesize($abs);
            if ($size > 512 * 1024) {
                return $this->jsonResponse(['success' => false, 'message' => 'El archivo supera los 512 KB para visor/editor en línea.'], 400);
            }

            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
            $isProtected = $this->isProtected($rel);
            $editable = !$isProtected && in_array($ext, self::EDITABLE_EXTENSIONS, true);
            $content = (string)@file_get_contents($abs);

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'path' => $rel,
                    'name' => basename($abs),
                    'size_human' => $this->formatBytes((float)$size),
                    'protected' => $isProtected,
                    'editable' => $editable,
                    'content' => $content,
                ]
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionSaveFile() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $rel = trim((string)($input['path'] ?? ''));
            $content = (string)($input['content'] ?? '');

            if ($rel === '' || $this->isProtected($rel)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Elemento protegido, no se puede editar.'], 403);
            }

            $projectRoot = dirname(APPROOT);
            $abs = $this->safePath($rel, $projectRoot);
            if (!is_file($abs) || !is_writable($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'El archivo no existe o no tiene permisos de escritura.'], 400);
            }

            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
            if (!in_array($ext, self::EDITABLE_EXTENSIONS, true)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Extensión no permitida para edición directa.'], 400);
            }

            $backupDir = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tmp_pdf' . DIRECTORY_SEPARATOR . 'file_backups';
            if (!is_dir($backupDir)) {
                @mkdir($backupDir, 0775, true);
            }
            $backupName = date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($abs)) . '.bak';
            @copy($abs, $backupDir . DIRECTORY_SEPARATOR . $backupName);

            if (@file_put_contents($abs, $content, LOCK_EX) === false) {
                return $this->jsonResponse(['success' => false, 'message' => 'No se pudo guardar el archivo.'], 500);
            }

            logAction('MANTENIMIENTO', 'EDITAR_ARCHIVO', "Editado: $rel (respaldo: $backupName)");
            return $this->jsonResponse(['success' => true, 'message' => "Archivo guardado (respaldo creado: $backupName)."]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionDeleteFile() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $rel = trim((string)($input['path'] ?? ''));
            if ($rel === '' || $this->isProtected($rel)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Archivo protegido, no se puede eliminar.']);
            }

            $projectRoot = dirname(APPROOT);
            $abs = $this->safePath($rel, $projectRoot);
            if (!is_file($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'El archivo no existe.']);
            }

            if (@unlink($abs)) {
                logAction('MANTENIMIENTO', 'ELIMINAR_ARCHIVO', "Eliminado: $rel");
                return $this->jsonResponse(['success' => true, 'message' => 'Archivo eliminado correctamente.']);
            }
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el archivo.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionDeleteDirectory() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $rel = trim((string)($input['path'] ?? ''));
            if ($rel === '' || $this->isProtected($rel)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Carpeta protegida, no se puede eliminar.']);
            }

            $projectRoot = dirname(APPROOT);
            $abs = $this->safePath($rel, $projectRoot);
            if (!is_dir($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'La carpeta no existe.']);
            }

            if ($this->removeDirRecursive($abs)) {
                logAction('MANTENIMIENTO', 'ELIMINAR_CARPETA', "Eliminada: $rel");
                return $this->jsonResponse(['success' => true, 'message' => 'Carpeta eliminada correctamente.']);
            }
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar la carpeta.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionRename() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $oldRel = trim((string)($input['oldPath'] ?? ''));
            $newName = trim((string)($input['newName'] ?? ''));

            if ($oldRel === '' || $this->isProtected($oldRel)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Elemento protegido, no se puede renombrar.']);
            }
            if ($newName === '' || $newName === '.' || $newName === '..' || preg_match('#[\\\\/]#', $newName)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Nombre inválido.']);
            }

            $projectRoot = dirname(APPROOT);
            $oldAbs = $this->safePath($oldRel, $projectRoot);
            $dir = dirname($oldAbs);
            $newAbs = $dir . DIRECTORY_SEPARATOR . $newName;

            $rootReal = realpath($projectRoot) ?: $projectRoot;
            $normNew = str_replace('\\', '/', $newAbs);
            $normRoot = str_replace('\\', '/', $rootReal);
            if (strpos($normNew, $normRoot) !== 0) {
                return $this->jsonResponse(['success' => false, 'message' => 'Ruta fuera del proyecto.'], 400);
            }

            if (file_exists($newAbs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Ya existe un elemento con ese nombre.']);
            }

            if (@rename($oldAbs, $newAbs)) {
                logAction('MANTENIMIENTO', 'RENOMBRAR', "$oldRel -> $newName");
                return $this->jsonResponse(['success' => true, 'message' => 'Renombrado correctamente.']);
            }
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo renombrar.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    // =====================================================================
    // BASE DE DATOS, BACKUPS GUARDADOS, RESTAURACIÓN SIN ERRORES FK Y TABLAS
    // =====================================================================

    public function actionGetTables() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $protectedStatus = $this->buildProtectedTablesStatus($pdo, $tables);

            return $this->jsonResponse([
                'success' => true,
                'data' => $tables,
                'protected_tables' => self::PROTECTED_TABLES,
                'protected_status' => $protectedStatus
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al consultar tablas: ' . $e->getMessage()], 500);
        }
    }

    public function actionProtectedTablesStatus() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $protectedStatus = $this->buildProtectedTablesStatus($pdo, $tables);

            return $this->jsonResponse([
                'success' => true,
                'data' => $protectedStatus
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al consultar estado: ' . $e->getMessage()], 500);
        }
    }

    private function buildProtectedTablesStatus(PDO $pdo, array $existingTables): array {
        $descriptions = [
            'table_roles' => 'Roles y permisos de acceso del sistema',
            'table_staff' => 'Registro base de personal y empleados',
            'table_usuarios' => 'Cuentas de autenticación y credenciales',
            'table_config_sistema' => 'Configuración de modo mantenimiento y suspensión',
            'table_config_email' => 'Credenciales SMTP y configuración de correo',
        ];

        $result = [];
        foreach (self::PROTECTED_TABLES as $tbl) {
            $exists = in_array($tbl, $existingTables, true);
            $rowsCount = 0;
            $engine = 'N/A';
            $sizeKb = 0;

            if ($exists) {
                try {
                    $countStmt = $pdo->query("SELECT COUNT(*) FROM `$tbl`");
                    $rowsCount = $countStmt ? (int)$countStmt->fetchColumn() : 0;

                    $statusStmt = $pdo->query("SHOW TABLE STATUS LIKE " . $pdo->quote($tbl));
                    $statusRow = $statusStmt ? $statusStmt->fetch(PDO::FETCH_ASSOC) : null;
                    if ($statusRow) {
                        $engine = $statusRow['Engine'] ?? 'InnoDB';
                        $bytes = (int)($statusRow['Data_length'] ?? 0) + (int)($statusRow['Index_length'] ?? 0);
                        $sizeKb = round($bytes / 1024, 2);
                    }
                } catch (Throwable $e) {
                    // Mantener valores base si falla lectura de métricas
                }
            }

            $result[] = [
                'table' => $tbl,
                'description' => $descriptions[$tbl] ?? 'Tabla crítica protegida del núcleo',
                'exists' => $exists,
                'rows' => $rowsCount,
                'engine' => $engine,
                'size_kb' => $sizeKb,
            ];
        }

        return $result;
    }

    public function actionListBackups() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $dir = $this->getBackupsDir();
            $items = @scandir($dir) ?: [];
            $backups = [];

            foreach ($items as $item) {
                if ($item === '.' || $item === '..') continue;
                if (!preg_match('/^[a-zA-Z0-9._-]+\.sql$/i', $item)) continue;
                $full = $dir . DIRECTORY_SEPARATOR . $item;
                if (!is_file($full)) continue;

                $size = (int)@filesize($full);
                $mtime = (int)@filemtime($full);
                $tipo = strpos($item, 'completo_') === 0
                    ? 'Completo'
                    : (strpos($item, '_datos_') !== false ? 'Datos + Estructura' : 'Selección');

                $backups[] = [
                    'file' => $item,
                    'tipo' => $tipo,
                    'size_bytes' => $size,
                    'size_human' => $this->formatBytes((float)$size),
                    'created_at' => date('Y-m-d H:i:s', $mtime),
                    'timestamp' => $mtime,
                ];
            }

            usort($backups, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            return $this->jsonResponse(['success' => true, 'data' => $backups]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al listar respaldos: ' . $e->getMessage()], 500);
        }
    }

    public function actionCreateServerBackup() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            @set_time_limit(0);
            $pdo = $this->pdo();
            $dbName = defined('DB_NAME') && DB_NAME !== '' ? DB_NAME : 'database';

            $rawTables = $input['tables'] ?? null;
            if (is_string($rawTables) && $rawTables !== '') {
                $decoded = json_decode($rawTables, true);
                if (is_array($decoded)) $rawTables = $decoded;
            }

            if (is_array($rawTables) && count($rawTables) > 0) {
                $tables = [];
                foreach ($rawTables as $t) {
                    if (is_string($t) && preg_match('/^[a-zA-Z0-9_]+$/', $t)) {
                        $tables[] = $t;
                    }
                }
                $prefix = 'backup_' . $dbName . '_datos_';
            } else {
                $stmt = $pdo->query("SHOW TABLES");
                $all = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
                $tables = [];
                foreach ($all as $t) {
                    if (is_string($t) && preg_match('/^[a-zA-Z0-9_]+$/', $t)) {
                        $tables[] = $t;
                    }
                }
                $prefix = 'completo_' . $dbName . '_';
            }

            if (empty($tables)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No hay tablas para respaldar.'], 400);
            }

            $fileName = $prefix . date('Y-m-d_H-i-s') . '.sql';
            $destPath = $this->safeBackupFilePath($fileName);
            $this->writeSqlDumpToFile($pdo, $dbName, $tables, true, $destPath);

            $size = (int)@filesize($destPath);
            logAction('MANTENIMIENTO', 'BACKUP_SERVIDOR', "Respaldo creado: $fileName (" . count($tables) . " tablas)");

            return $this->jsonResponse([
                'success' => true,
                'message' => "Respaldo guardado: $fileName (" . $this->formatBytes((float)$size) . ").",
                'data' => [
                    'file' => $fileName,
                    'size_human' => $this->formatBytes((float)$size),
                    'created_at' => date('Y-m-d H:i:s'),
                ]
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al crear respaldo: ' . $e->getMessage()], 500);
        }
    }

    public function actionDeleteBackup() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $file = (string)($input['file'] ?? '');
            $abs = $this->safeBackupFilePath($file);
            if (!is_file($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'El respaldo no existe.'], 404);
            }
            if (!@unlink($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el respaldo.'], 500);
            }
            logAction('MANTENIMIENTO', 'ELIMINAR_BACKUP', 'Eliminado respaldo: ' . basename($abs));
            return $this->jsonResponse(['success' => true, 'message' => 'Respaldo eliminado correctamente.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionRestoreBackup() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            @set_time_limit(0);
            $file = (string)($input['file'] ?? '');
            $abs = $this->safeBackupFilePath($file);
            if (!is_file($abs) || !is_readable($abs)) {
                return $this->jsonResponse(['success' => false, 'message' => 'Archivo de respaldo no disponible.'], 404);
            }

            $pdo = $this->pdo();
            $dbName = defined('DB_NAME') && DB_NAME !== '' ? DB_NAME : 'database';

            // Pre-respaldo de seguridad automático antes de reemplazar datos
            $safetyFile = 'pre_restore_' . $dbName . '_' . date('Y-m-d_H-i-s') . '.sql';
            $stmtTables = $pdo->query("SHOW TABLES");
            $currentTables = $stmtTables ? $stmtTables->fetchAll(PDO::FETCH_COLUMN) : [];
            $validCurrent = [];
            foreach ($currentTables as $t) {
                if (is_string($t) && preg_match('/^[a-zA-Z0-9_]+$/', $t)) {
                    $validCurrent[] = $t;
                }
            }
            if (!empty($validCurrent)) {
                $this->writeSqlDumpToFile($pdo, $dbName, $validCurrent, true, $this->safeBackupFilePath($safetyFile));
            }

            $stats = $this->executeSqlFileReplacingData($pdo, $abs);
            logAction(
                'MANTENIMIENTO',
                'RESTAURAR_BACKUP',
                "Restaurado " . basename($abs) . " ({$stats['executed']} sentencias; pre-respaldo: $safetyFile)"
            );

            return $this->jsonResponse([
                'success' => true,
                'message' => "Base de datos restaurada desde " . basename($abs) . " ({$stats['executed']} sentencias ejecutadas). Pre-respaldo guardado: $safetyFile.",
                'stats' => $stats,
                'safety_backup' => $safetyFile,
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al restaurar respaldo: ' . $e->getMessage()], 500);
        }
    }

    private function writeSqlDumpToFile(PDO $pdo, string $dbName, array $tables, bool $withData, string $destPath): void {
        $fp = @fopen($destPath, 'wb');
        if ($fp === false) {
            throw new RuntimeException('No se pudo escribir el archivo de respaldo en el servidor.');
        }

        fwrite($fp, "-- Respaldo generado por Panel de Mantenimiento\n");
        fwrite($fp, "-- Fecha: " . date('Y-m-d H:i:s') . "\n");
        fwrite($fp, "-- Base: {$dbName}\n\n");
        fwrite($fp, "SET NAMES utf8mb4;\n");
        fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($fp, "SET UNIQUE_CHECKS=0;\n");
        fwrite($fp, "SET SQL_MODE='ALLOW_INVALID_DATES';\n\n");

        foreach ($tables as $tbl) {
            $createStmt = $pdo->query("SHOW CREATE TABLE `$tbl`");
            $create = $createStmt ? $createStmt->fetch(PDO::FETCH_ASSOC) : null;
            if (!$create || empty($create['Create Table'])) continue;

            fwrite($fp, "-- Reemplazo de `$tbl`\n");
            fwrite($fp, "DROP TABLE IF EXISTS `$tbl`;\n");
            fwrite($fp, $create['Create Table'] . ";\n\n");

            if ($withData) {
                $rowsStmt = $pdo->query("SELECT * FROM `$tbl`");
                if ($rowsStmt) {
                    $colList = null;
                    $batch = [];
                    $batchSize = 100;

                    while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
                        if ($colList === null) {
                            $colList = '`' . implode('`,`', array_keys($row)) . '`';
                        }
                        $vals = [];
                        foreach ($row as $v) {
                            $vals[] = is_null($v) ? 'NULL' : $pdo->quote((string)$v);
                        }
                        $batch[] = '(' . implode(',', $vals) . ')';

                        if (count($batch) >= $batchSize) {
                            fwrite($fp, "INSERT INTO `$tbl` ($colList) VALUES\n" . implode(",\n", $batch) . ";\n");
                            $batch = [];
                        }
                    }

                    if (!empty($batch) && $colList !== null) {
                        fwrite($fp, "INSERT INTO `$tbl` ($colList) VALUES\n" . implode(",\n", $batch) . ";\n");
                    }
                    fwrite($fp, "\n");
                }
            }
        }

        fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        fwrite($fp, "SET UNIQUE_CHECKS=1;\n");
        fclose($fp);
    }

    /**
     * Ejecuta sentencias SQL desde un archivo desactivando claves foráneas y
     * comprobaciones únicas durante todo el proceso para reemplazar los datos
     * existentes limpiamente sin errores de orden o referencias cruzadas.
     */
    private function executeSqlFileReplacingData(PDO $pdo, string $sqlFilePath): array {
        $handle = @fopen($sqlFilePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir el archivo SQL para lectura.');
        }

        $prevAttr = $pdo->getAttribute(PDO::ATTR_ERRMODE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Desactivar restricciones FK y validaciones únicas mientras se reemplazan tablas/datos
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $pdo->exec("SET UNIQUE_CHECKS = 0");
        $pdo->exec("SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO,ALLOW_INVALID_DATES'");

        $executed = 0;
        $buffer = '';
        $inString = false;
        $stringChar = '';
        $escaped = false;

        try {
            while (!feof($handle)) {
                $chunk = fread($handle, 65536);
                if ($chunk === false) break;
                $len = strlen($chunk);

                for ($i = 0; $i < $len; $i++) {
                    $ch = $chunk[$i];

                    if ($inString) {
                        $buffer .= $ch;
                        if ($escaped) {
                            $escaped = false;
                        } elseif ($ch === '\\') {
                            $escaped = true;
                        } elseif ($ch === $stringChar) {
                            $inString = false;
                        }
                        continue;
                    }

                    // Ignorar comentarios de línea -- o # cuando no estamos acumulando sentencia
                    if (trim($buffer) === '' && ($ch === '#' || ($ch === '-' && ($chunk[$i + 1] ?? '') === '-'))) {
                        $nlPos = strpos($chunk, "\n", $i);
                        if ($nlPos === false) {
                            // Consumir resto del chunk hasta salto de línea en siguientes iteraciones
                            while (!feof($handle)) {
                                $extra = fgets($handle);
                                if ($extra === false || strpos($extra, "\n") !== false) break;
                            }
                            break;
                        }
                        $i = $nlPos;
                        continue;
                    }

                    if ($ch === "'" || $ch === '"') {
                        $inString = true;
                        $stringChar = $ch;
                        $buffer .= $ch;
                    } elseif ($ch === ';') {
                        $stmtSql = trim($buffer);
                        $buffer = '';
                        if ($stmtSql !== '') {
                            $upper = strtoupper(substr($stmtSql, 0, 32));
                            // Evitar que sentencias SET internas re-activen FOREIGN_KEY_CHECKS antes de tiempo
                            if (preg_match('/^SET\s+(SESSION\s+|GLOBAL\s+)?FOREIGN_KEY_CHECKS/i', $stmtSql)) {
                                continue;
                            }
                            $pdo->exec($stmtSql);
                            $executed++;
                        }
                    } else {
                        $buffer .= $ch;
                    }
                }
            }

            $tail = trim($buffer);
            if ($tail !== '' && !preg_match('/^SET\s+(SESSION\s+|GLOBAL\s+)?FOREIGN_KEY_CHECKS/i', $tail)) {
                $pdo->exec($tail);
                $executed++;
            }
        } catch (Throwable $e) {
            throw new RuntimeException('Fallo en sentencia SQL #' . ($executed + 1) . ': ' . $e->getMessage(), 0, $e);
        } finally {
            fclose($handle);
            try {
                $pdo->exec("SET SQL_MODE=COALESCE(@OLD_SQL_MODE, '')");
                $pdo->exec("SET UNIQUE_CHECKS = 1");
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            } catch (Throwable $cleanupEx) {
                // Evitar ocultar excepción original
            }
            $pdo->setAttribute(PDO::ATTR_ERRMODE, $prevAttr);
        }

        return ['executed' => $executed];
    }

    public function actionOptimizeTables() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rawTables = $input['tables'] ?? [];
        $tables = is_array($rawTables) ? $rawTables : json_decode((string)$rawTables, true);

        if (!is_array($tables) || count($tables) === 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Selecciona al menos una tabla.']);
        }

        $pdo = $this->pdo();
        $optimized = 0;
        $reclaimedBytes = 0;

        foreach ($tables as $tbl) {
            if (!is_string($tbl) || !preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
            try {
                $st = $pdo->query("SHOW TABLE STATUS LIKE " . $pdo->quote($tbl));
                $row = $st ? $st->fetch(PDO::FETCH_ASSOC) : null;
                $freeBefore = $row ? (int)($row['Data_free'] ?? 0) : 0;

                $pdo->exec("OPTIMIZE TABLE `$tbl`");
                $optimized++;
                $reclaimedBytes += $freeBefore;
            } catch (Throwable $e) {
                // Continuar con el resto
            }
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => "Tablas optimizadas: $optimized (espacio libre inspeccionado: " . $this->formatBytes((float)$reclaimedBytes) . ")."
        ]);
    }

    public function actionAnalyzeTables() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rawTables = $input['tables'] ?? [];
        $tables = is_array($rawTables) ? $rawTables : json_decode((string)$rawTables, true);
        if (!is_array($tables) || count($tables) === 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Selecciona al menos una tabla.']);
        }

        $pdo = $this->pdo();
        $analyzed = 0;
        $totalFreeBytes = 0;
        $details = [];

        foreach ($tables as $tbl) {
            if (!is_string($tbl) || !preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
            try {
                $pdo->exec("ANALYZE TABLE `$tbl`");
                $st = $pdo->query("SHOW TABLE STATUS LIKE " . $pdo->quote($tbl));
                $row = $st ? $st->fetch(PDO::FETCH_ASSOC) : null;
                $free = $row ? (int)($row['Data_free'] ?? 0) : 0;
                $rows = $row ? (int)($row['Rows'] ?? 0) : 0;
                $totalFreeBytes += $free;
                $analyzed++;
                $details[] = "$tbl: ~{$rows} filas, fragmentación " . $this->formatBytes((float)$free);
            } catch (Throwable $e) {
                $details[] = "$tbl: error al analizar";
            }
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => "Analizadas $analyzed tablas. Espacio fragmentado total: " . $this->formatBytes((float)$totalFreeBytes) . '.',
            'details' => $details,
        ]);
    }

    public function actionDeleteTables() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rawTables = $input['tables'] ?? [];
        $tables = is_array($rawTables) ? $rawTables : json_decode((string)$rawTables, true);

        if (!is_array($tables) || count($tables) === 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Selecciona al menos una tabla.']);
        }

        $pdo = $this->pdo();
        $deleted = 0;
        $skipped = [];

        foreach ($tables as $tbl) {
            if (!is_string($tbl) || !preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
            if (in_array($tbl, self::PROTECTED_TABLES, true)) {
                $skipped[] = $tbl;
                continue;
            }
            try {
                $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
                $deleted++;
            } catch (Throwable $e) {
                $skipped[] = $tbl;
            }
        }

        $msg = "Tablas eliminadas: $deleted.";
        if (count($skipped) > 0) $msg .= ' Omitidas (protegidas): ' . implode(', ', $skipped);
        if ($deleted > 0) logAction('MANTENIMIENTO', 'ELIMINAR_TABLAS', $msg);
        return $this->jsonResponse(['success' => true, 'message' => $msg]);
    }

    public function actionExportTables() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) {
            return $this->jsonResponse($authError, $authError['code'] ?? 403);
        }

        $rawTables = $input['tables'] ?? [];
        $tables = is_array($rawTables) ? $rawTables : json_decode((string)$rawTables, true);

        if (!is_array($tables) || count($tables) === 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Selecciona al menos una tabla.']);
        }

        $withData = isset($input['withData']) && ($input['withData'] == '1' || $input['withData'] === true || (int)$input['withData'] === 1);
        $validTables = [];
        foreach ($tables as $tbl) {
            if (is_string($tbl) && preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) {
                $validTables[] = $tbl;
            }
        }
        if (empty($validTables)) {
            return $this->jsonResponse(['success' => false, 'message' => 'No hay nombres de tabla válidos.']);
        }

        $filename = 'backup_' . (defined('DB_NAME') ? DB_NAME : 'database') . '_' . ($withData ? 'datos' : 'estructura') . '_' . date('Y-m-d_H-i-s') . '.sql';
        $this->streamSqlDump($validTables, $withData, $filename, 'Backup generado por Panel de Mantenimiento');
    }

    public function actionFullBackup() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) {
            return $this->jsonResponse($authError, $authError['code'] ?? 403);
        }

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $validTables = [];
            foreach ($tables as $tbl) {
                if (is_string($tbl) && preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) {
                    $validTables[] = $tbl;
                }
            }

            if (empty($validTables)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No hay tablas en la base de datos.'], 400);
            }

            $filename = 'backup_completo_' . (defined('DB_NAME') ? DB_NAME : 'database') . '_' . date('Y-m-d_H-i-s') . '.sql';
            $this->streamSqlDump($validTables, true, $filename, 'Respaldo completo generado por Panel de Mantenimiento');
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al generar respaldo: ' . $e->getMessage()], 500);
        }
    }

    private function streamSqlDump(array $tables, bool $withData, string $filename, string $headerTitle): void {
        @set_time_limit(0);
        if (ob_get_level()) {
            @ob_end_clean();
        }
        $pdo = $this->pdo();
        $dbName = defined('DB_NAME') ? DB_NAME : 'database';

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "-- {$headerTitle}\n");
        fwrite($out, "-- Fecha: " . date('Y-m-d H:i:s') . "\n");
        fwrite($out, "-- Base: {$dbName}\n\n");
        fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='';\n\n");

        foreach ($tables as $tbl) {
            $createStmt = $pdo->query("SHOW CREATE TABLE `$tbl`");
            $create = $createStmt ? $createStmt->fetch(PDO::FETCH_ASSOC) : null;
            if (!$create || empty($create['Create Table'])) continue;

            fwrite($out, "-- Estructura de `$tbl`\n");
            fwrite($out, "DROP TABLE IF EXISTS `$tbl`;\n");
            fwrite($out, $create['Create Table'] . ";\n\n");

            if ($withData) {
                $rowsStmt = $pdo->query("SELECT * FROM `$tbl`");
                if ($rowsStmt) {
                    $colList = null;
                    $hasRows = false;
                    while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
                        if (!$hasRows) {
                            fwrite($out, "-- Datos de `$tbl`\n");
                            $colList = '`' . implode('`,`', array_keys($row)) . '`';
                            $hasRows = true;
                        }
                        $vals = [];
                        foreach ($row as $v) {
                            $vals[] = is_null($v) ? 'NULL' : $pdo->quote((string)$v);
                        }
                        fwrite($out, "INSERT INTO `$tbl` ($colList) VALUES (" . implode(',', $vals) . ");\n");
                    }
                    if ($hasRows) {
                        fwrite($out, "\n");
                    }
                }
            }
        }

        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
        exit;
    }

    // =====================================================================
    // MODOS DE MANTENIMIENTO Y SUSPENSIÓN
    // =====================================================================

    private function requireAdmin(): ?array {
        if (!$this->isAdmin) {
                // Para endpoints AJAX, devolver JSON; para vistas, redirigir
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    return ['success' => false, 'error' => 'Acceso denegado: Se requiere rol de administrador', 'message' => 'Acceso denegado: Se requiere rol de administrador', 'code' => 403];
                }
                header('Location: ' . URLROOT . '/auth');
                exit;
        }
        return null;
    }

    public function toggleMantenimiento() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $activar = isset($input['activar']) ? ((int)$input['activar'] === 1 ? 1 : 0) : 0;
        $mensaje = trim((string)($input['mensaje'] ?? ''));
        $schedule = $activar === 1 ? $this->parseScheduleInput($input) : ['desde' => null, 'hasta' => null];
        if (isset($schedule['error'])) {
            return $this->jsonResponse(['success' => false, 'error' => $schedule['error']], 400);
        }

        $userId = (int)$_SESSION['user_id'];

        $pdo = $this->pdo();
        $hasScheduleColumns = $this->hasMaintenanceScheduleColumns($pdo);
        $hasSessionHashColumn = $this->hasMaintenanceSessionHashColumn($pdo);
        if (!$hasScheduleColumns && ($schedule['desde'] !== null || $schedule['hasta'] !== null)) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Para guardar una programación, ejecuta primero sql/migration_mantenimiento_programado.sql.',
            ], 503);
        }
        if ($activar === 1 && !$hasSessionHashColumn) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Para activar mantenimiento con exclusión solo en este navegador, ejecuta sql/migration_mantenimiento_bypass_sesion.sql.',
            ], 503);
        }

        $scheduleSql = $hasScheduleColumns
            ? ', inicio_mantenimiento = :inicio, fin_mantenimiento = :fin'
            : '';
        $sessionHashSql = $hasSessionHashColumn
            ? ', hash_sesion_excluida_mantenimiento = :session_hash'
            : '';
        $stmt = $pdo->prepare(
            "UPDATE table_config_sistema SET
                modo_mantenimiento = :modo,
                mensaje_mantenimiento = :mensaje,
                ip_excluida_mantenimiento = NULL,
                usuario_excluido_mantenimiento = NULL,
                actualizado_por = :actualizado_por,
                actualizado_en = NOW(){$scheduleSql}{$sessionHashSql}
             WHERE id = 1"
        );
        $params = [
            ':modo' => $activar,
            ':mensaje' => $mensaje ?: 'El sistema está en mantenimiento. Por favor intente más tarde.',
            ':actualizado_por' => $userId,
        ];
        if ($hasScheduleColumns) {
            $params[':inicio'] = $schedule['desde'];
            $params[':fin'] = $schedule['hasta'];
        }
        if ($hasSessionHashColumn) {
            $params[':session_hash'] = $activar === 1 ? hash('sha256', session_id()) : null;
        }
        $result = $stmt->execute($params);

        if ($result) {
            unset($_SESSION['maintenance_bypass']);
            $msg = $activar === 1
                ? ($schedule['desde'] !== null
                    ? 'Mantenimiento programado. Se aplicará en la fecha indicada y finalizará automáticamente.'
                    : 'Modo Mantenimiento ACTIVADO. Solo tu sesión en este equipo tiene acceso para pruebas.')
                : 'Modo Mantenimiento DESACTIVADO. Acceso restablecido para todos.';
            logAction('MANTENIMIENTO', $activar === 1 ? 'ACTIVAR' : 'DESACTIVAR', $msg);
            return $this->jsonResponse([
                'success' => true,
                'message' => $msg,
                'activado' => $activar
            ]);
        }

        return $this->jsonResponse(['success' => false, 'error' => 'Error al actualizar configuración'], 500);
    }

    public function actionToggleBypass() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $pdo = $this->pdo();
        if (!$this->hasMaintenanceSessionHashColumn($pdo)) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Ejecuta sql/migration_mantenimiento_bypass_sesion.sql para habilitar la exclusión de este navegador.',
            ], 503);
        }

        $enabled = !empty($input['enabled']);
        if ($enabled) {
            $stmt = $pdo->prepare(
                'UPDATE table_config_sistema
                 SET hash_sesion_excluida_mantenimiento = :session_hash
                 WHERE id = 1 AND modo_mantenimiento = 1'
            );
            $sessionHash = hash('sha256', session_id());
            $stmt->execute([':session_hash' => $sessionHash]);
            $check = $pdo->query('SELECT modo_mantenimiento, hash_sesion_excluida_mantenimiento FROM table_config_sistema WHERE id = 1');
            $config = $check ? $check->fetch(PDO::FETCH_OBJ) : null;
            if (
                !$config
                || (int)$config->modo_mantenimiento !== 1
                || !is_string($config->hash_sesion_excluida_mantenimiento)
                || !hash_equals($sessionHash, $config->hash_sesion_excluida_mantenimiento)
            ) {
                return $this->jsonResponse([
                    'success' => false,
                    'error' => 'No se pudo habilitar la exclusión para este navegador; verifica que mantenimiento siga activo.',
                ], 409);
            }
            return $this->jsonResponse(['success' => true, 'bypass_enabled' => true, 'message' => 'Exclusión de sesión (bypass) activada para este navegador.']);
        }

        $stmt = $pdo->prepare(
            'UPDATE table_config_sistema
             SET hash_sesion_excluida_mantenimiento = NULL
             WHERE id = 1 AND hash_sesion_excluida_mantenimiento = :session_hash'
        );
        $stmt->execute([':session_hash' => hash('sha256', session_id())]);
        return $this->jsonResponse(['success' => true, 'bypass_enabled' => false, 'message' => 'Exclusión de sesión desactivada en este navegador.']);
    }

    public function toggleSuspendido() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $activar = isset($input['activar']) ? ((int)$input['activar'] === 1 ? 1 : 0) : 0;
        $mensaje = trim((string)($input['mensaje'] ?? ''));
        $schedule = $activar === 1 ? $this->parseScheduleInput($input) : ['desde' => null, 'hasta' => null];
        if (isset($schedule['error'])) {
            return $this->jsonResponse(['success' => false, 'error' => $schedule['error']], 400);
        }

        $pdo = $this->pdo();
        $hasScheduleColumns = $this->hasMaintenanceScheduleColumns($pdo);
        if (!$hasScheduleColumns && ($schedule['desde'] !== null || $schedule['hasta'] !== null)) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Para guardar una programación, ejecuta primero sql/migration_mantenimiento_programado.sql.',
            ], 503);
        }
        $scheduleSql = $hasScheduleColumns
            ? ', inicio_suspendido_pago = :inicio, fin_suspendido_pago = :fin'
            : '';
        $stmt = $pdo->prepare(
            "UPDATE table_config_sistema SET
                modo_suspendido_pago = :modo,
                mensaje_suspendido = :mensaje,
                actualizado_por = :user,
                actualizado_en = NOW(){$scheduleSql}
             WHERE id = 1"
        );
        $params = [
            ':modo' => $activar,
            ':mensaje' => $mensaje ?: 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.',
            ':user' => (int)$_SESSION['user_id'],
        ];
        if ($hasScheduleColumns) {
            $params[':inicio'] = $schedule['desde'];
            $params[':fin'] = $schedule['hasta'];
        }
        $result = $stmt->execute($params);

        if ($result) {
            $msg = $activar === 1
                ? ($schedule['desde'] !== null
                    ? 'Suspensión programada. Se aplicará en la fecha indicada y finalizará automáticamente.'
                    : 'Modo Suspendido por Pago ACTIVADO.')
                : 'Modo Suspendido por Pago DESACTIVADO.';
            logAction('MANTENIMIENTO', $activar === 1 ? 'SUSPENDER' : 'REACTIVAR', $msg);
            return $this->jsonResponse([
                'success' => true,
                'message' => $msg,
                'activado' => $activar
            ]);
        }

        return $this->jsonResponse(['success' => false, 'error' => 'Error al actualizar configuración'], 500);
    }

    public function actualizarMensaje() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $tipo = (string)($input['tipo'] ?? '');
        $mensaje = trim((string)($input['mensaje'] ?? ''));

        if (!in_array($tipo, ['mantenimiento', 'suspendido'], true)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Tipo inválido'], 400);
        }

        $campo = $tipo === 'mantenimiento' ? 'mensaje_mantenimiento' : 'mensaje_suspendido';
        $pdo = $this->pdo();
        $stmt = $pdo->prepare("UPDATE table_config_sistema SET {$campo} = :msg, actualizado_en = NOW() WHERE id = 1");
        $result = $stmt->execute([':msg' => $mensaje]);

        if ($result) {
            return $this->jsonResponse(['success' => true, 'message' => 'Mensaje actualizado']);
        }

        return $this->jsonResponse(['success' => false, 'error' => 'Error al actualizar'], 500);
    }

    private function obtenerConfig(): array {
        $pdo = $this->pdo();
        $stmt = $pdo->query("SELECT * FROM table_config_sistema WHERE id = 1 LIMIT 1");
        $config = $stmt ? $stmt->fetch(PDO::FETCH_OBJ) : null;

        if (!$config) {
            $pdo->exec(
                "INSERT IGNORE INTO table_config_sistema (id, modo_mantenimiento, mensaje_mantenimiento, modo_suspendido_pago, mensaje_suspendido)
                 VALUES (1, 0, 'El sistema está en mantenimiento. Por favor intente más tarde.', 0, 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.')"
            );
            $stmt2 = $pdo->query("SELECT * FROM table_config_sistema WHERE id = 1 LIMIT 1");
            $config = $stmt2 ? $stmt2->fetch(PDO::FETCH_OBJ) : null;
        }

        MaintenanceGuard::synchronizeExpiredSchedules($pdo, $config);

        return [
            'modo_mantenimiento' => (int)($config->modo_mantenimiento ?? 0),
            'mensaje_mantenimiento' => $config->mensaje_mantenimiento ?? 'El sistema está en mantenimiento. Por favor intente más tarde.',
            'modo_suspendido_pago' => (int)($config->modo_suspendido_pago ?? 0),
            'mensaje_suspendido' => $config->mensaje_suspendido ?? 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.',
            'inicio_mantenimiento' => $config->inicio_mantenimiento ?? null,
            'fin_mantenimiento' => $config->fin_mantenimiento ?? null,
            'inicio_suspendido_pago' => $config->inicio_suspendido_pago ?? null,
            'fin_suspendido_pago' => $config->fin_suspendido_pago ?? null,
            'inicio_mantenimiento_iso' => $this->scheduleDateIso($config->inicio_mantenimiento ?? null),
            'inicio_suspendido_pago_iso' => $this->scheduleDateIso($config->inicio_suspendido_pago ?? null),
            'programacion_disponible' => is_object($config)
                && property_exists($config, 'inicio_mantenimiento')
                && property_exists($config, 'fin_mantenimiento')
                && property_exists($config, 'inicio_suspendido_pago')
                && property_exists($config, 'fin_suspendido_pago'),
            'bypass_sesion_activo' => session_id() !== ''
                && is_string($config->hash_sesion_excluida_mantenimiento ?? null)
                && preg_match('/\A[a-f0-9]{64}\z/', $config->hash_sesion_excluida_mantenimiento)
                && hash_equals($config->hash_sesion_excluida_mantenimiento, hash('sha256', session_id())),
            'ip_excluida_mantenimiento' => $config->ip_excluida_mantenimiento ?? null,
            'usuario_excluido_mantenimiento' => $config->usuario_excluido_mantenimiento ?? null,
        ];
    }

    private function safePath($rel, $root) {
        $rel = str_replace('\\', '/', (string)$rel);
        $rel = ltrim($rel, '/');
        if (preg_match('#(^|/)\.\.(/|$)#', $rel)) {
            throw new Exception('Ruta no permitida.');
        }
        $abs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        $real = realpath($abs);
        if ($real === false) {
            $real = $abs;
        }
        $rootReal = realpath($root) ?: $root;
        $normReal = str_replace('\\', '/', $real);
        $normRoot = str_replace('\\', '/', $rootReal);
        if (strpos($normReal, $normRoot) !== 0) {
            throw new Exception('Ruta fuera del proyecto.');
        }
        return $real;
    }

    private function isProtected($rel) {
        $rel = ltrim(str_replace('\\', '/', (string)$rel), '/');
        if (preg_match('#^assets/uploads/logs/backups(?:/|$)#i', $rel)) return true;
        if (preg_match('#(^|/)\.env(?:\.[^/]*)?$#i', $rel)) return true;
        foreach (self::PROTECTED_DIRS as $p) {
            if ($rel === $p || strpos($rel, $p . '/') === 0) return true;
        }
        foreach (self::PROTECTED_ITEMS as $p) {
            if ($rel === $p) return true;
        }
        return false;
    }

    private function buildFileList($dir, $root) {
        $result = [];
        if (!is_dir($dir)) return $result;
        $ignored = ['.', '..', '.git', 'node_modules', '.vscode', '.idea'];
        $items = @scandir($dir);
        if ($items === false) return $result;
        $folders = [];
        $files = [];
        foreach ($items as $item) {
            if (in_array($item, $ignored, true)) continue;
            if (substr($item, 0, 1) === '.') continue;
            $full = $dir . DIRECTORY_SEPARATOR . $item;
            $rel = ltrim(str_replace([$root, '\\'], ['', '/'], $full), '/');
            if (is_dir($full)) {
                $folders[$item] = $rel;
            } else {
                $files[$item] = $rel;
            }
        }
        ksort($folders);
        ksort($files);
        foreach ($folders as $name => $rel) {
            $result[] = ['type' => 'folder', 'name' => $name, 'path' => $rel, 'protected' => $this->isProtected($rel)];
        }
        foreach ($files as $name => $rel) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $result[] = [
                'type' => 'file',
                'name' => $name,
                'path' => $rel,
                'protected' => $this->isProtected($rel),
                'editable' => !$this->isProtected($rel) && in_array($ext, self::EDITABLE_EXTENSIONS, true),
            ];
        }
        return $result;
    }

    private function removeDirRecursive($dir) {
        if (!is_dir($dir)) return false;
        $items = array_diff(scandir($dir), ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirRecursive($path);
            } else {
                @unlink($path);
            }
        }
        return @rmdir($dir);
    }

    // =====================================================================
    // GESTIÓN DE LOGS
    // =====================================================================

    public function actionListLogs() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            return $this->jsonResponse(['success' => true, 'data' => [], 'logs' => []]);
        }

        $files = [];
        $items = array_diff(scandir($logDir), ['.', '..']);
        foreach ($items as $item) {
            if ($item === 'monitor_history.json') continue;
            $full = $logDir . $item;
            if (is_file($full)) {
                $stat = stat($full);
                $files[] = [
                    'name' => $item,
                    'size' => $stat['size'],
                    'size_human' => $this->formatBytes((float)$stat['size']),
                    'modified' => date('Y-m-d H:i:s', $stat['mtime']),
                    'path' => 'logs/' . $item
                ];
            }
        }
        usort($files, fn($a, $b) => strtotime($b['modified']) - strtotime($a['modified']));

        return $this->jsonResponse(['success' => true, 'data' => $files, 'logs' => $files]);
    }

    private function isLogBackupName($name) {
        return is_string($name)
            && preg_match('/^[A-Za-z0-9_-]+__backup_\d{8}_\d{6}_[a-f0-9]{8}\.log$/D', $name) === 1;
    }

    private function createLogBackup($sourcePath, $truncateSource = false) {
        $relative = ltrim(str_replace('\\', '/', trim((string)$sourcePath)), '/');
        if (strpos($relative, 'logs/') === 0) {
            $relative = substr($relative, 5);
        }
        if ($relative === '' || $relative === '.' || $relative === '..' || strpos($relative, '/') !== false
            || strpos($relative, "\0") !== false || $relative === 'backups' || basename($relative) !== $relative) {
            throw new InvalidArgumentException('Archivo de log no válido.');
        }

        $logDir = dirname(APPROOT) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        $sourceCandidate = $logDir . $relative;
        if (is_link($sourceCandidate)) {
            throw new InvalidArgumentException('Archivo de log no válido.');
        }
        $sourceAbsolute = $this->safePath($relative, $logDir);
        if (!is_file($sourceAbsolute)) {
            throw new RuntimeException('El archivo de log no existe.');
        }

        $backupDir = $logDir . 'backups' . DIRECTORY_SEPARATOR;
        if (is_link($backupDir)) {
            throw new RuntimeException('No se puede acceder a la carpeta de respaldos.');
        }
        if (!is_dir($backupDir) && !@mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
            throw new RuntimeException('No se pudo crear la carpeta de respaldos.');
        }

        $sourceHandle = @fopen($sourceAbsolute, $truncateSource ? 'r+b' : 'rb');
        if ($sourceHandle === false) {
            throw new RuntimeException('No se pudo abrir el archivo de log.');
        }

        $backupHandle = null;
        $backupAbsolute = null;
        $locked = false;
        $backupComplete = false;

        try {
            if (!flock($sourceHandle, LOCK_EX)) {
                throw new RuntimeException('No se pudo bloquear el archivo de log.');
            }
            $locked = true;

            $stat = fstat($sourceHandle);
            if ($stat === false) {
                throw new RuntimeException('No se pudo consultar el archivo de log.');
            }
            $size = (int)$stat['size'];
            if ($size === 0) {
                if ($truncateSource) {
                    return ['name' => null, 'source' => basename($sourceAbsolute), 'size' => 0];
                }
                throw new InvalidArgumentException('El log está vacío; no hay contenido que respaldar.');
            }

            $sourceStem = preg_replace('/[^A-Za-z0-9_-]+/', '_', pathinfo(basename($sourceAbsolute), PATHINFO_FILENAME));
            if ($sourceStem === '') {
                $sourceStem = 'log';
            }
            $backupName = $sourceStem . '__backup_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.log';
            $backupAbsolute = $backupDir . $backupName;
            $backupHandle = @fopen($backupAbsolute, 'xb');
            if ($backupHandle === false) {
                $backupHandle = null;
                throw new RuntimeException('No se pudo crear el archivo de respaldo.');
            }

            rewind($sourceHandle);
            $copied = stream_copy_to_stream($sourceHandle, $backupHandle);
            if ($copied === false || $copied !== $size || !fflush($backupHandle)) {
                throw new RuntimeException('No se pudo completar el respaldo del log.');
            }
            if (!fclose($backupHandle)) {
                $backupHandle = null;
                throw new RuntimeException('No se pudo guardar el respaldo del log.');
            }
            $backupHandle = null;
            $backupComplete = true;

            if ($truncateSource && (!ftruncate($sourceHandle, 0) || !fflush($sourceHandle))) {
                throw new RuntimeException('El respaldo se creó, pero no se pudo limpiar el log.');
            }

            return [
                'name' => $backupName,
                'source' => basename($sourceAbsolute),
                'size' => $size,
            ];
        } catch (Throwable $e) {
            if (!$backupComplete && $backupAbsolute !== null && is_file($backupAbsolute)) {
                @unlink($backupAbsolute);
            }
            throw $e;
        } finally {
            if (is_resource($backupHandle)) {
                fclose($backupHandle);
            }
            if ($locked) {
                flock($sourceHandle, LOCK_UN);
            }
            fclose($sourceHandle);
        }
    }

    public function actionListLogBackups() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $logDir = dirname(APPROOT) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        $backupDir = $logDir . 'backups' . DIRECTORY_SEPARATOR;
        if (is_link($backupDir)) {
            return $this->jsonResponse(['success' => false, 'message' => 'No se puede acceder a la carpeta de respaldos.'], 500);
        }
        if (!is_dir($backupDir)) {
            return $this->jsonResponse(['success' => true, 'data' => [], 'backups' => []]);
        }

        $items = @scandir($backupDir);
        if ($items === false) {
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudieron leer los respaldos.'], 500);
        }

        $backups = [];
        foreach ($items as $item) {
            if (!$this->isLogBackupName($item)) continue;
            $candidate = $backupDir . $item;
            if (is_link($candidate) || !is_file($candidate)) continue;
            $absolute = $this->safePath($item, $backupDir);
            $stat = @stat($absolute);
            if ($stat === false) {
                return $this->jsonResponse(['success' => false, 'message' => 'No se pudo consultar un archivo de respaldo.'], 500);
            }
            $marker = strpos($item, '__backup_');
            $backups[] = [
                'name' => $item,
                'source' => $marker === false ? '' : substr($item, 0, $marker),
                'size' => (int)$stat['size'],
                'size_human' => $this->formatBytes((float)$stat['size']),
                'modified' => date('Y-m-d H:i:s', $stat['mtime']),
            ];
        }
        usort($backups, fn($a, $b) => strtotime($b['modified']) - strtotime($a['modified']));

        return $this->jsonResponse(['success' => true, 'data' => $backups, 'backups' => $backups]);
    }

    public function actionCreateLogBackup() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $backup = $this->createLogBackup($input['path'] ?? '');
            logAction('MANTENIMIENTO', 'RESPALDAR_LOG', "Respaldo creado de {$backup['source']}: {$backup['name']}");
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Respaldo creado correctamente.',
                'data' => $backup,
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionDownloadLogBackup() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $filename = (string)($_GET['file'] ?? '');
        if (!$this->isLogBackupName($filename)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Respaldo no válido.'], 400);
        }

        $logDir = dirname(APPROOT) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        $backupDir = $logDir . 'backups' . DIRECTORY_SEPARATOR;
        if (is_link($backupDir) || !is_dir($backupDir)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El respaldo no existe.'], 404);
        }
        $candidate = $backupDir . $filename;
        if (is_link($candidate)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Respaldo no válido.'], 400);
        }
        $absolute = $this->safePath($filename, $backupDir);
        if (!is_file($absolute)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El respaldo no existe.'], 404);
        }

        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($absolute));
        readfile($absolute);
        exit;
    }

    public function actionDeleteLogBackup() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $filename = (string)($input['file'] ?? '');
        if (!$this->isLogBackupName($filename)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Respaldo no válido.'], 400);
        }

        $logDir = dirname(APPROOT) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        $backupDir = $logDir . 'backups' . DIRECTORY_SEPARATOR;
        if (is_link($backupDir) || !is_dir($backupDir)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El respaldo no existe.'], 404);
        }
        $candidate = $backupDir . $filename;
        if (is_link($candidate)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Respaldo no válido.'], 400);
        }
        $absolute = $this->safePath($filename, $backupDir);
        if (!is_file($absolute)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El respaldo no existe.'], 404);
        }
        if (!@unlink($absolute)) {
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el respaldo.'], 500);
        }

        logAction('MANTENIMIENTO', 'ELIMINAR_RESPALDO_LOG', "Respaldo eliminado: {$filename}");
        return $this->jsonResponse(['success' => true, 'message' => 'Respaldo eliminado correctamente.']);
    }

    public function actionReadLog() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        // Soporte para ambos parámetros: 'path' (legacy) y 'file' (frontend actual)
        $rel = trim((string)($_GET['file'] ?? $_GET['path'] ?? ''));
        $limit = max(50, min(2000, (int)($_GET['limit'] ?? $_GET['lines'] ?? 500)));

        if (strpos($rel, 'logs/') === 0) {
            $rel = substr($rel, 5);
        }
        if ($rel === '' || $rel === '.' || $rel === '..' || basename(str_replace('\\', '/', $rel)) !== $rel) {
            return $this->jsonResponse(['success' => false, 'message' => 'Archivo no válido.']);
        }

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        $abs = $this->safePath($rel, $logDir);

        if (!is_file($abs)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El archivo no existe.']);
        }

        $lines = @file($abs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo leer el archivo.']);
        }

        $lines = array_slice($lines, -$limit);
        $size = (int)filesize($abs);

        return $this->jsonResponse([
            'success' => true,
            'data' => $lines,
            'lines' => $lines,
            'path' => 'logs/' . $rel,
            'file' => basename($abs),
            'size' => $size,
            'size_human' => $this->formatBytes((float)$size),
        ]);
    }

    private function parseMemoryLimit($limit) {
        $limit = trim((string)$limit);
        if ($limit === '' || $limit === '-1') return 0;
        $last = strtolower($limit[strlen($limit) - 1]);
        $value = (int)$limit;
        switch ($last) {
            case 'g': return $value * 1024 * 1024 * 1024;
            case 'm': return $value * 1024 * 1024;
            case 'k': return $value * 1024;
            default: return $value;
        }
    }

    public function actionReadLatestLog() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $limit = max(50, min(2000, (int)($_GET['limit'] ?? 500)));
        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            return $this->jsonResponse(['success' => true, 'data' => [], 'path' => null, 'message' => 'No hay directorio de logs']);
        }

        $items = array_diff(scandir($logDir), ['.', '..']);
        $latestFile = null;
        $latestTime = 0;

        foreach ($items as $item) {
            if ($item === 'monitor_history.json') continue;
            $full = $logDir . $item;
            if (is_file($full)) {
                $stat = stat($full);
                if ($stat['mtime'] > $latestTime) {
                    $latestTime = $stat['mtime'];
                    $latestFile = $item;
                }
            }
        }

        if (!$latestFile) {
            return $this->jsonResponse(['success' => true, 'data' => [], 'path' => null, 'message' => 'No hay archivos de log']);
        }

        $abs = $logDir . $latestFile;
        $lines = @file($abs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo leer el archivo.']);
        }

        $lines = array_slice($lines, -$limit);
        $size = (int)filesize($abs);

        return $this->jsonResponse([
            'success' => true,
            'data' => $lines,
            'path' => 'logs/' . $latestFile,
            'file' => $latestFile,
            'size' => $size,
            'size_human' => $this->formatBytes((float)$size),
        ]);
    }

    public function actionClearLog() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rel = trim((string)($input['path'] ?? ''));
        if ($rel === '') {
            return $this->jsonResponse(['success' => false, 'message' => 'Archivo no válido.'], 400);
        }

        try {
            $backup = $this->createLogBackup($rel, true);
            if ($backup['name'] === null) {
                logAction('MANTENIMIENTO', 'LIMPIAR_LOG', "El log {$backup['source']} ya estaba vacío.");
                return $this->jsonResponse(['success' => true, 'message' => 'El log ya estaba vacío; no fue necesario crear un respaldo.']);
            }

            logAction('MANTENIMIENTO', 'LIMPIAR_LOG', "Log {$backup['source']} limpiado. Respaldo: {$backup['name']}");
            return $this->jsonResponse([
                'success' => true,
                'message' => "Log limpiado. Respaldo creado: {$backup['name']}",
                'backup' => $backup['name'],
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionExportLog() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rel = trim((string)($_GET['path'] ?? ''));
        if ($rel === '') {
            return $this->jsonResponse(['success' => false, 'message' => 'Archivo no válido.']);
        }

        $relNorm = ltrim(str_replace('\\', '/', $rel), '/');
        if (strpos($relNorm, 'logs/') === 0) {
            $relNorm = substr($relNorm, 5);
        }

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        $abs = $this->safePath($relNorm, $logDir);

        if (!is_file($abs)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El archivo no existe.']);
        }

        $filename = basename($abs);
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        readfile($abs);
        exit;
    }

    public function actionClearAllLogs() {
        $input = $this->getRequestInput();
        $authError = $this->requireAdminPost($input);
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            return $this->jsonResponse(['success' => true, 'message' => 'No hay logs para limpiar.']);
        }

        $deleted = 0;
        $items = array_diff(scandir($logDir), ['.', '..']);
        foreach ($items as $item) {
            if ($item === 'monitor_history.json') continue;
            $full = $logDir . $item;
            if (is_file($full) && @unlink($full)) {
                $deleted++;
            }
        }

        return $this->jsonResponse(['success' => true, 'message' => "Se eliminaron $deleted archivos de log."]);
    }

    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max((float)$bytes, 0.0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

        // =====================================================================
    // GESTIÓN DE LICENCIAS
    // =====================================================================

    public function actionGetLicencia() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->query("SELECT * FROM table_licencias ORDER BY id DESC LIMIT 1");
            $licencia = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($licencia) {
                // Decodificar payload para enviar datos limpios al frontend
                $licencia['payload'] = json_decode($licencia['payload_json'], true);
            }

            return $this->jsonResponse(['success' => true, 'data' => $licencia]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

        public function actionSubirLicencia() {
        $input = $this->getRequestInput();
        
        // --- VALIDACIÓN DE SEGURIDAD (CSRF y Admin) ---
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Token CSRF inválido o expirado.'], 403);
        }

        if (!isset($_FILES['archivo_lic']) || $_FILES['archivo_lic']['error'] !== UPLOAD_ERR_OK) {
            return $this->jsonResponse(['success' => false, 'message' => 'Error al subir el archivo.'], 400);
        }

        $file = $_FILES['archivo_lic']['tmp_name'];
        
        try {
            $svc = new \App\Services\LicenseService();
            $payload = $svc->verifyLicenseFile($file);

            $db = $this->pdo();
            
            // 1. Validar Install ID (para renovaciones)
            if ($payload['tipo'] === 'RENOVACION') {
                $actual = $db->query("SELECT install_id FROM table_licencias WHERE tipo != 'TRIAL' ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if ($actual && $actual['install_id'] !== $payload['install_id']) {
                    throw new \RuntimeException("El archivo de licencia no pertenece a esta instalación.");
                }
            }

            // 2. VALIDACIÓN ANTIDUPLICADOS: Evitar reutilizar licencias viejas
            $stmtMax = $db->query("SELECT MAX(renewal_counter) FROM table_licencias");
            $maxCounter = (int)$stmtMax->fetchColumn();

            if ((int)$payload['renewal_counter'] <= $maxCounter) {
                throw new \RuntimeException("Esta licencia ya ha sido utilizada o es obsoleta. Genere una nueva licencia con el proveedor.");
            }

            // 3. Guardar en BD
            $db->beginTransaction();
            
            // Marcar anteriores como REEMPLAZADAS
            $db->exec("UPDATE table_licencias SET estado = 'REEMPLAZADA' WHERE estado = 'VIGENTE'");

            $json = json_decode(file_get_contents($file), true);
            $signature = $json['signature'];

            $stmt = $db->prepare("INSERT INTO table_licencias 
                (install_id, tipo, renewal_counter, payload_json, signature, fecha_inicio, fecha_vencimiento, estado, subida_por) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'VIGENTE', ?)");
            
            $stmt->execute([
                $payload['install_id'],
                            $payload['tipo'],
                $payload['renewal_counter'],
                json_encode($payload, JSON_UNESCAPED_UNICODE),
                $signature,
                $payload['fecha_inicio'],
                $payload['fecha_vencimiento'],
                $_SESSION['user_id'] ?? null
            ]);
            
            $db->commit();
            
            logAction('MANTENIMIENTO', 'LICENCIA_SUBIDA', 'Se ha instalado una nueva licencia: ' . $payload['tipo']);

            return $this->jsonResponse([
                'success' => true, 
                'message' => '✅ Licencia instalada correctamente. Vence: ' . $payload['fecha_vencimiento']
            ]);

        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            return $this->jsonResponse(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()], 400);
        }
    }
    public function actionGetTrialDays() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        try {
            $db = $this->pdo();
            $stmt = $db->prepare("SELECT valor FROM table_system_flags WHERE clave = 'setup_fecha_instalacion' LIMIT 1");
            $stmt->execute();
            $fechaInstalacion = $stmt->fetchColumn();

            if (!$fechaInstalacion) {
                return $this->jsonResponse(['success' => false, 'message' => 'Fecha de instalación no encontrada.']);
            }

            $fechaInst = new DateTime($fechaInstalacion);
            $fechaHoy = new DateTime(date('Y-m-d'));
            $diasTranscurridos = $fechaInst->diff($fechaHoy)->days;
            $diasRestantes = max(0, 30 - $diasTranscurridos);

            return $this->jsonResponse([
                'success' => true, 
                'dias_restantes' => $diasRestantes,
                'fecha_instalacion' => $fechaInstalacion
            ]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    public function actionGenerarCertificado() {
        // 1. Validar Admin (pero sin devolver JSON si falla, sino redirigir o mostrar error)
        if (!isset($_SESSION['user_role_id']) || (int)$_SESSION['user_role_id'] !== 1) {
            http_response_code(403);
            die("Acceso denegado. Debe ser administrador.");
        }

        try {
            $db = $this->pdo();
            $stmt = $db->query("SELECT * FROM table_licencias WHERE estado = 'VIGENTE' ORDER BY id DESC LIMIT 1");
            $licencia = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$licencia) {
                http_response_code(404);
                die("No hay ninguna licencia vigente para generar el certificado. Suba una licencia primero.");
            }

            $payload = json_decode($licencia['payload_json'], true);
            $signature = $licencia['signature'];

            // Cargar la vista con los datos
            $data = [
                'payload' => $payload,
                'signature' => $signature,
            ];

            require APPROOT . '/Views/licencia/certificado.php';
            exit;

        } catch (Throwable $e) {
            http_response_code(500);
            die("Error al generar el certificado: " . $e->getMessage());
        }
    }
}