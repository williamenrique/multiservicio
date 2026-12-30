<?php
/**
 * Controlador de Órdenes de Servicio v4.2
 * Maneja: creación, repuestos, mano de obra, aprobación cliente, adjuntos, cotizaciones adicionales, EDICIÓN COMPLETA
 * 
 * v4.2 (2026-12-16):
 *   • Validación estricta: facturar SOLO si estado_aprobacion = APROBADA o NO_REQUERIDA
 *   • Editar orden completa: resetea a PENDIENTE, requiere nueva aprobación
 *   • Reenviar cotización: marca como NUEVA_COTIZACION en email
 *   • Cambio de estado RECIBIDO→DIAGNOSTICANDO valida aprobación previa
 *   • Email con desglose completo: repuestos + mano de obra + totales
 */
if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}
class ControllerOrden extends Controller {
    private $ordenModel;
    private $emailModel;
    private $empresaModel;
    private $facturacionModel;
    protected $db;

    private $empresaIva;
    
    public function __construct() {
        $publicActions = ['aprobarOrdenCliente', 'aprobarCotizacionCliente'];
        $currentAction = $_GET['url'] ?? '';
        $isPublic = false;
        foreach ($publicActions as $action) {
            if (stripos($currentAction, $action) !== false) { $isPublic = true; break; }
        }
        if (!$isPublic) { AuthGuard::handle(); }
        $this->db = new Database();
        $this->ordenModel = $this->model('Orden');
        $this->emailModel = $this->model('Email');
        $this->empresaModel = $this->model('Empresa');
        $this->facturacionModel = $this->model('Facturacion');
        // El IvaHelper ya se cargó al inicio del archivo con dirname(__DIR__).
        // No usar require_once APP_ROOT aquí (APP_ROOT no existe en config.php).
        $this->empresaIva = IvaHelper::getRate();
    }

    /**
     * Verifica el token CSRF desde header X-CSRF-TOKEN, body JSON, o POST.
     * v4.2-fix2: logging detallado de comparación para diagnóstico.
     */
    private function verifyCsrfToken(array $input = []): bool {
        $sessionToken = trim((string)($_SESSION['csrf_token'] ?? ''));
        if ($sessionToken === '') return false;
        $headerToken = trim((string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        $bodyToken   = trim((string)($input['csrf_token'] ?? ($_POST['csrf_token'] ?? '')));
        $provided    = $headerToken !== '' ? $headerToken : $bodyToken;
        $provided = preg_replace('/^["\']+|["\']+$/', '', $provided);
        return $provided !== '' && hash_equals($sessionToken, $provided);
    }

    /**
     * Obtiene el input del request (JSON o POST)
     */
    private function getRequestInput(): array {
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        return is_array($_POST) ? $_POST : [];
    }

    // =========================================================================
    // LISTADO Y VISTAS PRINCIPALES
    // =========================================================================

    public function index() {
        $reportModel = $this->model('Reportes');
        $data = [
            'titulo' => 'Taller - Órdenes Activas',
            'usuario_actual' => $_SESSION['user_nombre'],
            'user_role' => $_SESSION['user_role'],
            'user_staff_id' => $_SESSION['user_staff_id'] ?? null,
            'staff' => $reportModel->obtenerStaffSimple(),
            'resumen' => $this->ordenModel->obtenerResumenTaller()
        ];
        $this->view('taller/index', $data);
    }

    public function nueva() {
        $reportModel = $this->model('Reportes');
        $data = [
            'titulo' => 'Nueva Orden de Servicio',
            'staff' => $reportModel->obtenerStaffSimple(),
            'user_role' => $_SESSION['user_role'],
            'user_staff_id' => $_SESSION['user_staff_id'] ?? null
        ];
        $this->view('taller/nueva_orden', $data);
    }

    public function detalle($id) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($id);
        if (!$orden) {
            $this->redirect('/taller');
            return;
        }

        $reportModel = $this->model('Reportes');
        $data = [
            'titulo' => 'Detalle Orden #' . $id,
            'orden' => $orden,
            'user_role' => $_SESSION['user_role'],
            'user_staff_id' => $_SESSION['user_staff_id'] ?? null,
            'staff' => $reportModel->obtenerStaffSimple(),
            'empresa' => $this->empresaModel->obtenerConfiguracion()
        ];
        $this->view('taller/detalle_orden', $data);
    }

    public function cerradas() {
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? null;

        $ordenes = $this->ordenModel->obtenerOrdenesCerradas($limit, $offset, $search);
        $total = $this->ordenModel->contarCerradas($search);
        $totalPages = ceil($total / $limit);

        $data = [
            'titulo' => 'Historial de Órdenes Cerradas',
            'ordenes' => $ordenes,
            'pagination' => [
                'current' => $page,
                'total' => $totalPages,
                'totalRecords' => $total,
                'search' => $search
            ],
            'user_role' => $_SESSION['user_role']
        ];
        $this->view('taller/cerradas', $data);
    }

    // =========================================================================
    // GUARDAR ORDEN (CREACIÓN COMPLETA)
    // =========================================================================

    public function guardarOrden() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
    }

    // Leer input UNA sola vez (php://input no se puede leer dos veces)
    $input = $this->getRequestInput();

    // Verificar CSRF pasando el input ya leído
    if (!$this->verifyCsrfToken($input)) {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return $this->jsonResponse([
            'success' => false,
            'error' => 'CSRF inválido.',
            'debug' => [
                'session_token_present' => !empty($sessionToken),
                'header_present' => !empty($headerToken),
                'session_len' => strlen($sessionToken),
                'header_len' => strlen($headerToken),
                'session_hash12' => substr(hash('sha256', $sessionToken), 0, 12),
                'header_hash12' => substr(hash('sha256', $headerToken), 0, 12),
                'session_preview' => substr($sessionToken, 0, 6) . '...' . substr($sessionToken, -6),
                'header_preview' => substr($headerToken, 0, 6) . '...' . substr($headerToken, -6),
            ]
        ], 403);
    }

    try {
        if (!$input) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos inválidos'], 400);
        }

