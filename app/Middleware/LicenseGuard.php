<?php
declare(strict_types=1);

class LicenseGuard
{
    public static function check(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        
        // 1. LISTA BLANCA: Login, Mantenimiento, Auth, Setup, Catálogo Público
        if (
            strpos($uri, '/setup') !== false || 
            strpos($uri, '/auth') !== false ||         
            strpos($uri, '/login') !== false || 
            strpos($uri, '/mantenimiento') !== false || 
            strpos($uri, '/public') !== false 
        ) {
            return; 
        }

        // 2. Si es Admin, dejamos pasar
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

        // 4. Buscar la licencia VIGENTE
        $stmt = $pdo->query("SELECT * FROM table_licencias WHERE estado = 'VIGENTE' ORDER BY id DESC LIMIT 1");
        $licencia = $stmt->fetch();
        
        $hoy = date('Y-m-d');
        $bloquear = false;
        $mensajeBloqueo = '';

        if ($licencia) {
            // CASO A: Hay licencia, verificar fecha
            if ($licencia['fecha_vencimiento'] < $hoy) {
                $bloquear = true;
                $mensajeBloqueo = 'El servicio ha sido suspendido porque la licencia de uso ha expirado o no es válida. Contacte al proveedor para renovar.';
                $pdo->prepare("UPDATE table_licencias SET estado = 'VENCIDA' WHERE id = ?")->execute([$licencia['id']]);
            }
        } else {
            // CASO B: No hay licencia (Modo Trial) - Verificar 30 días
            $stmtFlag = $pdo->prepare("SELECT valor FROM table_system_flags WHERE clave = 'setup_fecha_instalacion' LIMIT 1");
            $stmtFlag->execute();
            $fechaInstalacion = $stmtFlag->fetchColumn();

            if ($fechaInstalacion) {
                $fechaInst = new DateTime($fechaInstalacion);
                $fechaHoy = new DateTime($hoy);
                $diferencia = $fechaInst->diff($fechaHoy)->days;

                if ($diferencia >= 30) {
                    $bloquear = true;
                    $mensajeBloqueo = 'El periodo de prueba de 30 días ha expirado. Contacte al proveedor para adquirir su licencia.';
                }
            }
        }

        // 5. Si hay que bloquear, mostrar la vista
        if ($bloquear) {
            // Activamos la bandera en la BD para que el sistema lo sepa
            $pdo->prepare("UPDATE table_config_sistema SET modo_suspendido_pago = 1 WHERE id = 1")->execute();
            
            $viewPath = APPROOT . '/Views/errors/mantenimiento.php';
            if (file_exists($viewPath)) {
                $config = ['mensaje_suspendido' => $mensajeBloqueo, 'modo_suspendido_pago' => 1];
                require $viewPath;
                exit;
            } else {
                die("<h1>Sistema Suspendido</h1><p>" . htmlspecialchars($mensajeBloqueo) . "</p>");
            }
        }
    }
}