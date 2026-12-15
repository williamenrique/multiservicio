<?php
/**
 * Controlador de Órdenes de Servicio v4.0
 * Maneja: creación, repuestos, mano de obra, aprobación cliente, adjuntos, cotizaciones adicionales
 */
class ControllerOrden extends Controller {
    private $ordenModel;
    private $emailModel;
    private $empresaModel;
    private $facturacionModel;

    public function __construct() {
        AuthGuard::handle();
        $this->ordenModel = $this->model('Orden');
        $this->emailModel = $this->model('Email');
        $this->empresaModel = $this->model('Empresa');
        $this->facturacionModel = $this->model('Facturacion');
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

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos inválidos'], 400);
            }

            // Validaciones básicas
            $required = ['placa', 'cliente_id', 'marca', 'modelo', 'kilometraje', 'nivel_combustible'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    return $this->jsonResponse(['success' => false, 'mensaje' => "Campo requerido: $field"], 400);
                }
            }

            // Verificar/crear vehículo
            $this->verificarOCrearVehiculo($input);

            // Preparar datos de la orden
            $ordenData = [
                'cliente_id' => $input['cliente_id'],
                'placa' => $input['placa'],
                'mecanico_id' => $input['mecanico_id'] ?? null,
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
                'total_general' => 0
            ];

            // Calcular totales si hay items
            if (!empty($input['items']) && is_array($input['items'])) {
                $totales = $this->calcularTotalesItems($input['items']);
                $ordenData['total_repuestos'] = $totales['total_repuestos'];
                $ordenData['total_mano_obra'] = $totales['total_mano_obra'];
                $ordenData['total_general'] = $totales['total_general'];
                
                // Si hay repuestos, requiere aprobación
                if ($totales['total_repuestos'] > 0 || $totales['total_mano_obra'] > 0) {
                    $ordenData['estado_aprobacion'] = 'PENDIENTE';
                }
            }

            $this->db->beginTransaction();

            // Crear orden
            $ordenId = $this->ordenModel->crear($ordenData);
            if (!$ordenId) {
                throw new Exception('Error al crear la orden de servicio');
            }

            // Guardar checklist
            if (!empty($input['checklist']) && is_array($input['checklist'])) {
                $this->ordenModel->guardarChecklist($ordenId, $input['checklist']);
            }

            // Guardar servicios/revisiones
            if (!empty($input['servicios']) && is_array($input['servicios'])) {
                $this->ordenModel->guardarServicios($ordenId, $input['servicios']);
            }

            // Guardar repuestos/items
            if (!empty($input['items']) && is_array($input['items'])) {
                $this->ordenModel->guardarRepuestos($ordenId, $input['items']);
            }

            // Si hay presupuesto anexado, manejar reserva de stock
            if (!empty($input['presupuesto_activo_id'])) {
                $this->manejarPresupuestoAnexado($ordenId, $input['presupuesto_activo_id'], $input['items'] ?? []);
            }

            $this->db->commit();

            // Enviar email de aprobación si requiere aprobación
            if ($ordenData['estado_aprobacion'] === 'PENDIENTE') {
                $this->enviarSolicitudAprobacion($ordenId);
            } else {
                // Email de orden creada simple
                $this->enviarEmailOrdenCreada($ordenId);
            }

            // Log de auditoría
            logAction('TALLER', 'CREATE_OS', "Orden #{$ordenId} creada para placa {$input['placa']}");

            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Orden de servicio creada correctamente',
                'orden_id' => $ordenId,
                'requiere_aprobacion' => $ordenData['estado_aprobacion'] === 'PENDIENTE'
            ]);

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error guardarOrden: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // GESTIÓN DE REPUESTOS/ITEMS
    // =========================================================================

    public function buscarRepuestos() {
        $term = $_GET['term'] ?? '';
        $ordenId = isset($_GET['orden_id']) ? (int)$_GET['orden_id'] : null;
        
        // Usar el mismo buscador que facturación (incluye proveedor, precio final, promociones, stock)
        $items = $this->facturacionModel->buscarItems($term, null);
        
        // Agregar campos necesarios para la orden
        foreach ($items as &$item) {
            $item->tipo_item = 'REPUESTO';
            $item->condicion_item = $item->condicion ?? 'NUEVO';
            // Asegurar que precio_final existe (ya viene del modelo facturación)
            if (!isset($item->precio_final)) {
                $item->precio_final = $item->precio ?? 0;
            }
            // Asegurar en_oferta_vigente
            if (!isset($item->en_oferta_vigente)) {
                $item->en_oferta_vigente = ($item->oferta_activa && $item->oferta_porcentaje > 0) ? 1 : 0;
            }
        }
        
        return $this->jsonResponse(['success' => true, 'data' => $items]);
    }

    public function agregarRepuesto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $ordenId = (int)($input['orden_id'] ?? 0);
            $item = $input['item'] ?? null;

            if (!$ordenId || !$item) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            }

            // Verificar que la orden existe y no está entregada
            $orden = $this->ordenModel->obtenerDetalleOrden($ordenId);
            if (!$orden || $orden->estado === 'ENTREGADO') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no válida para agregar items'], 400);
            }

            // Obtener orden_visual siguiente
            $this->db->query("SELECT COALESCE(MAX(orden_visual), 0) as max_orden FROM table_orden_repuestos WHERE orden_id = :oid");
            $this->db->bind(':oid', $ordenId);
            $result = $this->db->single();
            $ordenVisual = ($result->max_orden ?? 0) + 1;

            $item['orden_visual'] = $ordenVisual;
            $this->ordenModel->guardarRepuestos($ordenId, [$item], false); // false = no reemplazar

            // Obtener totales actualizados
            $totales = $this->ordenModel->obtenerTotales($ordenId);

            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Repuesto agregado',
                'totales' => $totales
            ]);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function eliminarRepuesto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $itemId = (int)($input['item_id'] ?? 0);

            if (!$itemId) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de item requerido'], 400);
            }

            // Obtener orden_id antes de eliminar
            $this->db->query("SELECT orden_id FROM table_orden_repuestos WHERE id = :id");
            $this->db->bind(':id', $itemId);
            $item = $this->db->single();

            if (!$item) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Item no encontrado'], 404);
            }

            $ordenId = $item->orden_id;
            $this->ordenModel->eliminarRepuesto($itemId);
            $totales = $this->ordenModel->obtenerTotales($ordenId);

            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Repuesto eliminado',
                'totales' => $totales
            ]);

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

    // =========================================================================
    // APROBACIÓN DE CLIENTE
    // =========================================================================

    public function solicitarAprobacion($ordenId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        try {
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

    public function aprobarOrdenCliente() {
        // Endpoint público para que el cliente apruebe/rechace via email
        $token = $_GET['token'] ?? '';
        $accion = $_GET['accion'] ?? ''; // 'aprobar' o 'rechazar'
        $comentario = $_GET['comentario'] ?? '';

        if (!$token || !in_array($accion, ['aprobar', 'rechazar'])) {
            return $this->view('taller/aprobacion_invalida', ['mensaje' => 'Enlace de aprobación inválido']);
        }

        // Validar token (en producción usar tabla de tokens seguros)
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

        // Log de trazabilidad
        $montos = [
            'total_repuestos' => $orden->total_repuestos,
            'total_mano_obra' => $orden->total_mano_obra,
            'total_general' => $orden->total_general
        ];
        $this->ordenModel->registrarLogAprobacion($ordenId, 
            $aprobado ? 'APROBADA_CLIENTE' : 'RECHAZADA_CLIENTE',
            $orden->estado_aprobacion, $estadoNuevo,
            'CLIENTE', null, $comentario, $montos);

        // Email de confirmación
        $this->enviarConfirmacionAprobacion($ordenId, $aprobado);

        if ($aprobado) {
            return $this->view('taller/aprobacion_exitosa', ['orden' => $orden]);
        } else {
            return $this->view('taller/aprobacion_rechazada', ['orden' => $orden, 'comentario' => $comentario]);
        }
    }

    // =========================================================================
    // ADJUNTOS/FOTOS
    // =========================================================================

    public function subirAdjunto() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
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

            // Crear directorio si no existe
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

        try {
            $input = json_decode(file_get_contents('php://input'), true);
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

        try {
            $input = json_decode(file_get_contents('php://input'), true);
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

            // Calcular totales de la cotización adicional
            $totales = $this->calcularTotalesItems($items);

            $this->db->beginTransaction();

            // Crear cotización adicional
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

            // Guardar items
            $this->ordenModel->guardarCotizacionAdicionalItems($cotizacionId, $items);

            $this->db->commit();

            return $this->jsonResponse([
                'success' => true,
                'mensaje' => 'Cotización adicional creada',
                'cotizacion_id' => $cotizacionId
            ]);

        } catch (Exception $e) {
            $this->db->rollBack();
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function enviarCotizacionAdicional($cotizacionId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        try {
            $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
            if (!$cotizacion) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
            }

            if ($cotizacion->estado !== 'BORRADOR') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Solo se pueden enviar cotizaciones en borrador'], 400);
            }

            // Actualizar estado a ENVIADA
            $this->ordenModel->actualizarEstadoCotizacionAdicional($cotizacionId, 'ENVIADA', [
                'fecha_envio_cliente' => date('Y-m-d H:i:s')
            ]);

            // Log
            $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id, 'COTIZACION_ENVIADA',
                'BORRADOR', 'ENVIADA', 'MECANICO', $_SESSION['user_id'],
                "Cotización adicional enviada: {$cotizacion->numero_cotizacion}");

            // Enviar email
            $this->enviarEmailCotizacionAdicional($cotizacionId);

            return $this->jsonResponse(['success' => true, 'mensaje' => 'Cotización enviada al cliente']);

        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function aprobarCotizacionAdicional($cotizacionId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $accion = $input['accion'] ?? ''; // 'aprobar' | 'rechazar'
            $comentario = $input['comentario'] ?? '';

            if (!in_array($accion, ['aprobar', 'rechazar'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Acción inválida'], 400);
            }

            $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
            if (!$cotizacion) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
            }

            $aprobado = ($accion === 'aprobar') ? 1 : 0;
            $estadoNuevo = $aprobado ? 'APROBADA' : 'RECHAZADA';

            $this->ordenModel->actualizarEstadoCotizacionAdicional($cotizacionId, $estadoNuevo, [
                'aprobado_por_cliente' => $aprobado,
                'comentario_cliente' => $comentario,
                'usuario_aprobador_id' => $aprobado ? $_SESSION['user_id'] : null
            ]);

            // Log
            $this->ordenModel->registrarLogAprobacion($cotizacion->orden_id, 
                $aprobado ? 'COTIZACION_APROBADA' : 'COTIZACION_RECHAZADA',
                $cotizacion->estado, $estadoNuevo,
                $aprobado ? 'CLIENTE' : 'CLIENTE', null, $comentario, [
                    'total_adicional' => $cotizacion->total_adicional,
                    'total_acumulado' => $cotizacion->total_acumulado
                ]);

            // Email confirmación
            $this->enviarConfirmacionCotizacionAdicional($cotizacionId, $aprobado);

            // Si se aprueba, agregar items a la orden principal
            if ($aprobado) {
                $this->anexarCotizacionAOrden($cotizacionId);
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

    public function facturarDesdeOrden($ordenId) {
        try {
            $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }

            if ($orden->estado_aprobacion !== 'APROBADA' && $orden->estado_aprobacion !== 'NO_REQUERIDA') {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'La orden debe estar aprobada para facturar'], 400);
            }

            // Verificar si ya tiene factura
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

            // Preparar datos para facturación
            $itemsFactura = [];
            
            // Agregar repuestos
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

            // Agregar mano de obra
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

            // Agregar servicios de la orden
            foreach ($orden->servicios as $serv) {
                if ($serv->estado !== 'CANCELADO') {
                    $itemsFactura[] = [
                        'producto_id' => null,
                        'proveedor_id' => null,
                        'descripcion' => $serv->descripcion,
                        'cantidad' => 1,
                        'precio_unitario' => 0, // Se define en facturación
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
            // Actualizar cliente_id si es diferente
            $this->db->query("UPDATE table_vehiculos SET cliente_id = :cid WHERE placa = :placa");
            $this->db->bind(':cid', $data['cliente_id']);
            $this->db->bind(':placa', mb_strtoupper($data['placa'], 'UTF-8'));
            $this->db->execute();
        }
    }

    private function calcularTotalesItems($items) {
        $totalRepuestos = 0;
        $totalManoObra = 0;
        $ivaGeneral = 0;

        foreach ($items as $item) {
            $cantidad = (int)($item['cantidad'] ?? 1);
            $precio = (float)($item['precio_unitario'] ?? 0);
            $ivaPct = (float)($item['iva_porcentaje'] ?? 0);
            $tipo = $item['tipo_item'] ?? 'REPUESTO';

            $subtotal = $precio * $cantidad;
            $iva = $subtotal * ($ivaPct / 100);
            $total = $subtotal + $iva;
            $ivaGeneral += $iva;

            if ($tipo === 'REPUESTO') {
                $totalRepuestos += $total;
            } else {
                $totalManoObra += $total;
            }
        }

        return [
            'total_repuestos' => $totalRepuestos,
            'total_mano_obra' => $totalManoObra,
            'total_general' => $totalRepuestos + $totalManoObra,
            'total_iva' => $ivaGeneral
        ];
    }

    private function manejarPresupuestoAnexado($ordenId, $presupuestoId, $items) {
        // Marcar presupuesto como anexado
        $this->db->query("UPDATE table_presupuestos SET estado = 'ANEXADO' WHERE id = :pid");
        $this->db->bind(':pid', $presupuestoId);
        $this->db->execute();

        // Liberar reservas de stock del presupuesto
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

        // Convertir items de cotización a items de orden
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
                'notas' => $item->notas . ' (Cotización: ' . $cotizacion->numero_cotizacion . ')'
            ];
        }

        if (!empty($itemsOrden)) {
            $this->ordenModel->guardarRepuestos($cotizacion->orden_id, $itemsOrden, false);
        }
    }

    // =========================================================================
    // EMAILS
    // =========================================================================

    private function enviarSolicitudAprobacion($ordenId) {
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($ordenId);
        if (!$orden || !$orden->cliente_email) return;

        $empresa = $this->empresaModel->obtenerConfiguracion();
        
        // Generar token de aprobación (simplificado - en producción usar tabla segura)
        $tokenAprobar = base64_encode("aprobar:{$ordenId}:".time());
        $tokenRechazar = base64_encode("rechazar:{$ordenId}:".time());
        
        $urlBase = URLROOT . "/orden/aprobar-cliente";
        $urlAprobar = "{$urlBase}?token={$tokenAprobar}&accion=aprobar";
        $urlRechazar = "{$urlBase}?token={$tokenRechazar}&accion=rechazar";

        // Construir HTML de items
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
            'empresa_direccion' => $empresa->direccion ?? ''
        ];

        $this->enviarEmailDesdePlantilla('ORDEN_SERVICIO_APROBACION', $orden->cliente_email, $orden->cliente_nombre, $variables, $ordenId, 'ORDEN');
        
        // Actualizar estado
        $this->ordenModel->actualizarEstadoAprobacion($ordenId, 'ENVIADA');
        $this->ordenModel->registrarLogAprobacion($ordenId, 'SOLICITUD_ENVIADA', 'PENDIENTE', 'ENVIADA', 'SISTEMA', null, 'Solicitud de aprobación enviada por email al cliente');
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
            'empresa_telefono' => $empresa->telefono ?? ''
        ];

        $this->enviarEmailDesdePlantilla('ORDEN_SERVICIO_APROBACION', $orden->cliente_email, $orden->cliente_nombre, $variables, $ordenId, 'ORDEN');
    }

    private function enviarEmailCotizacionAdicional($cotizacionId) {
        $cotizacion = $this->ordenModel->obtenerCotizacionAdicional($cotizacionId);
        if (!$cotizacion || !$cotizacion->cliente_email) return;

        $empresa = $this->empresaModel->obtenerConfiguracion();
        $orden = $this->ordenModel->obtenerDetalleParaFacturacion($cotizacion->orden_id);
        
        $tokenAprobar = base64_encode("aprobar_ca:{$cotizacionId}:".time());
        $tokenRechazar = base64_encode("rechazar_ca:{$cotizacionId}:".time());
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

        $this->enviarEmailDesdePlantilla('COTIZACION_ADICIONAL', $cotizacion->cliente_email, $cotizacion->cliente_nombre, $variables, $cotizacion->orden_id, 'ORDEN');
        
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
            'empresa_telefono' => $empresa->telefono ?? ''
        ];

        $this->enviarEmailDesdePlantilla('COTIZACION_ADICIONAL', $cotizacion->cliente_email, $cotizacion->cliente_nombre, $variables, $cotizacion->orden_id, 'ORDEN');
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

        $this->enviarEmailDesdePlantilla('ORDEN_SERVICIO', $orden->cliente_email, $orden->cliente_nombre, $variables, $ordenId, 'ORDEN');
    }

    private function enviarEmailDesdePlantilla($tipo, $destEmail, $destNombre, $variables, $refId, $refTipo) {
        try {
            $plantillas = $this->emailModel->obtenerPlantillas($tipo, true);
            if (empty($plantillas)) return false;

            $plantilla = $plantillas[0];
            
            $asunto = $this->reemplazarVariables($plantilla->asunto, $variables);
            $cuerpoHtml = $this->reemplazarVariables($plantilla->cuerpo_html, $variables);

            $this->emailModel->registrar([
                'tipo' => $tipo,
                'destinatario_email' => $destEmail,
                'destinatario_nombre' => $destNombre,
                'asunto' => $asunto,
                'cuerpo_html' => $cuerpoHtml,
                'referencia_tipo' => $refTipo,
                'referencia_id' => $refId,
                'estado' => 'PENDIENTE',
                'usuario_id' => $_SESSION['user_id'] ?? null
            ]);

            return true;
        } catch (Exception $e) {
            error_log("Error enviando email: " . $e->getMessage());
            return false;
        }
    }

    private function reemplazarVariables($texto, $variables) {
        foreach ($variables as $key => $value) {
            $texto = str_replace('{' . $key . '}', $value, $texto);
        }
        return $texto;
    }

    private function validarTokenAprobacion($token) {
        // Implementación simplificada - en producción usar tabla de tokens con expiración
        $decoded = @base64_decode($token, true);
        if (!$decoded) return false;
        
        $parts = explode(':', $decoded);
        if (count($parts) !== 3) return false;
        
        [$accion, $ordenId, $timestamp] = $parts;
        $ordenId = (int)$ordenId;
        
        // Verificar expiración (7 días)
        if (time() - (int)$timestamp > 7 * 24 * 3600) return false;
        
        // Verificar que la orden existe
        $orden = $this->ordenModel->obtenerDetalleOrden($ordenId);
        return $orden ? $ordenId : false;
    }
}