<?php
declare(strict_types=1);

class LicenseGuard
{
    public static function check(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        
        // 1. Permitir acceso al Setup, Login, Catálogo, y al Panel de Mantenimiento
        // (Para que el admin pueda subir la licencia y arreglar el sistema)
        if (
            strpos($uri, '/setup') !== false || 
            strpos($uri, '/login') !== false || 
            strpos($uri, '/mantenimiento') !== false || 
            strpos($uri, '/auth') !== false ||
            strpos($uri, '/public') !== false 
        ) {
            return;
        }

        // 2. Si eres el Admin, permíteme arreglar las cosas
        if (isset($_SESSION['user_role_id']) && (int)$_SESSION['user_role_id'] === 1) {
            return; 
        }

        // 3. Conectar a BD
        $db = Database::getInstance();
        if (is_object($db) && method_exists($db, 'getConnection')) {
            $pdo = $db->getConnection();
        } else {
            $pdo = $db;
        }

        // 4. Buscar la licencia
        $stmt = $pdo->query("SELECT * FROM table_licencias WHERE estado = 'VIGENTE' ORDER BY id DESC LIMIT 1");
        $licencia = $stmt->fetch();
        
        $hoy = date('Y-m-d');
        $vencida = false;

        if (!$licencia) {
            $vencida = true; 
        } else {
            if ($licencia['fecha_vencimiento'] < $hoy) {
                $vencida = true;
                $pdo->prepare("UPDATE table_licencias SET estado = 'VENCIDA' WHERE id = ?")->execute([$licencia['id']]);
            }
        }

        // 5. Si está vencida y NO es el panel de mantenimiento ni el admin
        if ($vencida) {
            // Activamos la bandera en la BD para que el sistema lo sepa
            $pdo->prepare("UPDATE table_config_sistema SET modo_suspendido_pago = 1 WHERE id = 1")->execute();
            
            // Renderizar la vista de bloqueo directamente (igual que tu MaintenanceGuard original)
            // Asumiendo que la vista de mantenimiento espera una variable $data o similar
            $mensaje = 'El servicio ha sido suspendido porque la licencia de uso ha expirado o no es válida. Contacte al proveedor para renovar.';
            
            // Intentar cargar la vista del sistema
            $viewPath = APPROOT . '/Views/errors/mantenimiento.php';
            if (file_exists($viewPath)) {
                // Pasamos algunas variables para que la vista no falle
                $config = ['mensaje_suspendido' => $mensaje, 'modo_suspendido_pago' => 1];
                require $viewPath;
                exit;
            } else {
                // Fallback si no encuentra la vista
                die("<h1>Licencia Vencida</h1><p>" . htmlspecialchars($mensaje) . "</p>");
            }
        }
    }
}