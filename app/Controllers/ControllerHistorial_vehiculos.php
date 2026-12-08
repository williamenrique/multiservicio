<?php
/**
 * Controlador de Historial de Vehículos
 * Muestra el historial completo de trabajos por vehículo (placa)
 * Incluye: Órdenes de Servicio, Facturación, Presupuestos, Garantías, Devoluciones
 */
class ControllerHistorial_vehiculos extends Controller {
    private $historialModel;

    public function __construct() {
        AuthGuard::handle();
        $this->historialModel = $this->model('HistorialVehiculos');
    }

    /**
     * Vista principal del historial de vehículos
     */
    public function index() {
        $data = [
            'titulo'    => 'Historial de Vehículos',
            'user_role' => $_SESSION['user_role'] ?? ''
        ];
        $this->view('historial_vehiculos/index', $data);
    }

    /**
     * API: Listar vehículos únicos con sus trabajos y estadísticas globales
     */
    public function listar() {
        $input = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $input = $decoded;
            } else {
                $input = $_POST;
            }
        } else {
            $input = $_GET;
        }

        $search     = trim((string)($input['q'] ?? $input['search'] ?? ''));
        $search     = $search !== '' ? $search : null;
        $tipoFiltro = trim((string)($input['tipo_filtro'] ?? ''));
        $tipoFiltro = $tipoFiltro !== '' ? $tipoFiltro : null;

        $limit  = isset($input['limit']) ? max(1, min(100, (int)$input['limit'])) : 20;
        $page   = isset($input['page']) ? max(1, (int)$input['page']) : 1;
        $offset = isset($input['offset']) ? max(0, (int)$input['offset']) : (($page - 1) * $limit);

        try {
            $vehiculos = $this->historialModel->listarVehiculos($limit, $offset, $search, $tipoFiltro);
            $total     = $this->historialModel->contarVehiculos($search, $tipoFiltro);
            $stats     = $this->historialModel->obtenerEstadisticasGlobales($search, $tipoFiltro);

            return $this->jsonResponse([
                'success' => true,
                'data'    => $vehiculos ?: [],
                'total'   => $total,
                'stats'   => $stats
            ]);
        } catch (Throwable $e) {
            error_log('Error en HistorialVehiculos@listar: ' . $e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'mensaje' => 'Error al consultar el historial de vehículos'
            ], 500);
        }
    }

    /**
     * API: Obtener historial completo de un vehículo por placa
     */
    public function obtener($placa = '') {
        $placa = urldecode((string)$placa);
        if (trim($placa) === '') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Placa no especificada'], 400);
        }

        try {
            $historial = $this->historialModel->obtenerHistorialPorPlaca($placa);

            if (!$historial) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Vehículo no encontrado'], 404);
            }

            return $this->jsonResponse(['success' => true, 'data' => $historial]);
        } catch (Throwable $e) {
            error_log('Error en HistorialVehiculos@obtener: ' . $e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'mensaje' => 'Error interno al cargar el expediente del vehículo'
            ], 500);
        }
    }

    /**
     * API: Buscar vehículos por término (para autocompletado)
     */
    public function buscar() {
        $term  = trim((string)($_GET['q'] ?? ''));
        $limit = isset($_GET['limit']) ? max(1, min(50, (int)$_GET['limit'])) : 15;

        if (mb_strlen($term) < 2) {
            return $this->jsonResponse(['success' => true, 'data' => []]);
        }

        try {
            $vehiculos = $this->historialModel->buscarVehiculos($term, $limit);
            return $this->jsonResponse(['success' => true, 'data' => $vehiculos ?: []]);
        } catch (Throwable $e) {
            error_log('Error en HistorialVehiculos@buscar: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => []], 500);
        }
    }
}