<?php
/**
 * Controlador de Mantenimiento / Suspendido
 * Panel administrativo independiente (sin sidebar ni navbar) para controlar
 * la disponibilidad del sistema, excluir al usuario logueado en la PC actual
 * y gestionar herramientas de sistema (explorador de archivos, BD y tablas protegidas).
 */
class ControllerMantenimiento extends Controller {
    private $db;
    private $isAdmin = false;

    // Directorios y elementos protegidos (no se pueden borrar/renombrar)
    private const PROTECTED_DIRS = ['app', 'vendor', 'sql'];
    // Elementos sueltos protegidos: solo se protege el elemento exacto.
    private const PROTECTED_ITEMS = [
        'accion.php',
        'composer.json',
        'composer.lock',
        '.htaccess',
    ];
    // Tablas que NUNCA se pueden eliminar desde el panel.
    private const PROTECTED_TABLES = [
        'table_roles',
        'table_staff',
        'table_usuarios',
        'table_config_sistema',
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

        $data = [
            'titulo' => 'Panel de Mantenimiento / Suspendido',
            'config' => $config,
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
        return $this->jsonResponse(['success' => true, 'data' => $config]);
    }

    private function getRequestInput(): array {
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        return is_array($_POST) ? $_POST : [];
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

    // =====================================================================
    // HERRAMIENTAS DE SISTEMA: Explorador de Archivos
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

    public function actionDeleteFile() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        try {
            $input = $this->getRequestInput();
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
                return $this->jsonResponse(['success' => true, 'message' => 'Archivo eliminado correctamente.']);
            }
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el archivo.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionDeleteDirectory() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        try {
            $input = $this->getRequestInput();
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
                return $this->jsonResponse(['success' => true, 'message' => 'Carpeta eliminada correctamente.']);
            }
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar la carpeta.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function actionRename() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        try {
            $input = $this->getRequestInput();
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
                return $this->jsonResponse(['success' => true, 'message' => 'Renombrado correctamente.']);
            }
            return $this->jsonResponse(['success' => false, 'message' => 'No se pudo renombrar.']);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    // =====================================================================
    // HERRAMIENTAS DE SISTEMA: Base de Datos y Estado de Tablas Protegidas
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
                    // Si falla lectura de métricas, mantener valores base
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

    public function actionDeleteTables() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        $input = $this->getRequestInput();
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
        return $this->jsonResponse(['success' => true, 'message' => $msg]);
    }

    public function actionExportTables() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        $input = $this->getRequestInput();
        $rawTables = $input['tables'] ?? [];
        $tables = is_array($rawTables) ? $rawTables : json_decode((string)$rawTables, true);

        if (!is_array($tables) || count($tables) === 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Selecciona al menos una tabla.']);
        }

        $withData = isset($input['withData']) && ($input['withData'] == '1' || $input['withData'] === true || (int)$input['withData'] === 1);
        $pdo = $this->pdo();
        $dbName = defined('DB_NAME') ? DB_NAME : 'database';

        $sql = "-- Backup generado por Panel de Mantenimiento\n";
        $sql .= "-- Fecha: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- Base: " . $dbName . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='';\n\n";

        foreach ($tables as $tbl) {
            if (!is_string($tbl) || !preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;

            $createStmt = $pdo->query("SHOW CREATE TABLE `$tbl`");
            $create = $createStmt ? $createStmt->fetch(PDO::FETCH_ASSOC) : null;
            if (!$create || empty($create['Create Table'])) continue;

            $sql .= "-- Estructura de `$tbl`\n";
            $sql .= "DROP TABLE IF EXISTS `$tbl`;\n";
            $sql .= $create['Create Table'] . ";\n\n";

            if ($withData) {
                $rowsStmt = $pdo->query("SELECT * FROM `$tbl`");
                $rows = $rowsStmt ? $rowsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
                if (count($rows) > 0) {
                    $sql .= "-- Datos de `$tbl`\n";
                    $cols = array_keys($rows[0]);
                    $colList = '`' . implode('`,`', $cols) . '`';
                    foreach ($rows as $row) {
                        $vals = [];
                        foreach ($row as $v) {
                            if (is_null($v)) {
                                $vals[] = 'NULL';
                            } else {
                                $vals[] = $pdo->quote((string)$v);
                            }
                        }
                        $sql .= "INSERT INTO `$tbl` ($colList) VALUES (" . implode(',', $vals) . ");\n";
                    }
                    $sql .= "\n";
                }
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'backup_' . $dbName . '_' . ($withData ? 'datos' : 'estructura') . '_' . date('Y-m-d_H-i-s') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }

    private function requireAdmin(): ?array {
        if (!$this->isAdmin) {
            return ['success' => false, 'error' => 'Acceso denegado: Se requiere rol de administrador', 'code' => 403];
        }
        return null;
    }

    public function toggleMantenimiento() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
        }

        $input = $this->getRequestInput();
        $activar = isset($input['activar']) ? ((int)$input['activar'] === 1 ? 1 : 0) : 0;
        $mensaje = trim($input['mensaje'] ?? '');

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userId = (int)$_SESSION['user_id'];

        $ipExcluir = $activar === 1 ? $ip : null;
        $userExcluir = $activar === 1 ? $userId : null;

        if ($activar === 1) {
            $_SESSION['maintenance_bypass'] = true;
        } else {
            unset($_SESSION['maintenance_bypass']);
        }

        $this->db->query("UPDATE table_config_sistema SET
            modo_mantenimiento = :modo,
            mensaje_mantenimiento = :mensaje,
            ip_excluida_mantenimiento = :ip,
            usuario_excluido_mantenimiento = :user_excluido,
            actualizado_por = :actualizado_por,
            actualizado_en = NOW()
            WHERE id = 1");

        $this->db->bind(':modo', $activar, PDO::PARAM_INT);
        $this->db->bind(':mensaje', $mensaje ?: 'El sistema está en mantenimiento. Por favor intente más tarde.');
        $this->db->bind(':ip', $ipExcluir);
        $this->db->bind(':user_excluido', $userExcluir, is_null($userExcluir) ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $this->db->bind(':actualizado_por', $userId, PDO::PARAM_INT);

        $result = $this->db->execute();

        if ($result) {
            $msg = $activar === 1
                ? 'Modo Mantenimiento ACTIVADO. Solo tu sesión en este equipo tiene acceso para pruebas.'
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

    public function toggleSuspendido() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
        }

        $input = $this->getRequestInput();
        $activar = isset($input['activar']) ? ((int)$input['activar'] === 1 ? 1 : 0) : 0;
        $mensaje = trim($input['mensaje'] ?? '');

        $this->db->query("UPDATE table_config_sistema SET
            modo_suspendido_pago = :modo,
            mensaje_suspendido = :mensaje,
            actualizado_por = :user,
            actualizado_en = NOW()
            WHERE id = 1");

        $this->db->bind(':modo', $activar, PDO::PARAM_INT);
        $this->db->bind(':mensaje', $mensaje ?: 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.');
        $this->db->bind(':user', (int)$_SESSION['user_id'], PDO::PARAM_INT);

        $result = $this->db->execute();

        if ($result) {
            $msg = $activar === 1 ? 'Modo Suspendido por Pago ACTIVADO.' : 'Modo Suspendido por Pago DESACTIVADO.';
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
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
        }

        $input = $this->getRequestInput();
        $tipo = $input['tipo'] ?? '';
        $mensaje = trim($input['mensaje'] ?? '');

        if (!in_array($tipo, ['mantenimiento', 'suspendido'], true)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Tipo inválido'], 400);
        }

        $campo = $tipo === 'mantenimiento' ? 'mensaje_mantenimiento' : 'mensaje_suspendido';

        $this->db->query("UPDATE table_config_sistema SET {$campo} = :msg, actualizado_en = NOW() WHERE id = 1");
        $this->db->bind(':msg', $mensaje);
        $result = $this->db->execute();

        if ($result) {
            return $this->jsonResponse(['success' => true, 'message' => 'Mensaje actualizado']);
        }

        return $this->jsonResponse(['success' => false, 'error' => 'Error al actualizar'], 500);
    }

    private function obtenerConfig(): array {
        $this->db->query("SELECT * FROM table_config_sistema WHERE id = 1 LIMIT 1");
        $config = $this->db->single();

        if (!$config) {
            $this->db->query("INSERT IGNORE INTO table_config_sistema (id, modo_mantenimiento, mensaje_mantenimiento, modo_suspendido_pago, mensaje_suspendido) VALUES (1, 0, 'El sistema está en mantenimiento. Por favor intente más tarde.', 0, 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.')");
            $this->db->execute();
            $this->db->query("SELECT * FROM table_config_sistema WHERE id = 1 LIMIT 1");
            $config = $this->db->single();
        }

        return [
            'modo_mantenimiento' => (int)($config->modo_mantenimiento ?? 0),
            'mensaje_mantenimiento' => $config->mensaje_mantenimiento ?? 'El sistema está en mantenimiento. Por favor intente más tarde.',
            'modo_suspendido_pago' => (int)($config->modo_suspendido_pago ?? 0),
            'mensaje_suspendido' => $config->mensaje_suspendido ?? 'El servicio ha sido suspendido por falta de pago. Contacte al administrador.',
            'ip_excluida_mantenimiento' => $config->ip_excluida_mantenimiento ?? null,
            'usuario_excluido_mantenimiento' => $config->usuario_excluido_mantenimiento ?? null,
        ];
    }

    private function safePath($rel, $root) {
        $rel = str_replace('\\', '/', $rel);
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
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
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
            $result[] = ['type' => 'file', 'name' => $name, 'path' => $rel, 'protected' => $this->isProtected($rel)];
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
    // HERRAMIENTAS DE SISTEMA: Gestión de Logs
    // =====================================================================

    public function actionListLogs() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            return $this->jsonResponse(['success' => true, 'data' => []]);
        }

        $files = [];
        $items = array_diff(scandir($logDir), ['.', '..']);
        foreach ($items as $item) {
            $full = $logDir . $item;
            if (is_file($full)) {
                $stat = stat($full);
                $files[] = [
                    'name' => $item,
                    'size' => $stat['size'],
                    'size_human' => $this->formatBytes($stat['size']),
                    'modified' => date('Y-m-d H:i:s', $stat['mtime']),
                    'path' => 'logs/' . $item
                ];
            }
        }
        // Ordenar por fecha descendente
        usort($files, fn($a, $b) => strtotime($b['modified']) - strtotime($a['modified']));
        
        return $this->jsonResponse(['success' => true, 'data' => $files]);
    }

    public function actionReadLog() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rel = $_GET['path'] ?? '';
        if ($rel === '' || strpos($rel, 'logs/') !== 0) {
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

        // Devolver las últimas 500 líneas
        $lines = array_slice($lines, -500);
        
        return $this->jsonResponse(['success' => true, 'data' => $lines]);
    }

    public function actionClearLog() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        $rel = $_POST['path'] ?? '';
        if ($rel === '' || strpos($rel, 'logs/') !== 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Archivo no válido.']);
        }

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        $abs = $this->safePath($rel, $logDir);
        
        if (!is_file($abs)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El archivo no existe.']);
        }

        if (@file_put_contents($abs, '')) {
            return $this->jsonResponse(['success' => true, 'message' => 'Log limpiado correctamente.']);
        }
        return $this->jsonResponse(['success' => false, 'message' => 'No se pudo limpiar el log.']);
    }

    public function actionExportLog() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        $rel = $_GET['path'] ?? '';
        if ($rel === '' || strpos($rel, 'logs/') !== 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Archivo no válido.']);
        }

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        $abs = $this->safePath($rel, $logDir);
        
        if (!is_file($abs)) {
            return $this->jsonResponse(['success' => false, 'message' => 'El archivo no existe.']);
        }

        $filename = basename($abs);
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        readfile($abs);
        exit;
    }

    public function actionClearAllLogs() {
        $authError = $this->requireAdmin();
        if ($authError) return $this->jsonResponse($authError, $authError['code'] ?? 403);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }

        $logDir = dirname(APPROOT) . '/assets/uploads/logs/';
        if (!is_dir($logDir)) {
            return $this->jsonResponse(['success' => true, 'message' => 'No hay logs para limpiar.']);
        }

        $deleted = 0;
        $items = array_diff(scandir($logDir), ['.', '..']);
        foreach ($items as $item) {
            $full = $logDir . $item;
            if (is_file($full) && @unlink($full)) {
                $deleted++;
            }
        }

        return $this->jsonResponse(['success' => true, 'message' => "Se eliminaron $deleted archivos de log."]);
    }

    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}