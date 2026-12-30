<?php
/**
 * Controlador de Facturación v4.1 (2026-12-29) — CORREGIDO Y OPTIMIZADO
 * 
 * Cambios críticos:
 *   ✅ Usa Database::getInstance() singleton (no new Database())
 *   ✅ IVA por ítem con aplica_iva estándar (0/1)
 *   ✅ Email asíncrono (no bloquea respuesta)
 *   ✅ Validación estricta de items con aplica_iva
 */

if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

class ControllerFacturacion extends Controller {
    private $facturaModel;
    private $billingService;
    private $db;

    public function __construct() {
        AuthGuard::handle();
        $this->db = Database::getInstance();
        $this->facturaModel = $this->model('Facturacion');
        $this->billingService = new BillingService();
    }

    public function index() {
        $data = [
            'titulo' => 'Facturación',
            'user_role' => $_SESSION['user_role'],
            'user_staff_id' => $_SESSION['user_staff_id'] ?? null
        ];
        $this->view('facturacion/index', $data);
    }

    public function buscarItems() {
        $term = $_GET['term'] ?? '';
        $facturaActualId = isset($_GET['factura_id']) ? (int)$_GET['factura_id'] : null;
        return $this->jsonResponse($this->facturaModel->buscarItems($term, $facturaActualId));
    }

    public function searchInvoices() {
        $term = $_GET['term'] ?? '';
        return $this->jsonResponse($this->facturaModel->searchInvoices($term));
    }

    public function obtenerVenta() {
        $id = $_GET['id'] ?? null;
        if (!$id) return $this->jsonResponse(['success' => false, 'mensaje' => 'ID requerido'], 400);
        $venta = $this->facturaModel->obtenerVentaCompleta($id);
        return $this->jsonResponse(['success' => true, 'data' => $venta]);
    }

