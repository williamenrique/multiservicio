<?php
class ControllerEmpresa extends Controller {
    private $empresaModel;

    public function __construct() {
        AuthGuard::handle();
        RoleGuard::isAdmin();
        $this->empresaModel = $this->model('Empresa'); // Cargar el modelo de Empresa
    }

    public function index() {
        $config = $this->empresaModel->obtenerConfiguracion();
        $data = [
            'titulo' => 'Configuración de la Empresa',
            'config' => $config // Pasar los datos de configuración a la vista
        ];

        $this->view('empresa/index', $data);
    }

    /**
     * Guarda o actualiza la configuración de la empresa.
     */
    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Obtenemos la configuración actual para manejar el borrado del logo anterior
            $configActual = $this->empresaModel->obtenerConfiguracion();
            
            // Al usar FormData en el frontend, los datos llegan vía $_POST y $_FILES
            $input = $_POST;

            // Validación básica
            if (empty($input['name']) || empty($input['iva'])) {
                $this->jsonResponse(['success' => false, 'mensaje' => 'El nombre y el IVA son campos requeridos.'], 400);
                return;
            }

            // Procesar subida de Logo si se adjuntó un archivo
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = UPLOADS_DIR . DIRECTORY_SEPARATOR . 'logo' . DIRECTORY_SEPARATOR;
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                // 1. Borrar logo anterior si existe y no es el por defecto
                if (!empty($configActual->logo)) {
                    $oldPath = uploadFilePath((string)$configActual->logo);
                    if ($oldPath !== null) {
                        unlink($oldPath);
                    }
                }

                $fileExtension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                $newFileName = 'logo_empresa_' . time() . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;

                if (move_uploaded_file($_FILES['logo']['tmp_name'], $destPath)) {
                    // Guardamos la ruta relativa correcta (sin repetir public)
                    $input['logo'] = 'assets/uploads/logo/' . $newFileName;
                }
            }

            $pdo = Database::getInstance()->getConnection();
            $envPath = dirname(APPROOT) . DIRECTORY_SEPARATOR . '.env';
            $originalEnv = null;
            $transactionStarted = false;

            try {
                if (!$pdo->beginTransaction()) {
                    throw new RuntimeException('No se pudo iniciar la transacción de empresa.');
                }
                $transactionStarted = true;

                if (!$this->empresaModel->guardarConfiguracion($input)) {
                    throw new RuntimeException('No se pudo guardar la configuración de empresa en la base de datos.');
                }

                $companyName = mb_strtoupper($input['name'], 'UTF-8');
                $originalEnv = EnvFile::updateValues($envPath, ['SITENAME' => $companyName]);

                if (!$pdo->commit()) {
                    throw new RuntimeException('No se pudo confirmar la configuración de empresa.');
                }
                $transactionStarted = false;
                $originalEnv = null;

                $this->jsonResponse([
                    'success' => true,
                    'mensaje' => 'Configuración guardada correctamente',
                    'new_logo_url' => $input['logo'] ?? null
                ]);
            } catch (Throwable $e) {
                if ($transactionStarted && $pdo->inTransaction()) {
                    try {
                        $pdo->rollBack();
                    } catch (Throwable $rollbackError) {
                        error_log('No se pudo revertir la configuración de empresa: ' . $rollbackError->getMessage());
                    }
                }
                if (is_string($originalEnv)) {
                    try {
                        EnvFile::restoreContents($envPath, $originalEnv);
                    } catch (Throwable $restoreError) {
                        error_log('No se pudo restaurar .env al guardar la empresa: ' . $restoreError->getMessage());
                    }
                }
                error_log('Error al guardar la configuración de empresa: ' . $e->getMessage());
                $this->jsonResponse([
                    'success' => false,
                    'mensaje' => 'No se pudo guardar la configuración sincronizada de la empresa. Verifica los permisos del archivo .env e inténtalo nuevamente.'
                ], 500);
            }
        } else {
            $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
    }
}