        $required = ['placa', 'cliente_id', 'marca', 'modelo', 'nivel_combustible'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => "Campo requerido: $field"], 400);
            }
        }

        if (!isset($input['kilometraje']) || trim((string)$input['kilometraje']) === '') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Campo requerido: kilometraje'], 400);
        }
        $kmLimpio = preg_replace('/[^0-9]/', '', (string)$input['kilometraje']);
        if ($kmLimpio === '' || (float)$input['kilometraje'] < 0) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'El kilometraje debe ser un número entero mayor o igual a 0'], 400);
        }
        $input['kilometraje'] = $kmLimpio;

        $this->verificarOCrearVehiculo($input);

        $ordenData = [
            'cliente_id' => $input['cliente_id'],
            'placa' => $input['placa'],
            'mecanico_id' => !empty($input['mecanico_id']) ? $input['mecanico_id'] : null,
            'kilometraje' => $input['kilometraje'],
            'nivel_combustible' => $input['nivel_combustible'],
            'observaciones_entrada' => $input['observaciones_entrada'] ?? '',
            'fecha_entrega' => $input['fecha_entrega'] ?? null,
            'marca' => $input['marca'],
            'modelo' => $input['modelo'],
            'anio' => $input['anio'] ?? null,
            'color' => $input['color'] ?? null,
            'es_ajustable' => isset($input['es_ajustable']) ? (int)$input['es_ajustable'] : 1,
            'estado_aprobacion' => 'NO_REQUERIDA',
            'total_repuestos' => 0,
            'total_mano_obra' => 0,
            'total_general' => 0,
            'iva_activo' => isset($input['iva_activo']) ? (int)$input['iva_activo'] : 0,
            'tasa_iva'   => $this->empresaIva,
        ];

        if (!empty($input['items']) && is_array($input['items'])) {
            $totales = $this->calcularTotalesItems($input['items']);
            $ordenData['subtotal_base'] = $totales['subtotal_base'];
            $ordenData['iva_monto'] = $totales['total_iva'];
            $ordenData['total_repuestos'] = $totales['total_repuestos'];
            $ordenData['total_mano_obra'] = $totales['total_mano_obra'];
            $ordenData['total_general'] = $totales['total_general'];
            $ordenData['iva_activo'] = $totales['total_iva'] > 0 ? 1 : 0;
            if ($totales['total_repuestos'] > 0 || $totales['total_mano_obra'] > 0) {
                $ordenData['estado_aprobacion'] = 'PENDIENTE';
            }
        }

        $this->db->beginTransaction();

        $ordenId = $this->ordenModel->crear($ordenData);
        if (!$ordenId) {
            throw new Exception('Error al crear la orden de servicio');
        }

        if (!empty($input['checklist']) && is_array($input['checklist'])) {
            $this->ordenModel->guardarChecklist($ordenId, $input['checklist']);
        }
        if (!empty($input['servicios']) && is_array($input['servicios'])) {
            $this->ordenModel->guardarServicios($ordenId, $input['servicios']);
        }
        if (!empty($input['items']) && is_array($input['items'])) {
            $this->ordenModel->guardarRepuestos($ordenId, $input['items'], true, (int)($ordenData['iva_activo'] ?? 0));
        }
        if (!empty($input['presupuesto_activo_id'])) {
            $this->manejarPresupuestoAnexado($ordenId, $input['presupuesto_activo_id'], $input['items'] ?? []);
        }

        $this->db->commit();

        if ($ordenData['estado_aprobacion'] === 'PENDIENTE') {
            $this->enviarSolicitudAprobacion($ordenId);
        } else {
            $this->enviarEmailOrdenCreada($ordenId);
        }

        logAction('TALLER', 'CREATE_OS', "Orden #{$ordenId} creada para placa {$input['placa']}");

        return $this->jsonResponse([
            'success' => true,
            'mensaje' => 'Orden de servicio creada correctamente',
            'orden_id' => $ordenId,
            'requiere_aprobacion' => $ordenData['estado_aprobacion'] === 'PENDIENTE'
        ]);

        } catch (Exception $e) {
            if ($this->db->getConnection()->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Error guardarOrden: " . $e->getMessage());
            $msg = $e->getMessage();
            $esValidacion = (stripos($msg, 'stock') !== false || stripos($msg, 'cantidad') !== false);
            return $this->jsonResponse(['success' => false, 'mensaje' => $msg, 'error' => $msg], $esValidacion ? 400 : 500);
        }
    }

    // =========================================================================
    // GESTIÓN DE REPUESTOS/ITEMS
    // =========================================================================

    public function buscarRepuestos() {
        $term = $_GET['term'] ?? '';
        $items = $this->facturacionModel->buscarItems($term, null);
        foreach ($items as &$item) {
            $item->tipo_item = 'REPUESTO';
            $item->condicion_item = $item->condicion ?? 'NUEVO';
            if (!isset($item->precio_final)) $item->precio_final = $item->precio ?? 0;
            if (!isset($item->en_oferta_vigente)) $item->en_oferta_vigente = ($item->oferta_activa && $item->oferta_porcentaje > 0) ? 1 : 0;
        }
        return $this->jsonResponse(['success' => true, 'data' => $items]);
    }

    public function agregarRepuesto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $ordenId = (int)($input['orden_id'] ?? 0);
            $item = $input['item'] ?? null;
            if (!$ordenId || !$item) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleOrden($ordenId);
            if (!$orden || $orden->estado === 'ENTREGADO') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no válida para agregar items'], 400);
            }
            $this->db->query("SELECT COALESCE(MAX(orden_visual), 0) as max_orden FROM table_orden_repuestos WHERE orden_id = :oid");
            $this->db->bind(':oid', $ordenId);
            $result = $this->db->single();
            $item['orden_visual'] = ($result->max_orden ?? 0) + 1;
            $this->ordenModel->guardarRepuestos($ordenId, [$item], false);
            $totales = $this->ordenModel->obtenerTotales($ordenId);
            // Sincronizar facturación si existe borrador
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Repuesto agregado', 'totales' => $totales]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function eliminarRepuesto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $itemId = (int)($input['item_id'] ?? 0);
            if (!$itemId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de item requerido'], 400);
            }
            $this->db->query("SELECT orden_id FROM table_orden_repuestos WHERE id = :id");
            $this->db->bind(':id', $itemId);
            $item = $this->db->single();
            if (!$item) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Item no encontrado'], 404);
            }
            $ordenId = $item->orden_id;
            $this->ordenModel->eliminarRepuesto($itemId);
            $totales = $this->ordenModel->obtenerTotales($ordenId);
            // Sincronizar facturación si existe borrador
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Repuesto eliminado', 'totales' => $totales]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function obtenerRepuestosOrden($ordenId) {
        try {
            $repuestos = $this->ordenModel->obtenerRepuestos($ordenId);
            $totales = $this->ordenModel->obtenerTotales($ordenId);
            return $this->jsonResponse(['success' => true, 'data' => $repuestos, 'totales' => $totales]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerTotales($ordenId = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        try {
            if (!$ordenId) { $ordenId = $_GET['orden_id'] ?? null; }
            if (!$ordenId) { return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400); }
            $totales = $this->ordenModel->obtenerTotales($ordenId);
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            $totalAdicionales = 0;
            if (!empty($orden->cotizaciones_adicionales)) {
                foreach ($orden->cotizaciones_adicionales as $ca) {
                    if ($ca->estado === 'APROBADA') $totalAdicionales += (float)$ca->total_adicional;
                }
            }
            $resp = [
                'total_repuestos'       => (float)($totales->total_repuestos ?? 0),
                'total_mano_obra'       => (float)($totales->total_mano_obra ?? 0),
                'total_general'         => (float)($totales->total_general ?? 0), // ya incluye IVA
                'total_iva'             => (float)($totales->total_iva ?? 0),
                'total_adicionales'     => $totalAdicionales,
                'total_con_adicionales' => (float)($totales->total_general ?? 0) + $totalAdicionales,
                'iva_activo'            => (int)($orden->iva_activo ?? 0),
                'tasa_iva'              => (float)($orden->tasa_iva ?? $this->empresaIva),
            ];
            return $this->jsonResponse(['success' => true, 'data' => $resp]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // ACTUALIZAR IVA DE ITEM INDIVIDUAL
    // =========================================================================

    public function actualizarIvaItem() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $itemId = (int)($input['item_id'] ?? 0);
            $ivaPorcentaje = (float)($input['iva_porcentaje'] ?? 0);
            $aplicarIva = array_key_exists('aplicar_iva', $input) ? (bool)$input['aplicar_iva'] : null;
            if (!$itemId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de item requerido'], 400);
            }
            if ($ivaPorcentaje < 0 || $ivaPorcentaje > 100) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Porcentaje de IVA inválido (0-100)'], 400);
            }
            $result = $this->ordenModel->actualizarIvaItem($itemId, $ivaPorcentaje, $aplicarIva);
            if ($result) {
                $totales = $this->ordenModel->obtenerTotales($result['orden_id']);
                $item = $this->ordenModel->obtenerRepuestoPorId($itemId);
                return $this->jsonResponse([
                    'success' => true,
                    'mensaje' => 'IVA actualizado',
                    'totales' => $totales,
                    'item_total' => $item ? $item->total : null,
                    'item_iva_activo' => $item ? (int)$item->aplicar_iva : 0,
                    'item_iva_porcentaje' => $item ? (float)$item->iva_porcentaje : 0
                ]);
            }
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al actualizar IVA'], 500);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // APROBACIÓN DE CLIENTE
    // =========================================================================

    public function solicitarAprobacion($ordenId = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            if (!$ordenId) {
                $ordenId = $input['orden_id'] ?? null;
            }
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            if ($orden->estado_aprobacion === 'APROBADA') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'La orden ya está aprobada'], 400);
            }
            $this->enviarSolicitudAprobacion($ordenId);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Solicitud de aprobación enviada al cliente']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function marcarAprobada() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $ordenId = (int)($input['orden_id'] ?? 0);
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            if (in_array($orden->estado, ['ENTREGADO', 'CANCELADO'], true)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'No se puede aprobar una orden finalizada'], 400);
            }
            $estadoAnterior = $orden->estado_aprobacion;
            $this->ordenModel->actualizarEstadoAprobacion($ordenId, 'APROBADA', [
                'aprobado_por_cliente' => 1,
                'comentario_aprobacion' => 'Aprobada por comunicación con el taller',
                'fecha_aprobacion_cliente' => date('Y-m-d H:i:s')
            ]);
            $montos = [
                'total_repuestos' => $orden->total_repuestos ?? 0,
                'total_mano_obra' => $orden->total_mano_obra ?? 0,
                'total_general' => $orden->total_general ?? 0
            ];
            $this->ordenModel->registrarLogAprobacion($ordenId, 'APROBADA_SISTEMA', $estadoAnterior, 'APROBADA', 'MECANICO', $_SESSION['user_id'] ?? null, 'Orden aprobada desde el taller por comunicación con el cliente', $montos);
            $this->enviarConfirmacionAprobacion($ordenId, true);
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Orden aprobada y enviada a facturación']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function aprobarOrdenCliente() {
        $token = $_GET['token'] ?? '';
        $accion = $_GET['accion'] ?? '';
        $comentario = $_GET['comentario'] ?? '';

        if (!$token || !in_array($accion, ['aprobar', 'rechazar'])) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Enlace de aprobación inválido']);
        }

        $ordenId = $this->validarTokenAprobacion($token);
        if (!$ordenId) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Token de aprobación inválido o expirado']);
        }

        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
        if (!$orden) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Orden no encontrada']);
        }

        if ($orden->estado_aprobacion === 'APROBADA') {
            return $this->view('taller/aprobacion_exitosa', [
                'orden' => $orden,
                'mensaje' => 'Esta orden ya fue aprobada anteriormente'
            ]);
        }

        $aprobado = ($accion === 'aprobar') ? 1 : 0;
        $estadoNuevo = $aprobado ? 'APROBADA' : 'RECHAZADA';

        $this->ordenModel->actualizarEstadoAprobacion($ordenId, $estadoNuevo, [
            'aprobado_por_cliente' => $aprobado,
            'comentario_aprobacion' => $comentario,
            'fecha_aprobacion_cliente' => date('Y-m-d H:i:s')
        ]);

        $montos = [
            'total_repuestos' => $orden->total_repuestos,
            'total_mano_obra' => $orden->total_mano_obra,
            'total_general' => $orden->total_general
        ];
        $this->ordenModel->registrarLogAprobacion($ordenId,
            $aprobado ? 'APROBADA_CLIENTE' : 'RECHAZADA_CLIENTE',
            $orden->estado_aprobacion, $estadoNuevo,
            'CLIENTE', null, $comentario, $montos);

        $this->enviarConfirmacionAprobacion($ordenId, $aprobado);

        if ($aprobado) {
            return $this->view('taller/aprobacion_exitosa', ['orden' => $orden]);
        } else {
            return $this->view('taller/aprobacion_rechazada', ['orden' => $orden, 'comentario' => $comentario]);
        }
    }

    public function aprobarCotizacionCliente() {
        $token = $_GET['token'] ?? '';
        $accion = $_GET['accion'] ?? '';
        $comentario = $_GET['comentario'] ?? '';

        if (!$token || !in_array($accion, ['aprobar', 'rechazar'])) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Enlace inválido']);
        }

        $cotizacionId = $this->validarTokenCotizacion($token);
        if (!$cotizacionId) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Token inválido o expirado']);
        }

        $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
        if (!$cotizacion) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Cotización no encontrada']);
        }

        $aprobado = ($accion === 'aprobar') ? 1 : 0;
        $estadoNuevo = $aprobado ? 'APROBADA' : 'RECHAZADA';

        $this->ordenModel->actualizarEstadoCotizacionAdicional($cotizacionId, $estadoNuevo, [
            'aprobado_por_cliente' => $aprobado,
            'comentario_cliente' => $comentario
        ]);

        $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id,
            $aprobado ? 'COTIZACION_APROBADA' : 'COTIZACION_RECHAZADA',
            $cotizacion->estado, $estadoNuevo,
            'CLIENTE', null, $comentario, [
                'total_adicional' => $cotizacion->total_adicional,
                'total_acumulado' => $cotizacion->total_acumulado
            ]);

        if ($aprobado) {
            $this->anexarCotizacionAOrden($cotizacionId);
            // Actualizar borrador de factura con los nuevos items
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($cotizacion->orden_id, $_SESSION['user_id'] ?? null);
        }

        // Enviar email de confirmación al cliente
        $this->enviarConfirmacionCotizacionAdicional($cotizacionId, $aprobado);

        return $this->view('taller/aprobacion_exitosa', [
            'orden' => $this->ordenModel->obtenerDetalleParaFacturacion($cotizacion->orden_id),
            'mensaje' => $aprobado ? 'Cotización aprobada y anexada' : 'Cotización rechazada'
        ]);
    }

    // =========================================================================
    // ADJUNTOS/FOTOS
    // =========================================================================

    public function subirAdjunto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $ordenId = (int)($_POST['orden_id'] ?? 0);
            $tipo = $_POST['tipo'] ?? 'FOTO_DANADO';
            $descripcion = $_POST['descripcion'] ?? '';
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden requerida'], 400);
            }
            if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al subir archivo'], 400);
            }
            $file = $_FILES['archivo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            if (!in_array($file['type'], $allowedTypes)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Tipo de archivo no permitido'], 400);
            }
            $uploadDir = "assets/uploads/ordenes/{$ordenId}/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'orden_' . $ordenId . '_' . $tipo . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al guardar archivo'], 500);
            }
            $adjuntoId = $this->ordenModel->subirAdjunto($ordenId, [
                'tipo' => $tipo,
                'nombre_archivo' => $file['name'],
                'ruta_archivo' => $filepath,
                'mime_type' => $file['type'],
                'tamano_bytes' => $file['size'],
                'descripcion' => $descripcion,
                'subido_por_tipo' => 'MECANICO',
                'subido_por_id' => $_SESSION['user_id']
            ]);
            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Archivo subido correctamente',
                'adjunto_id' => $adjuntoId,
                'ruta' => $filepath
            ]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function obtenerAdjuntos($ordenId) {
        try {
            $adjuntos = $this->ordenModel->obtenerAdjuntos($ordenId);
            return $this->jsonResponse(['success' => true, 'data' => $adjuntos]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function eliminarAdjunto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $adjuntoId = (int)($input['adjunto_id'] ?? 0);
            if (!$adjuntoId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de adjunto requerido'], 400);
            }
            $this->ordenModel->eliminarAdjunto($adjuntoId);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Adjunto eliminado']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // COTIZACIONES ADICIONALES (REAJUSTES)
    // =========================================================================

    public function crearCotizacionAdicional() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $ordenId = (int)($input['orden_id'] ?? 0);
            $motivo = $input['motivo'] ?? '';
            $items = $input['items'] ?? [];
            $descripcionTrabajos = $input['descripcion_trabajos_nuevos'] ?? '';
            if (!$ordenId || !$motivo || empty($items)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            if ($orden->estado === 'ENTREGADO') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'No se puede crear cotización en orden entregada'], 400);
            }
            $totales = $this->calcularTotalesItems($items);
            $this->db->beginTransaction();
            $cotizacionId = $this->ordenModel->crearCotizacionAdicional([
                'orden_id' => $ordenId,
                'motivo' => $motivo,
                'descripcion_trabajos_nuevos' => $descripcionTrabajos,
                'total_repuestos_nuevos' => $totales['total_repuestos'],
                'total_mano_obra_nueva' => $totales['total_mano_obra'],
                'total_adicional' => $totales['total_general'],
                'usuario_creador_id' => $_SESSION['user_id'],
                'estado' => 'BORRADOR'
            ]);
            if (!$cotizacionId) {
                throw new Exception('Error al crear cotización adicional');
            }
            $this->ordenModel->guardarCotizacionAdicionalItems($cotizacionId, $items);
            $this->db->commit();
            $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Cotización adicional creada',
                'cotizacion_id' => $cotizacionId,
                'cotizacion' => $cotizacion
            ]);
        } catch (Exception $e) {
            $this->db->rollBack();
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function enviarCotizacionAdicional($cotizacionId = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            if (!$cotizacionId) {
                $cotizacionId = $input['cotizacion_id'] ?? null;
            }
            $cotizacionId = $cotizacionId ? (int)$cotizacionId : null;
            if (!$cotizacionId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de cotización requerido'], 400);
            }
            $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
            if (!$cotizacion) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
            }
            if ($cotizacion->estado !== 'BORRADOR') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Solo se pueden enviar cotizaciones en borrador'], 400);
            }
            $this->ordenModel->actualizarEstadoCotizacionAdicional($cotizacionId, 'ENVIADA', [
                'fecha_envio_cliente' => date('Y-m-d H:i:s')
            ]);
            $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id, 'COTIZACION_ENVIADA',
                'BORRADOR', 'ENVIADA', 'MECANICO', $_SESSION['user_id'],
                "Cotización adicional enviada: {$cotizacion->numero_cotizacion}");
            $this->enviarEmailCotizacionAdicional($cotizacionId);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Cotización enviada al cliente']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // ELIMINAR COTIZACIÓN ADICIONAL
    // =========================================================================

    public function eliminarCotizacionAdicional() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $cotizacionId = $input['cotizacion_id'] ?? null;
            $cotizacionId = $cotizacionId ? (int)$cotizacionId : null;
            if (!$cotizacionId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de cotización requerido'], 400);
            }
            $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
            if (!$cotizacion) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
            }
            if (!in_array($cotizacion->estado, ['BORRADOR', 'ENVIADA', 'RECHAZADA', 'EXPIRADA'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'No se puede eliminar una cotización aprobada'], 400);
            }
            // Eliminar adjuntos primero
            $this->db->query("DELETE FROM table_orden_cotizaciones_adjuntos WHERE cotizacion_adicional_id = :id");
            $this->db->bind(':id', $cotizacionId);
            $this->db->execute();
            // Eliminar items
            $this->db->query("DELETE FROM table_orden_cotizaciones_adicionales_detalle WHERE cotizacion_adicional_id = :id");
            $this->db->bind(':id', $cotizacionId);
            $this->db->execute();
            // Eliminar cotización
            $this->db->query("DELETE FROM table_orden_cotizaciones_adicionales WHERE id = :id");
            $this->db->bind(':id', $cotizacionId);
            $this->db->execute();
            
            $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id, 'COTIZACION_ELIMINADA',
                $cotizacion->estado, 'ELIMINADA', 'MECANICO', $_SESSION['user_id'],
                "Cotización adicional eliminada: {$cotizacion->numero_cotizacion}");
            
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Cotización eliminada']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // REENVIAR COTIZACIÓN (botón en detalle_orden)
    // =========================================================================

    public function reenviarCotizacion($ordenId = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            if (!$ordenId) {
                $ordenId = $input['orden_id'] ?? null;
            }
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            if ($orden->estado === 'ENTREGADO') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'No se puede reenviar cotización de orden entregada'], 400);
            }
            
            // Resetear a PENDIENTE y reenviar
            $this->ordenModel->actualizarEstadoAprobacion($ordenId, 'PENDIENTE', [
                'aprobado_por_cliente' => null,
                'fecha_aprobacion_cliente' => null,
                'comentario_aprobacion' => null
            ]);
            
            $this->ordenModel->registrarLogAprobacion($ordenId, 'REENVIO_COTIZACION', $orden->estado_aprobacion, 'PENDIENTE', 'MECANICO', $_SESSION['user_id'] ?? null, 'Cotización reenviada al cliente por el taller');
            
            $this->enviarSolicitudAprobacion($ordenId, true); // true = reenvío
            
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Cotización reenviada al cliente']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function aprobarCotizacionAdicional($cotizacionId = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $accion = $input['accion'] ?? '';
            $comentario = $input['comentario'] ?? '';
            // Obtener cotizacion_id del body (el route no tiene parámetro)
            $cotizacionId = $input['cotizacion_id'] ?? $cotizacionId;
            $cotizacionId = $cotizacionId ? (int)$cotizacionId : null;
            
            if (!$cotizacionId || !in_array($accion, ['aprobar', 'rechazar'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos inválidos'], 400);
            }
            $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
            if (!$cotizacion) {
                error_log("Cotización no encontrada ID: $cotizacionId");
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
            }
            $aprobado = ($accion === 'aprobar') ? 1 : 0;
            $estadoNuevo = $aprobado ? 'APROBADA' : 'RECHAZADA';
            $this->ordenModel->actualizarEstadoCotizacionAdicional($cotizacionId, $estadoNuevo, [
                'aprobado_por_cliente' => $aprobado,
                'comentario_cliente' => $comentario,
                'usuario_aprobador_id' => $aprobado ? $_SESSION['user_id'] : null
            ]);
            $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id,
                $aprobado ? 'COTIZACION_APROBADA' : 'COTIZACION_RECHAZADA',
                $cotizacion->estado, $estadoNuevo,
                'CLIENTE', null, $comentario, [
                    'total_adicional' => $cotizacion->total_adicional,
                    'total_acumulado' => $cotizacion->total_acumulado
                ]);
            $this->enviarConfirmacionCotizacionAdicional($cotizacionId, $aprobado);
            if ($aprobado) {
                $this->anexarCotizacionAOrden($cotizacionId);
                // Actualizar borrador de factura con los nuevos items
                $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($cotizacion->orden_id, $_SESSION['user_id'] ?? null);
            }
            return $this->jsonResponse([
                'success' => true,
                'mensaje' => $aprobado ? 'Cotización aprobada y anexada a la orden' : 'Cotización rechazada'
            ]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function obtenerCotizacionesAdicionales($ordenId) {
        try {
            $cotizaciones = $this->ordenModel->obtenerCotizacionesAdicionales($ordenId);
            return $this->jsonResponse(['success' => true, 'data' => $cotizaciones]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function subirAdjuntoCotizacion() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $cotizacionId = (int)($_POST['cotizacion_id'] ?? 0);
            $descripcion = $_POST['descripcion'] ?? '';
            if (!$cotizacionId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Cotización requerida'], 400);
            }
            if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al subir archivo'], 400);
            }
            $file = $_FILES['archivo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Solo imágenes permitidas'], 400);
            }
            $uploadDir = "assets/uploads/cotizaciones/{$cotizacionId}/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'cotizacion_' . $cotizacionId . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al guardar archivo'], 500);
            }
            $adjuntoId = $this->ordenModel->subirAdjuntoCotizacionAdicional($cotizacionId, [
                'nombre_archivo' => $file['name'],
                'ruta_archivo' => $filepath,
                'mime_type' => $file['type'],
                'tamano_bytes' => $file['size'],
                'descripcion' => $descripcion
            ]);
            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Foto subida correctamente',
                'adjunto_id' => $adjuntoId,
                'ruta' => $filepath
            ]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // FACTURACIÓN DESDE ORDEN
    // =========================================================================

    public function facturarDesdeOrden($ordenId = null) {
        try {
            if (!$ordenId) {
                $ordenId = $_GET['orden_id'] ?? null;
            }
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            // VALIDACIÓN ESTRICTA: Solo facturar si APROBADA o NO_REQUERIDA
            if ($orden->estado_aprobacion !== 'APROBADA' && $orden->estado_aprobacion !== 'NO_REQUERIDA') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'La orden debe estar aprobada por el cliente para poder facturar. Estado actual: ' . $orden->estado_aprobacion], 400);
            }
            $this->db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status != 'ANULADO' LIMIT 1");
            $this->db->bind(':oid', $ordenId);
            $facturaExistente = $this->db->single();
            if ($facturaExistente) {
                return $this->jsonResponse([
                    'success' => true,
                    'mensaje' => 'La orden ya tiene factura asociada',
                    'factura_id' => $facturaExistente->id
                ]);
            }
            $itemsFactura = [];
            foreach ($orden->repuestos as $rep) {
                if ($rep->tipo_item === 'REPUESTO') {
                    $itemsFactura[] = [
                        'producto_id' => $rep->producto_id,
                        'proveedor_id' => $rep->proveedor_id,
                        'descripcion' => $rep->descripcion,
                        'cantidad' => $rep->cantidad,
                        'precio_unitario' => $rep->precio_unitario,
                        'costo_unitario' => $rep->costo_unitario,
                        'condicion_item' => $rep->condicion_item,
                        'mecanico_id' => $orden->mecanico_id
                    ];
                }
            }
            foreach ($orden->repuestos as $rep) {
                if ($rep->tipo_item === 'MANO_OBRA') {
                    $itemsFactura[] = [
                        'producto_id' => null,
                        'proveedor_id' => null,
                        'descripcion' => $rep->descripcion,
                        'cantidad' => $rep->cantidad,
                        'precio_unitario' => $rep->precio_unitario,
                        'costo_unitario' => $rep->costo_unitario,
                        'condicion_item' => 'SERVICIO',
                        'mecanico_id' => $orden->mecanico_id
                    ];
                }
            }
            foreach ($orden->servicios as $serv) {
                if ($serv->estado !== 'CANCELADO') {
                    $itemsFactura[] = [
                        'producto_id' => null,
                        'proveedor_id' => null,
                        'descripcion' => $serv->descripcion,
                        'cantidad' => 1,
                        'precio_unitario' => 0,
                        'costo_unitario' => 0,
                        'condicion_item' => 'SERVICIO',
                        'mecanico_id' => $orden->mecanico_id
                    ];
                }
            }
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'orden' => $orden,
                    'items_sugeridos' => $itemsFactura,
                    'totales' => [
                        'total_repuestos' => $orden->total_repuestos,
                        'total_mano_obra' => $orden->total_mano_obra,
                        'total_general' => $orden->total_general
                    ]
                ]
            ]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // HISTORIAL Y TRAZABILIDAD
    // =========================================================================

    public function obtenerLogAprobaciones($ordenId) {
        try {
            $log = $this->ordenModel->obtenerLogAprobaciones($ordenId);
            return $this->jsonResponse(['success' => true, 'data' => $log]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // ACTUALIZAR ESTADO (agregado)
    // =========================================================================

    public function actualizarEstado() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $ordenId = (int)($input['orden_id'] ?? 0);
            $estado = $input['estado'] ?? '';
            $comentario = $input['comentario'] ?? '';
            if (!$ordenId || !$estado) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            }

            // Validar que la orden esté aprobada antes de pasar de RECIBIDO a DIAGNOSTICANDO/EN_REPARACION
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }

            // Si se intenta cambiar de RECIBIDO a DIAGNOSTICANDO, EN_REPARACION o LISTO, verificar aprobación
            $estadoActual = $orden->estado;
            $estadosQueRequierenAprobacion = ['DIAGNOSTICANDO', 'EN_REPARACION', 'LISTO'];
            if ($estadoActual === 'RECIBIDO' && in_array($estado, $estadosQueRequierenAprobacion, true)) {
                if ($orden->estado_aprobacion !== 'APROBADA' && $orden->estado_aprobacion !== 'NO_REQUERIDA') {
                    return $this->jsonResponse([
                        'success' => false, 
                        'mensaje' => 'No se puede cambiar el estado a ' . $estado . ': la orden debe estar aprobada por el cliente primero. Estado actual de aprobación: ' . $orden->estado_aprobacion
                    ], 400);
                }
            }

            if ($this->ordenModel->actualizarEstado($ordenId, $estado, $comentario)) {
                logAction('TALLER', 'CAMBIO_ESTADO_OS', "Orden #{$ordenId} → {$estado}");
                // Sincronizar facturación si existe borrador
                $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Estado actualizado']);
            }
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al actualizar'], 500);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // SINCRONIZAR FACTURACIÓN CON ORDEN
    // =========================================================================

    public function sincronizarFacturacion($ordenId = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            if (!$ordenId) {
                $ordenId = $input['orden_id'] ?? null;
            }
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Facturación sincronizada con la orden']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // TOGGLE IVA SISTEMA
    // =========================================================================

    public function toggleIvaSistema() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            $ordenId = (int)($input['orden_id'] ?? 0);
            $ivaActivo = (int)($input['iva_activo'] ?? 0);
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            $tasa = $this->empresaIva;
            $this->db->query("UPDATE table_ordenes_servicio SET iva_activo = :iva, tasa_iva = :tasa WHERE id = :id");
            $this->db->bind(':iva', $ivaActivo);
            $this->db->bind(':tasa', $tasa);
            $this->db->bind(':id', $ordenId);
            $this->db->execute();
            // Recalcular IVA de cada ítem según toggle
            $items = $this->ordenModel->obtenerRepuestos($ordenId);
            foreach ($items as $it) {
                $aplicar = $ivaActivo && (strtoupper($it->tipo_item) === 'REPUESTO' || (int)$it->aplicar_iva === 1);
                $nuevoIvaPct = $aplicar ? $tasa : 0;
                $this->ordenModel->actualizarIvaItem((int)$it->id, $nuevoIvaPct);
            }
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
            logAction('TALLER', 'TOGGLE_IVA', "Orden #{$ordenId} IVA " . ($ivaActivo ? 'activado' : 'desactivado'));
            return $this->jsonResponse(['success' => true, 'mensaje' => $ivaActivo ? 'IVA activado' : 'IVA desactivado']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // IMPRIMIR ORDEN (con costos y sin costos)
    // =========================================================================

    public function imprimir($id) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($id);
        if (!$orden) {
            die("La orden de servicio #$id no existe.");
        }
        $orden->fecha_entrada = $orden->fecha_ingreso;
        $orden->observaciones_entrada = $orden->diagnostico_entrada;
        $orden->checklist = $this->ordenModel->obtenerChecklist($id);
        $orden->servicios = $this->ordenModel->obtenerServicios($id);
        $orden->items = $orden->repuestos;

        $empresa = $this->empresaModel->obtenerConfiguracion();

        $pdfService = new PdfService();
        $pdfService->generarDocumento('orden', [
            'titulo_pestaña' => 'Orden de Servicio',
            'orden' => $orden,
            'empresa' => $empresa,
        ], 'Orden_Servicio_' . $id . '.pdf');
        exit;
    }

    public function imprimirSinCostos($id) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($id);
        if (!$orden) {
            die("La orden de servicio #$id no existe.");
        }
        $orden->fecha_entrada = $orden->fecha_ingreso;
        $orden->observaciones_entrada = $orden->diagnostico_entrada;
        $orden->checklist = $this->ordenModel->obtenerChecklist($id);
        $orden->servicios = $this->ordenModel->obtenerServicios($id);
        $orden->items = $orden->repuestos;

        $empresa = $this->empresaModel->obtenerConfiguracion();

        $pdfService = new PdfService();
        $pdfService->generarDocumento('orden_sin_costos', [
            'titulo_pestaña' => 'Orden de Servicio (Sin Costos)',
            'orden' => $orden,
            'empresa' => $empresa,
        ], 'Orden_Servicio_SinCostos_' . $id . '.pdf');
        exit;
    }

    public function editar($id = null) {
        if (!$id) {
            $id = $_GET['id'] ?? null;
        }
        if (!$id) {
            redirect('orden');
            return;
        }
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($id);
        if (!$orden) {
            redirect('orden');
            return;
        }
        $reportModel = $this->model('Reportes');
            $empresa = $this->empresaModel->obtenerConfiguracion();
        $data = [
            'titulo' => 'Editar Orden #' . $id,
            'orden' => $orden,
            'staff' => $reportModel->obtenerStaffSimple(),
            'user_role' => $_SESSION['user_role'],
                'user_staff_id' => $_SESSION['user_staff_id'] ?? null,
                'empresa' => $empresa
        ];
        $this->view('taller/editar_orden', $data);
    }

    public function guardarEdicion() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }
        try {
            if (!$input) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos inválidos'], 400);
            }
            $ordenId = (int)($input['orden_id'] ?? 0);
            if (!$ordenId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }
            if (in_array($orden->estado, ['ENTREGADO', 'CANCELADO'], true)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'No se puede editar una orden finalizada'], 400);
            }
            if ($this->ordenModel->tieneFacturaProcesada($ordenId)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'No se puede editar: la orden ya tiene factura procesada'], 400);
            }
            $fechaEntrega = trim((string)($input['fecha_entrega'] ?? ''));
            if ($fechaEntrega !== '') {
                $fechaEntrega = str_replace('T', ' ', $fechaEntrega);
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $fechaEntrega)) {
                    $fechaEntrega .= ':00';
                }
                $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $fechaEntrega);
                if (!$dt) {
                    throw new Exception('Formato de fecha de entrega inválido');
                }
                $fechaEntrega = $dt->format('Y-m-d H:i:s');
            } else {
                $fechaEntrega = null;
            }
            $estadoAnterior = $orden->estado_aprobacion;
            $this->db->beginTransaction();
            $this->db->query("UPDATE table_ordenes_servicio SET 
                                mecanico_id = :mid, kilometraje = :km, nivel_combustible = :comb,
                                diagnostico_entrada = :diag, observaciones = :obs, fecha_entrega_estimada = :fentrega,
                                es_ajustable = :ajustable,
                                estado_aprobacion = 'PENDIENTE', aprobado_por_cliente = NULL,
                                fecha_aprobacion_cliente = NULL, comentario_aprobacion = NULL,
                                cotizacion_adicional_activa_id = NULL
                              WHERE id = :id");
            $this->db->bind(':mid', !empty($input['mecanico_id']) ? $input['mecanico_id'] : null);
            $this->db->bind(':km', $input['kilometraje'] ?? $orden->kilometraje);
            $this->db->bind(':comb', mb_strtoupper($input['nivel_combustible'] ?? $orden->nivel_combustible, 'UTF-8'));
            $this->db->bind(':diag', mb_strtoupper($input['observaciones_entrada'] ?? $orden->diagnostico_entrada ?? '', 'UTF-8'));
            $this->db->bind(':obs', mb_strtoupper($input['observaciones'] ?? $orden->observaciones ?? '', 'UTF-8'));
            $this->db->bind(':fentrega', $fechaEntrega);
            $this->db->bind(':ajustable', isset($input['es_ajustable']) ? (int)$input['es_ajustable'] : (int)$orden->es_ajustable);
            $this->db->bind(':id', $ordenId);
            $this->db->execute();
            if (!empty($input['marca']) || !empty($input['modelo'])) {
                $this->db->query("UPDATE table_vehiculos SET marca = COALESCE(:marca, marca), modelo = COALESCE(:modelo, modelo), anio = COALESCE(:anio, anio), color = COALESCE(:color, color) WHERE placa = :placa");
                $this->db->bind(':marca', !empty($input['marca']) ? mb_strtoupper($input['marca'], 'UTF-8') : null);
                $this->db->bind(':modelo', !empty($input['modelo']) ? mb_strtoupper($input['modelo'], 'UTF-8') : null);
                $this->db->bind(':anio', !empty($input['anio']) ? (int)$input['anio'] : null);
                $this->db->bind(':color', !empty($input['color']) ? mb_strtoupper($input['color'], 'UTF-8') : null);
                $this->db->bind(':placa', $orden->placa);
                $this->db->execute();
            }
            if (isset($input['checklist']) && is_array($input['checklist'])) {
                $this->db->query("DELETE FROM table_orden_checklist WHERE orden_id = :oid");
                $this->db->bind(':oid', $ordenId);
                $this->db->execute();
                $this->ordenModel->guardarChecklist($ordenId, $input['checklist']);
            }
            if (isset($input['servicios']) && is_array($input['servicios'])) {
                $this->ordenModel->guardarServicios($ordenId, $input['servicios']);
            }
            if (isset($input['items']) && is_array($input['items'])) {
                $ivaActivoOrden = (int)($orden->iva_activo ?? 0);
                $this->ordenModel->guardarRepuestos($ordenId, $input['items'], true, $ivaActivoOrden);
            }
            // Sincronizar facturación si existe borrador
            $this->ordenModel->sincronizarBorradorFacturaDesdeOrden($ordenId, $_SESSION['user_id'] ?? null);
            $this->ordenModel->quitarBorradorPendienteDeOrden($ordenId);
            
            $this->db->commit();
            
            // LOG: Orden editada - requiere nueva aprobación
            $this->ordenModel->registrarLogAprobacion($ordenId, 'MODIFICADA_MECANICO', $estadoAnterior, 'PENDIENTE', 'MECANICO', $_SESSION['user_id'] ?? null, 'Orden editada completamente - requiere nueva aprobación del cliente', [
                'total_repuestos' => $orden->total_repuestos ?? 0,
                'total_mano_obra' => $orden->total_mano_obra ?? 0,
                'total_general' => $orden->total_general ?? 0
            ]);
            
            // REENVIAR SOLICITUD DE APROBACIÓN (marcada como NUEVA COTIZACIÓN)
            $this->enviarSolicitudAprobacion($ordenId, true); // true = es reenvío tras edición
            
            logAction('TALLER', 'EDIT_OS', "Orden #{$ordenId} editada y enviada a reaprobación");
            
            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Orden actualizada y enviada a reaprobación del cliente',
                'orden_id' => $ordenId,
                'requiere_aprobacion' => true
            ]);
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error guardarEdicion: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // MÉTODOS AUXILIARES PRIVADOS
    // =========================================================================

    private function verificarOCrearVehiculo($data) {
        $this->db->query("SELECT placa FROM table_vehiculos WHERE placa = :placa");
        $this->db->bind(':placa', mb_strtoupper($data['placa'], 'UTF-8'));
        $existe = $this->db->single();
        if (!$existe) {
            $this->db->query("INSERT INTO table_vehiculos (placa, cliente_id, marca, modelo, anio, color) 
                              VALUES (:placa, :cid, :marca, :modelo, :anio, :color)");
            $this->db->bind(':placa', mb_strtoupper($data['placa'], 'UTF-8'));
            $this->db->bind(':cid', $data['cliente_id']);
            $this->db->bind(':marca', mb_strtoupper($data['marca'], 'UTF-8'));
            $this->db->bind(':modelo', mb_strtoupper($data['modelo'], 'UTF-8'));
            $this->db->bind(':anio', $data['anio'] ?? null);
            $this->db->bind(':color', mb_strtoupper($data['color'] ?? '', 'UTF-8'));
            $this->db->execute();
        } else {
            $this->db->query("UPDATE table_vehiculos SET cliente_id = :cid WHERE placa = :placa");
            $this->db->bind(':cid', $data['cliente_id']);
            $this->db->bind(':placa', mb_strtoupper($data['placa'], 'UTF-8'));
            $this->db->execute();
        }
    }

    private function calcularTotalesItems($items) {
        // La tasa de IVA siempre viene de la base de datos (table_company_settings.iva)
        $tasaNegocio = IvaHelper::getRate();
        $subtotalBase = 0.0;
        $totalRepuestos = 0.0;
        $totalManoObra = 0.0;
        $ivaGeneral = 0.0;
        foreach ($items as $item) {
            $tipo = strtoupper($item['tipo_item'] ?? 'REPUESTO');
            $rawCantidad = $item['cantidad'] ?? 1;
            $cantidad = ($tipo === 'MANO_OBRA') ? 1 : (is_numeric($rawCantidad) ? (int)$rawCantidad : 0);
            if ($cantidad < 1 || ($tipo !== 'MANO_OBRA' && (float)$rawCantidad != $cantidad)) {
                throw new Exception("La cantidad de los ítems debe ser un número entero mayor o igual a 1.");
            }
            $precio = (float)($item['precio_unitario'] ?? 0);

            // Estándar unificado: aplica_iva (0/1). Compatibilidad legacy solo si no existe aplica_iva.
            if (array_key_exists('aplica_iva', $item)) {
                $aplicarIva = ($item['aplica_iva'] === true || $item['aplica_iva'] === 1 || $item['aplica_iva'] === '1');
            } elseif (array_key_exists('aplicar_iva', $item)) {
                $aplicarIva = (bool)$item['aplicar_iva'];
            } elseif (array_key_exists('iva_activo', $item)) {
                $aplicarIva = (bool)$item['iva_activo'];
            } else {
                $aplicarIva = isset($item['iva_porcentaje']) && (float)$item['iva_porcentaje'] > 0;
            }

            $calc = IvaHelper::calcItem($precio, $cantidad, $tipo, $aplicarIva, $tasaNegocio);
            $subtotalBase += $calc['subtotal'];
            $ivaGeneral += $calc['iva_monto'];
            if ($tipo === 'REPUESTO') {
                $totalRepuestos += $calc['total'];
            } else {
                $totalManoObra += $calc['total'];
            }
        }
        return [
            'subtotal_base'   => round($subtotalBase, 2),
            'total_repuestos' => round($totalRepuestos, 2),
            'total_mano_obra' => round($totalManoObra, 2),
            'total_general'   => round($subtotalBase + $ivaGeneral, 2),
            'total_iva'       => round($ivaGeneral, 2),
        ];
    }

    private function manejarPresupuestoAnexado($ordenId, $presupuestoId, $items) {
        $this->db->query("UPDATE table_presupuestos SET estado = 'ANEXADO' WHERE id = :pid");
        $this->db->bind(':pid', $presupuestoId);
        $this->db->execute();
        $this->db->query("UPDATE table_presupuestos_reservas 
                          SET estado = 'FACTURADA', cantidad_liberada = cantidad_reservada, 
                              fecha_liberacion = NOW(), usuario_liberacion_id = :uid
                          WHERE presupuesto_id = :pid AND estado = 'RESERVADA'");
        $this->db->bind(':pid', $presupuestoId);
        $this->db->bind(':uid', $_SESSION['user_id']);
        $this->db->execute();
    }

    private function anexarCotizacionAOrden($cotizacionId) {
        $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
        if (!$cotizacion || !$cotizacion->items) return;
        $itemsOrden = [];
        foreach ($cotizacion->items as $item) {
            $itemsOrden[] = [
                'producto_id' => $item->producto_id,
                'proveedor_id' => $item->proveedor_id,
                'descripcion' => $item->descripcion,
                'cantidad' => $item->cantidad,
                'precio_unitario' => $item->precio_unitario,
                'costo_unitario' => $item->costo_unitario,
                'condicion_item' => $item->condicion_item,
                'tipo_item' => $item->tipo_item,
                'iva_porcentaje' => $item->iva_porcentaje,
                'aplicar_iva' => (float)$item->iva_porcentaje > 0,
                'notas' => $item->notas . ' (Cotización: ' . $cotizacion->numero_cotizacion . ')'
            ];
        }
        if (!empty($itemsOrden)) {
            $this->ordenModel->guardarRepuestos($cotizacion->orden_id, $itemsOrden, false);
        }
    }

    // =========================================================================
    // EMAILS (con EmailService real)
    // =========================================================================

    private function enviarSolicitudAprobacion($ordenId, $esReenvio = false) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
        if (!$orden || !$orden->cliente_email) return;

        $empresa = $this->empresaModel->obtenerConfiguracion();
        $tokenAprobar = $this->generarTokenAprobacion('aprobar', $ordenId);
        $tokenRechazar = $this->generarTokenAprobacion('rechazar', $ordenId);
        $urlBase = URLROOT . "/orden/aprobar-cliente";
        $urlAprobar = "{$urlBase}?token={$tokenAprobar}&accion=aprobar";
        $urlRechazar = "{$urlBase}?token={$tokenRechazar}&accion=rechazar";

        $itemsHtml = '';
        foreach ($orden->repuestos as $rep) {
            $tipoLabel = $rep->tipo_item === 'REPUESTO' ? '🔧 Repuesto' : '👨‍🔧 Mano de Obra';
            $itemsHtml .= "<tr>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6;'>{$rep->descripcion} <small>({$tipoLabel})</small></td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: center;'>{$rep->cantidad}</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: right;'>$" . number_format($rep->precio_unitario, 2) . "</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: right;'>$" . number_format($rep->total, 2) . "</td>
            </tr>";
        }

        $idFormateado = 'OS-' . str_pad($ordenId, 6, '0', STR_PAD_LEFT);
        $esAjustableTexto = $orden->es_ajustable ? 'AJUSTABLE (puede modificarse si surgen imprevistos)' : 'FIJA (no se modificará el presupuesto)';
        
        $asuntoPrefix = $esReenvio ? 'REENVÍO: ' : '';
        $esNuevaCotizacionTexto = $esReenvio ? '<p style="background:#fff3cd;border:1px solid #ffc107;padding:10px;border-radius:4px;color:#856404;"><strong>⚠ NUEVA COTIZACIÓN:</strong> Esta orden ha sido modificada. Por favor revise los nuevos detalles y apruebe o rechace.</p>' : '';

        $variables = [
            'orden_id' => $ordenId,
            'id_formateado' => $idFormateado,
            'cliente_nombre' => $orden->cliente_nombre,
            'placa' => $orden->placa,
            'vehiculo' => $orden->marca . ' ' . $orden->modelo,
            'items_html' => $itemsHtml,
            'total_repuestos' => number_format($orden->total_repuestos, 2),
            'total_mano_obra' => number_format($orden->total_mano_obra, 2),
            'total_general' => number_format($orden->total_general, 2),
            'observaciones' => $orden->observaciones ?? 'Sin observaciones',
            'fecha_entrega_estimada' => $orden->fecha_entrega_estimada ? date('d/m/Y H:i', strtotime($orden->fecha_entrega_estimada)) : 'Por definir',
            'mecanico_nombre' => $orden->mecanico_nombre ?? 'Por asignar',
            'url_aprobar' => $urlAprobar,
            'url_rechazar' => $urlRechazar,
            'es_ajustable_texto' => $esAjustableTexto,
            'empresa_nombre' => $empresa->name ?? 'MultiServicio',
            'empresa_telefono' => $empresa->telefono ?? '',
            'empresa_direccion' => $empresa->direccion ?? '',
            'asunto_prefix' => $asuntoPrefix,
            'es_nueva_cotizacion_texto' => $esNuevaCotizacionTexto
        ];

        $this->enviarEmailConPlantilla('ORDEN_SERVICIO_APROBACION', $orden->cliente_email, $orden->cliente_nombre, $variables, $ordenId);

        $this->ordenModel->actualizarEstadoAprobacion($ordenId, 'ENVIADA');
        $this->ordenModel->registrarLogAprobacion($ordenId, $esReenvio ? 'REENVIO_COTIZACION' : 'SOLICITUD_ENVIADA', 'PENDIENTE', 'ENVIADA', 'SISTEMA', null, $esReenvio ? 'Cotización reenviada por edición de orden' : 'Solicitud de aprobación enviada por email al cliente');
    }

    private function enviarConfirmacionAprobacion($ordenId, $aprobado) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
        if (!$orden || !$orden->cliente_email) return;
        $empresa = $this->empresaModel->obtenerConfiguracion();
        $idFormateado = 'OS-' . str_pad($ordenId, 6, '0', STR_PAD_LEFT);
        $variables = [
            'orden_id' => $ordenId,
            'id_formateado' => $idFormateado,
            'cliente_nombre' => $orden->cliente_nombre,
            'placa' => $orden->placa,
            'total_general' => number_format($orden->total_general, 2),
            'fecha_aprobacion' => date('d/m/Y H:i'),
            'empresa_nombre' => $empresa->name ?? 'MultiServicio',
            'empresa_telefono' => $empresa->telefono ?? '',
            'empresa_direccion' => $empresa->direccion ?? ''
        ];
        $this->enviarEmailConPlantilla('ORDEN_SERVICIO_APROBADA', $orden->cliente_email, $orden->cliente_nombre, $variables, $ordenId);
    }

    private function enviarEmailCotizacionAdicional($cotizacionId) {
        $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
        if (!$cotizacion || !$cotizacion->cliente_email) return;
        $empresa = $this->empresaModel->obtenerConfiguracion();
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($cotizacion->orden_id);
        $tokenAprobar = $this->generarTokenCotizacion('aprobar', $cotizacionId);
        $tokenRechazar = $this->generarTokenCotizacion('rechazar', $cotizacionId);
        $urlBase = URLROOT . "/orden/aprobar-cotizacion";
        $urlAprobar = "{$urlBase}?token={$tokenAprobar}&accion=aprobar";
        $urlRechazar = "{$urlBase}?token={$tokenRechazar}&accion=rechazar";
        $itemsHtml = '';
        foreach ($cotizacion->items as $item) {
            $tipoLabel = $item->tipo_item === 'REPUESTO' ? '🔧 Repuesto' : '👨‍🔧 Mano de Obra';
            $nuevoBadge = $item->es_nuevo_hallazgo ? ' <span style="background:#fd7e14;color:white;padding:2px 6px;border-radius:3px;font-size:10px;">NUEVO</span>' : '';
            $itemsHtml .= "<tr>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6;'>{$item->descripcion} <small>({$tipoLabel})</small>{$nuevoBadge}</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: center;'>{$item->cantidad}</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: right;'>$" . number_format($item->precio_unitario, 2) . "</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: right;'>$" . number_format($item->total, 2) . "</td>
            </tr>";
        }
        $idFormateado = 'OS-' . str_pad($cotizacion->orden_id, 6, '0', STR_PAD_LEFT);
        $variables = [
            'orden_id' => $cotizacion->orden_id,
            'id_formateado' => $idFormateado,
            'cotizacion_numero' => $cotizacion->numero_cotizacion,
            'cliente_nombre' => $cotizacion->cliente_nombre,
            'placa' => $cotizacion->placa,
            'vehiculo' => $orden->marca . ' ' . $orden->modelo,
            'motivo' => $cotizacion->motivo,
            'descripcion_trabajos_nuevos' => $cotizacion->descripcion_trabajos_nuevos ?? '',
            'items_nuevos_html' => $itemsHtml,
            'total_repuestos_nuevos' => number_format($cotizacion->total_repuestos_nuevos, 2),
            'total_mano_obra_nueva' => number_format($cotizacion->total_mano_obra_nueva, 2),
            'total_adicional' => number_format($cotizacion->total_adicional, 2),
            'total_acumulado' => number_format($cotizacion->total_acumulado, 2),
            'url_aprobar' => $urlAprobar,
            'url_rechazar' => $urlRechazar,
            'empresa_nombre' => $empresa->name ?? 'MultiServicio',
            'empresa_telefono' => $empresa->telefono ?? '',
            'empresa_direccion' => $empresa->direccion ?? ''
        ];
        $this->enviarEmailConPlantilla('COTIZACION_ADICIONAL', $cotizacion->cliente_email, $cotizacion->cliente_nombre, $variables, $cotizacion->orden_id);
        $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id, 'COTIZACION_ENVIADA', 'BORRADOR', 'ENVIADA', 'SISTEMA', null, "Cotización adicional {$cotizacion->numero_cotizacion} enviada por email");
    }

    private function enviarConfirmacionCotizacionAdicional($cotizacionId, $aprobado) {
        $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
        if (!$cotizacion || !$cotizacion->cliente_email) return;
        $empresa = $this->empresaModel->obtenerConfiguracion();
        $idFormateado = 'OS-' . str_pad($cotizacion->orden_id, 6, '0', STR_PAD_LEFT);
        $variables = [
            'orden_id' => $cotizacion->orden_id,
            'id_formateado' => $idFormateado,
            'cotizacion_numero' => $cotizacion->numero_cotizacion,
            'cliente_nombre' => $cotizacion->cliente_nombre,
            'placa' => $cotizacion->placa,
            'total_adicional' => number_format($cotizacion->total_adicional, 2),
            'total_acumulado' => number_format($cotizacion->total_acumulado, 2),
            'fecha_aprobacion' => date('d/m/Y H:i'),
            'empresa_nombre' => $empresa->name ?? 'MultiServicio',
            'empresa_telefono' => $empresa->telefono ?? '',
            'empresa_direccion' => $empresa->direccion ?? ''
        ];
        $this->enviarEmailConPlantilla('COTIZACION_ADICIONAL_APROBADA', $cotizacion->cliente_email, $cotizacion->cliente_nombre, $variables, $cotizacion->orden_id);
    }

    private function enviarEmailOrdenCreada($ordenId) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
        if (!$orden || !$orden->cliente_email) return;
        $empresa = $this->empresaModel->obtenerConfiguracion();
        $idFormateado = 'OS-' . str_pad($ordenId, 6, '0', STR_PAD_LEFT);
        $itemsHtml = '';
        foreach ($orden->repuestos as $rep) {
            $itemsHtml .= "<tr>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6;'>{$rep->descripcion}</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: center;'>{$rep->cantidad}</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: right;'>$" . number_format($rep->precio_unitario, 2) . "</td>
                <td style='padding: 10px; border-bottom: 1px solid #dee2e6; text-align: right;'>$" . number_format($rep->total, 2) . "</td>
            </tr>";
        }
        $variables = [
            'orden_id' => $ordenId,
            'id_formateado' => $idFormateado,
            'cliente_nombre' => $orden->cliente_nombre,
            'placa' => $orden->placa,
            'vehiculo' => $orden->marca . ' ' . $orden->modelo,
            'kilometraje' => $orden->kilometraje,
            'nivel_combustible' => $orden->nivel_combustible,
            'mecanico_nombre' => $orden->mecanico_nombre ?? 'Por asignar',
            'fecha_ingreso' => date('d/m/Y h:i A', strtotime($orden->fecha_ingreso)),
            'fecha_entrega_estimada' => $orden->fecha_entrega_estimada ? date('d/m/Y H:i', strtotime($orden->fecha_entrega_estimada)) : '',
            'observaciones' => $orden->observaciones ?? '',
            'items_html' => $itemsHtml,
            'total' => number_format($orden->total_general, 2),
            'empresa_nombre' => $empresa->name ?? 'MultiServicio',
            'empresa_telefono' => $empresa->telefono ?? '',
            'empresa_direccion' => $empresa->direccion ?? ''
        ];
        $this->enviarEmailConPlantilla('ORDEN_SERVICIO', $orden->cliente_email, $orden->cliente_nombre, $variables, $ordenId);
    }

    private function enviarEmailConPlantilla($tipo, $destEmail, $destNombre, $variables, $refId) {
        try {
            if (!class_exists('\App\Services\EmailService')) {
                return false;
            }
            $emailService = new \App\Services\EmailService();
            $plantillas = $this->emailModel->obtenerPlantillas($tipo, true);
            if (empty($plantillas)) {
                return false;
            }
            $plantilla = $plantillas[0];
            $asunto = $this->reemplazarVariables($plantilla->asunto, $variables);
            $cuerpoHtml = $this->reemplazarVariables($plantilla->cuerpo_html, $variables);
            return $emailService->enviarEmailGenerico([
                'to' => $destEmail,
                'to_name' => $destNombre,
                'subject' => $asunto,
                'body_html' => $cuerpoHtml,
                'tipo' => $tipo,
                'referencia_tipo' => 'ORDEN',
                'referencia_id' => $refId
            ])['success'] ?? false;
        } catch (Exception $e) {
            error_log("Error enviando email con plantilla: " . $e->getMessage());
            return false;
        }
    }

    private function reemplazarVariables($texto, $variables) {
        foreach ($variables as $key => $value) {
            $texto = str_replace('{' . $key . '}', $value, $texto);
        }
        return $texto;
    }

    private function generarTokenAprobacion($accion, $ordenId) {
        $timestamp = time();
        $payload = "{$accion}:{$ordenId}:{$timestamp}";
        $firma = hash_hmac('sha256', $payload, SECRET_KEY);
        return base64_encode($payload . ':' . $firma);
    }

    private function validarTokenAprobacion($token) {
        $decoded = @base64_decode($token, true);
        if (!$decoded) return false;
        $parts = explode(':', $decoded);
        if (count($parts) !== 4) return false;
        [$accion, $ordenId, $timestamp, $firma] = $parts;
        $payload = "{$accion}:{$ordenId}:{$timestamp}";
        $firmaEsperada = hash_hmac('sha256', $payload, SECRET_KEY);
        if (!hash_equals($firmaEsperada, $firma)) return false;
        if (time() - (int)$timestamp > 7 * 24 * 3600) return false;
        $orden = $this->ordenModel->obtenerDetalleOrden((int)$ordenId);
        return $orden ? (int)$ordenId : false;
    }

    private function generarTokenCotizacion($accion, $cotizacionId) {
        $timestamp = time();
        $payload = "ca_{$accion}:{$cotizacionId}:{$timestamp}";
        $firma = hash_hmac('sha256', $payload, SECRET_KEY);
        return base64_encode($payload . ':' . $firma);
    }

    private function validarTokenCotizacion($token) {
        $decoded = @base64_decode($token, true);
        if (!$decoded) return false;
        $parts = explode(':', $decoded);
        if (count($parts) !== 4) return false;
        [$accion, $cotizacionId, $timestamp, $firma] = $parts;
        $payload = "{$accion}:{$cotizacionId}:{$timestamp}";
        $firmaEsperada = hash_hmac('sha256', $payload, SECRET_KEY);
        if (!hash_equals($firmaEsperada, $firma)) return false;
        if (time() - (int)$timestamp > 7 * 24 * 3600) return false;
        $cotizacion = $this->ordenModel->obtenerCotizacionAdicional((int)$cotizacionId);
        return $cotizacion ? (int)$cotizacionId : false;
    }
}