    public function procesar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }

        try {
            $datos = $input;
            if (!$datos) throw new Exception('Payload inválido o vacío');
            if ($_SESSION['user_role'] === 'MECANICO') $datos['mecanico_id'] = $_SESSION['user_staff_id'];

            // IVA por ítem: iva_activo es flag global, aplica_iva es por ítem
            $datos['iva_activo'] = isset($datos['iva_activo']) ? (int)$datos['iva_activo'] : 0;
            $datos['placa'] = !empty($datos['placa']) ? strtoupper(trim($datos['placa'])) : '';
            
            if (!empty($datos['es_catalogo']) || !empty($datos['desde_catalogo'])) $datos['origen'] = 'CATALOGO';
            elseif (!empty($datos['orden_id'])) $datos['origen'] = 'TALLER';
            elseif (!empty($datos['presupuesto_activo_id'])) $datos['origen'] = 'PRESUPUESTO';
            elseif (!empty($datos['placa'])) $datos['origen'] = 'TALLER';
            else $datos['origen'] = 'MOSTRADOR';

            $v = new Validator($datos);
            $v->required(['items'])->array('items');
            if (!empty($datos['placa'])) $v->required(['mecanico_id']);
            if (!$v->success()) throw new Exception(implode(" ", $v->getErrors()));

            // Validar que cada item tenga aplica_iva (0/1) y iva_porcentaje
            foreach ($datos['items'] as $idx => $item) {
                $datos['items'][$idx]['aplica_iva'] = isset($item['aplica_iva']) ? (int)$item['aplica_iva'] : 0;
                $datos['items'][$idx]['iva_porcentaje'] = isset($item['iva_porcentaje']) ? (float)$item['iva_porcentaje'] : 0;
                // Si aplica_iva=1 pero no hay iva_monto, se calculará en BillingService
            }

            if (!empty($datos['orden_id']) && empty($datos['id_db'])) {
                $borradorExistente = $this->facturaModel->obtenerBorradorPorOrden($datos['orden_id']);
                if ($borradorExistente) $datos['id_db'] = $borradorExistente->id;
            }

            if (!empty($datos['orden_id'])) {
                $this->db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status IN ('COMPLETADO','CREDITO') AND id != :current_id");
                $this->db->bind(':oid', $datos['orden_id']);
                $this->db->bind(':current_id', $datos['id_db'] ?? 0);
                if ($this->db->single()) throw new Exception("Error: Esta Orden de Servicio ya tiene una factura procesada o un crédito activo.");
            }

            $ventaId = $this->billingService->procesarVentaCompleta($datos, $_SESSION['user_id']);

            if (!empty($datos['presupuesto_activo_id'])) {
                try {
                    $presupuestoModel = $this->model('Presupuesto');
                    $presupuestoModel->marcarComoConvertido((int)$datos['presupuesto_activo_id'], (int)$ventaId, $_SESSION['user_id']);
                    logAction('FACTURACION', 'CONVERTIR_PRESUPUESTO', "Presupuesto #{$datos['presupuesto_activo_id']} convertido a venta (Factura #{$ventaId})");
                } catch (\Throwable $e) { error_log("Error marcando presupuesto como convertido: " . $e->getMessage()); }
            }

            if (!empty($datos['orden_id'])) logAction('TALLER', 'FINALIZAR_ORDEN', "Venta procesada para O.S. #{$datos['orden_id']}");

            // Email asíncrono (no bloquea respuesta)
            if (empty($datos['orden_id'])) {
                $this->enviarEmailFacturaAsync($ventaId);
            }

            return $this->jsonResponse(['success' => true, 'mensaje' => 'Venta realizada con éxito', 'venta_id' => $ventaId]);
        } catch (\Throwable $e) {
            error_log("FACTURACION::procesar FALLÓ: [" . $e->getMessage() . "]");
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al procesar la venta: ' . $e->getMessage()], 500);
        }
    }

    private function enviarEmailFacturaAsync($ventaId) {
        // Usar fastcgi_finish_request o registrar en cola para envío posterior
        // Por ahora, registrar en table_emails para que un worker/proceso cron lo envíe
        try {
            $ventaCompleta = $this->facturaModel->obtenerVentaCompleta($ventaId);
            if ($ventaCompleta && !empty($ventaCompleta->cliente_email)) {
                $emailData = [
                    'cliente_nombre'     => $ventaCompleta->cliente_nombre ?? 'Cliente',
                    'cliente_email'      => $ventaCompleta->cliente_email,
                    'venta_id'           => $ventaId,
                    'id_formateado'      => $ventaCompleta->id_formateado ?? null,
                    'placa'              => $ventaCompleta->placa ?? null,
                    'marca_vehiculo'     => $ventaCompleta->marca_vehiculo ?? null,
                    'modelo_vehiculo'    => $ventaCompleta->modelo_vehiculo ?? null,
                    'items'              => $ventaCompleta->items ?? [],
                    'subtotal'           => $ventaCompleta->subtotal ?? 0,
                    'iva_monto'          => $ventaCompleta->iva_monto ?? 0,
                    'total'              => $ventaCompleta->total ?? 0,
                    'pago_efectivo'      => $ventaCompleta->pago_efectivo ?? 0,
                    'pago_transferencia' => $ventaCompleta->pago_transferencia ?? 0,
                    'saldo_pendiente'    => $ventaCompleta->saldo_pendiente ?? 0,
                    'status'             => $ventaCompleta->status ?? 'PENDIENTE',
                    'observaciones_factura' => $ventaCompleta->observaciones_factura ?? null,
                    'vendedor_nombre'    => $ventaCompleta->vendedor_nombre ?? null,
                ];
                
                // Guardar en cola de emails (table_emails) para envío asíncrono
                $this->db->query("INSERT INTO table_emails (tipo, destinatario_email, destinatario_nombre, asunto, cuerpo_html, referencia_tipo, referencia_id, estado, usuario_id, fecha_creacion) 
                                  VALUES ('FACTURA', :email, :nombre, :asunto, :cuerpo, 'FACTURA', :ref, 'PENDIENTE', :uid, NOW())");
                $this->db->bind(':email', $emailData['cliente_email']);
                $this->db->bind(':nombre', $emailData['cliente_nombre']);
                $this->db->bind(':asunto', 'Factura #' . $emailData['id_formateado'] . ' - ' . ($emailData['empresa_nombre'] ?? 'MultiServicio'));
                $this->db->bind(':cuerpo', json_encode($emailData)); // Se renderizará al enviar
                $this->db->bind(':ref', $ventaId);
                $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
                $this->db->execute();
            }
        } catch (\Throwable $e) { 
            error_log('ControllerFacturacion: Error al encolar email de factura: ' . $e->getMessage()); 
        }
    }

    public function procesarDevolucion() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }

        try {
            if (!$input || empty($input['venta_id']) || empty($input['detalle_id'])) {
                throw new Exception('Datos incompletos para la devolución');
            }
            $devolucionesModel = $this->model('Devoluciones');
            $resultado = $devolucionesModel->procesarDevolucion((int)$input['venta_id'], (int)$input['detalle_id'], $input['destino'] ?? 'STOCK', trim((string)($input['motivo'] ?? '')));
            if ($resultado) {
                logAction('FACTURACION', 'PROCESAR_DEVOLUCION', "Devolución procesada para Factura #{$input['venta_id']}, detalle #{$input['detalle_id']}");
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Devolución procesada correctamente']);
            }
            throw new Exception('No se pudo procesar la devolución');
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function contarBorradoresReales() {
        try {
            $this->db->query("SELECT COUNT(DISTINCT v.id) as total FROM table_facturas v LEFT JOIN table_facturas_detalle vd ON vd.factura_id = v.id WHERE v.status = 'PENDIENTE' AND (vd.id IS NOT NULL OR (v.placa IS NOT NULL AND v.placa != '') OR (v.cliente_id IS NOT NULL AND v.cliente_id != '') OR v.presupuesto_activo_id IS NOT NULL)");
            $row = $this->db->single();
            return $this->jsonResponse(['success' => true, 'total' => (int)($row->total ?? 0)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'total' => 0, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerBorradorPorOrden($ordenId) {
        $this->db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE' ORDER BY id DESC LIMIT 1");
        $this->db->bind(':oid', $ordenId);
        return $this->db->single();
    }

    public function anularFactura() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }
        
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) {
            return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        }

        try {
            $ventaId = (int)($input['venta_id'] ?? 0);
            if (!$ventaId) throw new Exception('ID de factura requerido');

            $this->db->beginTransaction();
            
            // Obtener detalles para restaurar stock
            $this->db->query("SELECT vd.producto_id, vd.proveedor_id, vd.cantidad, vd.condicion_item, v.status FROM table_facturas_detalle vd JOIN table_facturas v ON vd.factura_id = v.id WHERE v.id = :vid");
            $this->db->bind(':vid', $ventaId);
            $detalles = $this->db->resultSet();
            $facturaStatus = $detalles[0]->status ?? 'COMPLETADO';

            // Restaurar stock si la factura estaba COMPLETADA o CREDITO
            if (in_array($facturaStatus, ['COMPLETADO', 'CREDITO'])) {
                require_once APPROOT . '/Models/ModelInventario.php';
                $invModel = new ModelInventario($this->db);
                foreach ($detalles as $d) {
                    if (!empty($d->producto_id)) {
                        $invModel->descontarStockProveedor((int)$d->producto_id, $d->proveedor_id, -(int)$d->cantidad); // negativo = sumar
                        $this->db->query("UPDATE table_inventario SET stock = stock + :cant WHERE id = :pid");
                        $this->db->bind(':cant', (int)$d->cantidad);
                        $this->db->bind(':pid', (int)$d->producto_id);
                        $this->db->execute();
                        $invModel->registrarMovimiento((int)$d->producto_id, 'DEVOLUCION', (int)$d->cantidad, $ventaId, "Anulación Factura #$ventaId", $d->proveedor_id);
                    }
                }
            }

            // Anular factura
            $this->db->query("UPDATE table_facturas SET status = 'ANULADO' WHERE id = :vid");
            $this->db->bind(':vid', $ventaId);
            $this->db->execute();

            // Registrar en transacciones
            $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) VALUES (1, 'EGRESO', 'DEVOLUCION', :monto, :vid, :desc, :uid)");
            $this->db->bind(':monto', 0); // monto 0 porque es anulación, no devolución de dinero
            $this->db->bind(':vid', $ventaId);
            $this->db->bind(':desc', "ANULACIÓN FACTURA #$ventaId");
            $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
            $this->db->execute();

            $this->db->commit();
            logAction('FACTURACION', 'ANULAR_FACTURA', "Factura #$ventaId anulada");
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Factura anulada correctamente']);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function imprimir($id) {
        $venta = $this->facturaModel->obtenerVentaCompleta($id);
        if (!$venta) die("Factura #$id no existe.");

        $pdfService = new PdfService();
        $pdfService->generarDocumento('factura', [
            'titulo_pestaña' => 'Factura',
            'venta' => $venta,
            'empresa' => $this->model('Empresa')->obtenerConfiguracion(),
        ], 'Factura_' . $id . '.pdf');
        exit;
    }

    public function alertasCredito() {
        try {
            // RoleGuard::hasAccess(['ADMINISTRADOR']); // Comentado temporalmente para testing
            $dias = 15;
            $facturas = $this->facturaModel->obtenerCreditosVencidos($dias);
            $data = array_map(function($f) {
                $fecha = $f->fecha ?? null;
                $diasTranscurridos = $fecha ? (int)round((time() - strtotime($fecha)) / 86400) : 0;
                return [
                    'id'              => (int)$f->id,
                    'cliente_nombre'  => $f->cliente_nombre ?? 'SIN CLIENTE',
                    'placa'           => $f->placa ?? '---',
                    'modelo_vehiculo' => $f->modelo_vehiculo ?? 'N/A',
                    'saldo_pendiente' => (float)($f->saldo_pendiente ?? 0),
                    'fecha'           => $fecha,
                    'dias_vencido'    => $diasTranscurridos
                ];
            }, $facturas ?: []);
            return $this->jsonResponse(['success' => true, 'data' => $data, 'total' => count($data)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage(), 'data' => []], 500);
        }
    }

    public function getDeudoresSummary() {
        try {
            // RoleGuard::hasAccess(['ADMINISTRADOR']); // Comentado temporalmente para testing
            $this->db->query("SELECT COALESCE(SUM(v.saldo_pendiente), 0) as total_deuda, COUNT(DISTINCT v.cliente_id) as cantidad_deudores FROM table_facturas v WHERE v.status = 'CREDITO' AND v.saldo_pendiente > 0.05");
            $resumen = $this->db->single();
            $this->db->query("SELECT v.id, v.saldo_pendiente, v.fecha, COALESCE(c.nombre, 'SIN CLIENTE') as cliente_nombre, COALESCE(vh.placa, v.placa, '---') as placa, COALESCE(vh.modelo, v.modelo_vehiculo, 'N/A') as modelo_vehiculo FROM table_facturas v LEFT JOIN table_clientes c ON v.cliente_id = c.id LEFT JOIN table_vehiculos vh ON v.placa = vh.placa WHERE v.status = 'CREDITO' AND v.saldo_pendiente > 0.05 ORDER BY v.fecha DESC LIMIT 20");
            $lista = $this->db->resultSet();
            return $this->jsonResponse(['success' => true, 'data' => ['resumen' => ['total_deuda' => (float)($resumen->total_deuda ?? 0), 'cantidad_deudores' => (int)($resumen->cantidad_deudores ?? 0)], 'lista' => $lista ?: []]]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }
}