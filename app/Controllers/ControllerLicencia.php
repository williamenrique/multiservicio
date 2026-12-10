<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\LicenseService;

class ControllerLicencia extends Controller
{
    public function index(): void
    {
        // Asumiendo que ya tienes un sistema de auth que verifica que sea Admin
        // $this->requireAdmin(); 

        $db = Database::connection();
        $licencia = $db->query("SELECT * FROM table_licencias ORDER BY id DESC LIMIT 1")->fetch();

        $this->view('licencia.index', [
            'licencia' => $licencia,
            'mensaje'  => $_SESSION['flash_licencia'] ?? null
        ]);
        unset($_SESSION['flash_licencia']);
    }

    public function subir(): void
    {
        // $this->requireAdmin();

        if (!isset($_FILES['archivo_lic']) || $_FILES['archivo_lic']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['flash_licencia'] = "Error al subir el archivo.";
            $this->redirect('/admin/licencia');
            return;
        }

        $file = $_FILES['archivo_lic']['tmp_name'];
        
        try {
            $svc = new LicenseService();
            $payload = $svc->verifyLicenseFile($file);

            // Validaciones de negocio
            $db = Database::connection();
            
            // 1. ¿Es una renovación? Verificar que el install_id coincida con el de la BD (si ya hay una activación)
            if ($payload['type'] === 'RENOVACION') {
                $actual = $db->query("SELECT install_id FROM table_licencias WHERE tipo != 'TRIAL' ORDER BY id ASC LIMIT 1")->fetch();
                if ($actual && $actual['install_id'] !== $payload['install_id']) {
                    throw new \RuntimeException("El archivo de licencia no pertenece a esta instalación (Install ID incorrecto).");
                }
            }

            // 2. Guardar en BD
            $db->beginTransaction();
            
            // Marcar anteriores como REEMPLAZADAS
            $db->exec("UPDATE table_licencias SET estado = 'REEMPLAZADA' WHERE estado = 'VIGENTE'");

            // Leer firma del archivo
            $json = json_decode(file_get_contents($file), true);
            $signature = $json['signature'];

            $stmt = $db->prepare("INSERT INTO table_licencias 
                (install_id, tipo, renewal_counter, payload_json, signature, fecha_inicio, fecha_vencimiento, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'VIGENTE')");
            
            $stmt->execute([
                $payload['install_id'],
                $payload['type'],
                $payload['renewal_counter'],
                json_encode($payload, JSON_UNESCAPED_UNICODE),
                $signature,
                $payload['fecha_inicio'],
                $payload['fecha_vencimiento']
            ]);
            
            $db->commit();
            $_SESSION['flash_licencia'] = "✅ Licencia instalada correctamente. Vence: " . $payload['fecha_vencimiento'];

        } catch (\Throwable $e) {
            $_SESSION['flash_licencia'] = "❌ Error: " . $e->getMessage();
        }

        $this->redirect('/admin/licencia');
    }
}