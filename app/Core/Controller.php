<?php
/**
 * CLASE CONTROLADOR BASE
 * Todos los controladores del sistema extienden de esta clase.
 * Proporciona métodos para cargar modelos y renderizar vistas.
 */
class Controller {

    public function model($model) {
        $modelName = 'Model' . ucfirst($model);
        $path = APPROOT . '/Models/' . $modelName . '.php';

        if (!file_exists($path)) {
            $path = APPROOT . '/models/' . $modelName . '.php';
        }
        if (!file_exists($path)) {
            $modelLower = strtolower($modelName);
            $path = APPROOT . '/Models/' . $modelLower . '.php';
            if (!file_exists($path)) {
                $path = APPROOT . '/models/' . $modelLower . '.php';
            }
        }

        if (file_exists($path)) {
            require_once $path;
            return new $modelName(Database::getInstance());
        } else {
            throw new AppException("El modelo de datos '{$modelName}' no pudo ser cargado.", 500);
        }
    }

    public function view($view, $data = []) {
        if (session_status() !== PHP_SESSION_NONE && isset($_SESSION['user_id'])) {
            $data['user_role'] = $data['user_role'] ?? ($_SESSION['user_role'] ?? 'INVITADO');
            $data['user_role_id'] = $data['user_role_id'] ?? ($_SESSION['user_role_id'] ?? 0);
            $data['csrf_token'] = csrf_token(); // Genera token si no existe
        }

        if (function_exists('renderView')) {
            renderView($view, $data);
        } else {
            $viewPath = APPROOT . '/Views/' . $view . '.php';
            if (file_exists($viewPath)) {
                extract($data);

                $useLayout = (
                    strpos($view, 'auth/') === false &&
                    strpos($view, 'errores/') === false &&
                    strpos($view, 'public/') === false &&
                    strpos($view, 'setup/') === false &&
                    strpos($view, 'mantenimiento/') === false
                );

                if ($useLayout && !isset($company)) {
                    try {
                        $db = Database::getInstance();
                        $db->query("SELECT * FROM table_company_settings WHERE id = 1");
                        $company = $db->single();
                    } catch (Throwable $e) {
                        $company = (object) ['name' => 'TALLER'];
                    }
                }

                if ($useLayout && file_exists(APPROOT . '/Views/inc/header.php')) {
                    require_once APPROOT . '/Views/inc/header.php';
                }

                require_once $viewPath;

                if ($useLayout && file_exists(APPROOT . '/Views/inc/footer.php')) {
                    require_once APPROOT . '/Views/inc/footer.php';
                }
            } else {
                throw new AppException("La vista '{$view}' no existe.", 404);
            }
        }
    }

    public function jsonResponse($data, $statusCode = 200) {
            header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }
}