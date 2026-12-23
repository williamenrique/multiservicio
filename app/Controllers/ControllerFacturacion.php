<?php
// require_once dirname(__DIR__) . '/Helpers/IvaHelper.php';
if (!class_exists('IvaHelper')) {
    $__ivaHelper = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . 'IvaHelper.php';
    if (is_file($__ivaHelper)) {
        require_once $__ivaHelper;
    }
}

class ControllerFacturacion extends Controller {
    private $facturaModel;
    private $empresaModel;
    private $billingService;

    public function __construct() {
        AuthGuard::handle();
        $this->facturaModel = $this->model('Facturacion');
        $this->empresaModel = $this->model('Empresa');
        $this->billingService = new BillingService();
    }

    private function verifyCsrfToken(array $input = []): bool {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '') return false;
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $bodyToken = $input['csrf_token'] ?? ($_POST['csrf_token'] ?? '');
        $provided = is_string($headerToken) && $headerToken !== '' ? $headerToken : (is_string($bodyToken) ? $bodyToken : '');
        return $provided !== '' && hash_equals($sessionToken, $provided);
    }

    private function getRequestInput(): array {
        $raw = file_get_contents('php://input');
        $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($json) && !empty($json)) return $json;
        return is_array($_POST) ? $_POST : [];
    }

    public function index() {
        $config = $this->empresaModel->obtenerConfiguracion();
        $reportModel = $this->model('Reportes');
        $data = [
            'titulo' => 'Nueva Facturación',
            'iva_defecto' => IvaHelper::getRate(),
            'usuario_actual' => $_SESSION['user_nombre'],
            'user_role' => $_SESSION['user_role'],
            'user_staff_id' => $_SESSION['user_staff_id'] ?? null,
            'staff' => $reportModel->obtenerStaffSimple()
        ];
        if (isset($_GET['orden_id'])) {
            $ordenModel = $this->model('Orden');
            $orden = $ordenModel->obtenerDetalleParaFacturacion($_GET['orden_id']);
            if ($orden) {
                $orden->cliente_id = trim($orden->cliente_id ?? '');
                $borrador = $this->facturaModel->obtenerBorradorPorOrden($_GET['orden_id']);
                if ($borrador && !empty($borrador->observaciones)) {
                    $orden->observaciones_factura = $borrador->observaciones;
                }
                $orden->servicios_os = $ordenModel->obtenerServicios($_GET['orden_id']);
                $orden->repuestos_os = $ordenModel->obtenerRepuestos($_GET['orden_id']);
                $data['orden'] = $orden;
            }
        }
        $this->view('facturacion/index', $data);
    }

    public function buscarItems() {
        $term = $_GET['term'] ?? '';
        $facturaActualId = isset($_GET['factura_id']) ? (int)$_GET['factura_id'] : null;
        return $this->jsonResponse($this->facturaModel->buscarItems($term, $facturaActualId));
    }

    public function listarBorradores() {
        try {
            return $this->jsonResponse($this->facturaModel->obtenerBorradoresCompleto());
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerPorOrden($id) {
        try {
            $borrador = $this->facturaModel->obtenerBorradorPorOrden($id);
            if (!$borrador) return $this->jsonResponse(['success' => false, 'mensaje' => 'No hay borrador para esta orden'], 404);
            $ordenModel = $this->model('Orden');
            $orden = $ordenModel->obtenerDetalleParaFacturacion($id);
            if ($orden) {
                $borrador->iva_activo = (int)($orden->iva_activo ?? 0);
                $borrador->tasa_iva = (float)($orden->tasa_iva ?? IvaHelper::getRate());
            }
            return $this->jsonResponse(['success' => true, 'data' => $borrador]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerServiciosOrden($ordenId) {
        try {
            $ordenModel = $this->model('Orden');
            return $this->jsonResponse(['success' => true, 'data' => $ordenModel->obtenerServicios($ordenId)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerRepuestosOrden($ordenId) {
        try {
            $ordenModel = $this->model('Orden');
            return $this->jsonResponse(['success' => true, 'data' => $ordenModel->obtenerRepuestos($ordenId)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function actualizarEstadoServicio() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $servicioId = $input['servicio_id'] ?? null;
            $estado = $input['estado'] ?? null;
            if (!$servicioId || !$estado) return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            $estadosValidos = ['PENDIENTE', 'EN_PROCESO', 'COMPLETADO', 'CANCELADO'];
            if (!in_array($estado, $estadosValidos)) return $this->jsonResponse(['success' => false, 'mensaje' => 'Estado no válido'], 400);
            $ordenModel = $this->model('Orden');
            $resultado = $ordenModel->actualizarEstadoServicio($servicioId, $estado);
            if ($resultado) return $this->jsonResponse(['success' => true, 'mensaje' => 'Estado actualizado']);
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al actualizar'], 500);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function procesar() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            header('Content-Type: application/json');
            $input = $this->getRequestInput();
            if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
            try {
                $datos = $input;
                if (!$datos) throw new Exception('Payload inválido o vacío');
                if ($_SESSION['user_role'] === 'MECANICO') $datos['mecanico_id'] = $_SESSION['user_staff_id'];

                $datos['iva_activo'] = $datos['iva_activo'] ?? false;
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

                if (!empty($datos['orden_id']) && empty($datos['id_db'])) {
                    $borradorExistente = $this->facturaModel->obtenerBorradorPorOrden($datos['orden_id']);
                    if ($borradorExistente) $datos['id_db'] = $borradorExistente->id;
                }

                if (!empty($datos['orden_id'])) {
                    $dbCheck = new Database();
                    $dbCheck->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status IN ('COMPLETADO','CREDITO') AND id != :current_id");
                    $dbCheck->bind(':oid', $datos['orden_id']);
                    $dbCheck->bind(':current_id', $datos['id_db'] ?? 0);
                    if ($dbCheck->single()) throw new Exception("Error: Esta Orden de Servicio ya tiene una factura procesada o un crédito activo.");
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

                if (empty($datos['orden_id'])) {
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
                            $emailService = new \App\Services\EmailService();
                            $emailService->notificarFacturaDirecta($emailData);
                        }
                    } catch (\Throwable $e) { error_log('ControllerFacturacion: Error al enviar email de factura directa: ' . $e->getMessage()); }
                }

                return $this->jsonResponse(['success' => true, 'mensaje' => 'Venta realizada con éxito', 'venta_id' => $ventaId]);
            } catch (\Throwable $e) {
                error_log("FACTURACION::procesar FALLÓ: [" . $e->getMessage() . "]");
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al procesar la venta: ' . $e->getMessage()], 500);
            }
        }
    }

    /**
     * Sincroniza un borrador de factura.
     * - Si la factura es de origen TALLER (orden_id), sincroniza los ítems de vuelta a la OS
     *   para que OS y Facturación siempre tengan los mismos datos.
         * - Calcula IVA POR ÍTEM usando aplica_iva, iva_porcentaje, iva_monto del payload
         * - Persiste snapshot fiscal completo por línea: aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea
     */
    public function sincronizarBorrador() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            header('Content-Type: application/json');
            $input = $this->getRequestInput();
            if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
            try {
                $datos = $input;
                if (!$datos) throw new Exception('Payload inválido');

                $subtotal = 0;
                    $iva = 0.0;
                if (!empty($datos['items'])) {
                    foreach ($datos['items'] as $it) {
                            $precio = (float)($it['precio'] ?? 0);
                            $cantidad = (int)($it['cantidad'] ?? 0);
                            $sub = round($precio * $cantidad, 2);
                            $subtotal += $sub;

                            // IVA POR ÍTEM: usar aplica_iva (0/1) del payload
                            $aplicaIva = isset($it['aplica_iva']) ? (int)$it['aplica_iva'] : 0;
                            $ivaPct = isset($it['iva_porcentaje']) ? (float)$it['iva_porcentaje'] : 0;
                            $ivaMonto = isset($it['iva_monto']) ? (float)$it['iva_monto'] : 0;
                        
                            if ($aplicaIva === 1) {
                                if ($ivaMonto > 0) {
                                    $iva += $ivaMonto;
                                } elseif ($ivaPct > 0) {
                                    $iva += round($sub * ($ivaPct / 100), 2);
                                }
                            }
                    }
                }
                    $subtotal = round($subtotal, 2);
                    $iva = round($iva, 2);
                    $total = round($subtotal + $iva, 2);

                $ivaActivo = !empty($datos['iva_activo']);
                $tasaIva = isset($datos['tasa_iva']) && $datos['tasa_iva'] !== ''
                    ? (float)$datos['tasa_iva']
                    : IvaHelper::getRate();

                $pef = (float)($datos['pago_efectivo'] ?? 0);
                $ptra = (float)($datos['pago_transferencia'] ?? 0);
                $saldo = max(0, $total - ($pef + $ptra));

                    $totales = ['subtotal' => $subtotal, 'iva' => $iva, 'total' => $total, 'saldo' => $saldo];
                $datos['iva_activo'] = $ivaActivo ? 1 : 0;
                $datos['tasa_iva'] = $tasaIva;

                $ventaId = $this->facturaModel->guardarCabeceraVenta($datos, 'PENDIENTE', $totales, $_SESSION['user_id']);

                $db = new Database();
                $validProductIds = [];
                $validMecanicoIds = [];
                if (!empty($datos['items'])) {
                    $productIds = [];
                    foreach ($datos['items'] as $it) {
                        if (strtoupper($it['tipo'] ?? '') === 'PRODUCTO' && !empty($it['id'])) {
                            $productIds[] = (int)$it['id'];
                        }
                    }
                    if (!empty($productIds)) {
                        $in = implode(',', array_unique(array_map('intval', $productIds)));
                        $db->query("SELECT id FROM table_inventario WHERE id IN ($in)");
                        foreach ($db->resultSet() as $row) $validProductIds[(int)$row->id] = true;
                    }
                }
                if (!empty($datos['mecanico_id'])) {
                    $db->query("SELECT id FROM table_staff WHERE id = :mid");
                    $db->bind(':mid', $datos['mecanico_id']);
                    if ($db->single()) $validMecanicoIds[$datos['mecanico_id']] = true;
                }

                foreach ($datos['items'] ?? [] as $item) {
                    if (strtoupper($item['tipo'] ?? '') !== 'PRODUCTO' || empty($item['id']) || empty($item['proveedor_id'])) continue;
                    $db->query("SELECT id FROM table_stock_proveedor WHERE producto_id = :producto_id AND proveedor_id = :proveedor_id");
                    $db->bind(':producto_id', (int)$item['id']);
                    $db->bind(':proveedor_id', $item['proveedor_id']);
                    if (!$db->single()) throw new Exception('El origen seleccionado ya no está asociado a este artículo.');
                }

                $db->query("DELETE FROM table_facturas_detalle WHERE factura_id = :fid");
                $db->bind(':fid', $ventaId);
                $db->execute();

                if (!empty($datos['items'])) {
                    foreach ($datos['items'] as $item) {
                        $esProducto = (strtoupper($item['tipo'] ?? '') === 'PRODUCTO');
                        $productoIdRaw = ($esProducto && !empty($item['id'])) ? (int)$item['id'] : null;
                        $productoId = ($productoIdRaw !== null && isset($validProductIds[$productoIdRaw])) ? $productoIdRaw : null;
                        $proveedorId = $productoId ? trim((string)($item['proveedor_id'] ?? '')) : '';
                        $mecanicoIdRaw = !empty($datos['mecanico_id']) ? $datos['mecanico_id'] : null;
                        $mecanicoId = ($mecanicoIdRaw !== null && isset($validMecanicoIds[$mecanicoIdRaw])) ? $mecanicoIdRaw : null;

                        $costoUnitario = 0.0;
                        if ($productoId) $costoUnitario = $this->resolverCostoRealProducto($db, $productoId, $proveedorId !== '' ? $proveedorId : null);

                        $cantidad = (int)($item['cantidad'] ?? 0);
                        $precio = (float)($item['precio'] ?? 0);
                        $condicion = $item['condicion_item'] ?? ($esProducto ? 'NUEVO' : 'SERVICIO');
                        
                            // IVA POR ÍTEM: calcular subtotal_linea, iva_monto, total_linea
                            $aplicaIva = isset($item['aplica_iva']) ? (int)$item['aplica_iva'] : 0;
                        $ivaPct = isset($item['iva_porcentaje']) ? (float)$item['iva_porcentaje'] : 0;
                        $ivaMonto = isset($item['iva_monto']) ? (float)$item['iva_monto'] : 0;
                            $subtotalLinea = round($precio * $cantidad, 2);
                            if ($aplicaIva === 1) {
                                if ($ivaMonto == 0 && $ivaPct > 0) {
                                    $ivaMonto = round($subtotalLinea * ($ivaPct / 100), 2);
                                }
                            } else {
                                $ivaPct = 0;
                                $ivaMonto = 0;
                            }
                            $totalLinea = round($subtotalLinea + $ivaMonto, 2);

                        $db->query("INSERT INTO table_facturas_detalle
                                        (factura_id, producto_id, proveedor_id, mecanico_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, 
                                         aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea)
                                        VALUES (:fid, :pid, :prov, :mid, :desc, :cant, :pre, :costo, :cond, 
                                                :aplica_iva, :iva_pct, :iva_monto, :subtotal_linea, :total_linea)");
                        $db->bind(':fid', $ventaId);
                        $db->bind(':pid', $productoId);
                        $db->bind(':prov', $proveedorId !== '' ? $proveedorId : null);
                        $db->bind(':mid', $mecanicoId);
                        $db->bind(':desc', mb_strtoupper($item['nombre'] ?? 'ITEM', 'UTF-8'));
                        $db->bind(':cant', $cantidad);
                        $db->bind(':pre', $precio);
                        $db->bind(':costo', $costoUnitario);
                        $db->bind(':cond', $condicion);
                            $db->bind(':aplica_iva', $aplicaIva);
                        $db->bind(':iva_pct', $ivaPct);
                        $db->bind(':iva_monto', $ivaMonto);
                            $db->bind(':subtotal_linea', $subtotalLinea);
                            $db->bind(':total_linea', $totalLinea);
                        $db->execute();
                    }
                }

                // ─── SINCRONIZACIÓN INVERSA: Factura(TALLER) → Orden ───
                try {
                    if (!empty($datos['orden_id'])) {
                        $this->facturaModel->sincronizarOrdenDesdeBorradorFactura($ventaId);
                    }
                } catch (\Throwable $e) {
                    error_log("Sincronización inversa falló (Factura#{$ventaId} → OS#{$datos['orden_id']}): " . $e->getMessage());
                }

                return $this->jsonResponse(['success' => true, 'venta_id' => $ventaId]);
            } catch (\Throwable $e) {
                return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
            }
        }
    }

                    /**
                     * Actualiza el IVA de un ítem específico en un borrador de factura.
                     * Endpoint: POST /facturacion/actualizar-item-iva
                     * Payload: { factura_id, item_id, aplica_iva, iva_porcentaje }
                     */
                    public function actualizarItemIva() {
                        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                            return $this->jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
                        }
                        header('Content-Type: application/json');
                        $input = $this->getRequestInput();
                        if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        
                        try {
                            $facturaId = (int)($input['factura_id'] ?? 0);
                            $itemId = (int)($input['item_id'] ?? 0);
                            $aplicaIva = (int)($input['aplica_iva'] ?? 0);
                            $ivaPorcentaje = (float)($input['iva_porcentaje'] ?? 0);
            
                            if (!$facturaId || !$itemId) {
                                return $this->jsonResponse(['success' => false, 'error' => 'factura_id e item_id son requeridos'], 400);
                            }
            
                            $db = new Database();
            
                            // Obtener el ítem actual para recalcular
                            $db->query("SELECT precio_unitario, cantidad FROM table_facturas_detalle WHERE id = :item_id AND factura_id = :fid");
                            $db->bind(':item_id', $itemId);
                            $db->bind(':fid', $facturaId);
                            $item = $db->single();
            
                            if (!$item) {
                                return $this->jsonResponse(['success' => false, 'error' => 'Ítem no encontrado'], 404);
                            }
            
                            $precio = (float)$item->precio_unitario;
                            $cantidad = (int)$item->cantidad;
                            $subtotalLinea = round($precio * $cantidad, 2);
            
                            if ($aplicaIva === 1 && $ivaPorcentaje > 0) {
                                $ivaMonto = round($subtotalLinea * ($ivaPorcentaje / 100), 2);
                            } else {
                                $ivaPorcentaje = 0;
                                $ivaMonto = 0;
                            }
                            $totalLinea = round($subtotalLinea + $ivaMonto, 2);
            
                            // Actualizar el ítem
                            $db->query("UPDATE table_facturas_detalle 
                                        SET aplica_iva = :aplica_iva, iva_porcentaje = :iva_pct, iva_monto = :iva_monto,
                                            subtotal_linea = :subtotal_linea, total_linea = :total_linea
                                        WHERE id = :item_id AND factura_id = :fid");
                            $db->bind(':aplica_iva', $aplicaIva);
                            $db->bind(':iva_pct', $ivaPorcentaje);
                            $db->bind(':iva_monto', $ivaMonto);
                            $db->bind(':subtotal_linea', $subtotalLinea);
                            $db->bind(':total_linea', $totalLinea);
                            $db->bind(':item_id', $itemId);
                            $db->bind(':fid', $facturaId);
                            $db->execute();
            
                            // Recalcular totales de la cabecera
                            $db->query("SELECT 
                                            COALESCE(SUM(subtotal_linea), 0) as subtotal,
                                            COALESCE(SUM(iva_monto), 0) as iva_monto,
                                            COALESCE(SUM(total_linea), 0) as total
                                        FROM table_facturas_detalle WHERE factura_id = :fid");
                            $db->bind(':fid', $facturaId);
                            $totales = $db->single();
            
                            if ($totales) {
                                $db->query("UPDATE table_facturas SET subtotal = :sub, iva_monto = :iva, total = :total WHERE id = :fid");
                                $db->bind(':sub', (float)$totales->subtotal);
                                $db->bind(':iva', (float)$totales->iva_monto);
                                $db->bind(':total', (float)$totales->total);
                                $db->bind(':fid', $facturaId);
                                $db->execute();
                            }
            
                            return $this->jsonResponse([
                                'success' => true, 
                                'mensaje' => 'IVA actualizado',
                                'item' => [
                                    'id' => $itemId,
                                    'aplica_iva' => $aplicaIva,
                                    'iva_porcentaje' => $ivaPorcentaje,
                                    'iva_monto' => $ivaMonto,
                                    'subtotal_linea' => $subtotalLinea,
                                    'total_linea' => $totalLinea
                                ],
                                'totales' => $totales ? [
                                    'subtotal' => (float)$totales->subtotal,
                                    'iva_monto' => (float)$totales->iva_monto,
                                    'total' => (float)$totales->total
                                ] : null
                            ]);
            
                        } catch (\Throwable $e) {
                            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
                        }
                    }

    private function resolverCostoRealProducto($db, $productoId, $proveedorId = null) {
        if (empty($productoId)) return 0.0;
        if (!empty($proveedorId)) {
            $db->query("SELECT cd.costo_unitario FROM table_compras_detalle cd INNER JOIN table_compras c ON c.id = cd.compra_id WHERE cd.producto_id = :pid AND c.proveedor_id = :prov AND c.status IN ('PENDIENTE','PAGADO') AND cd.costo_unitario > 0 ORDER BY c.fecha DESC, cd.id DESC LIMIT 1");
            $db->bind(':pid', (int)$productoId);
            $db->bind(':prov', $proveedorId);
            $row = $db->single();
            if ($row && (float)$row->costo_unitario > 0) return (float)$row->costo_unitario;
        }
        $db->query("SELECT cd.costo_unitario FROM table_compras_detalle cd INNER JOIN table_compras c ON c.id = cd.compra_id WHERE cd.producto_id = :pid AND c.status IN ('PENDIENTE','PAGADO') AND cd.costo_unitario > 0 ORDER BY c.fecha DESC, cd.id DESC LIMIT 1");
        $db->bind(':pid', (int)$productoId);
        $row = $db->single();
        if ($row && (float)$row->costo_unitario > 0) return (float)$row->costo_unitario;
        return 0.0;
    }

    public function eliminarBorrador($id = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        try {
            if (!$id) return $this->jsonResponse(['success' => false, 'mensaje' => 'ID requerido'], 400);
            $db = new Database();
            $db->query("SELECT presupuesto_activo_id FROM table_facturas WHERE id = :id AND status = 'PENDIENTE'");
            $db->bind(':id', (int)$id);
            $factura = $db->single();
            if ($factura && !empty($factura->presupuesto_activo_id)) {
                try {
                    $presupuestoModel = $this->model('Presupuesto');
                    $presupuestoModel->liberarInventario((int)$factura->presupuesto_activo_id, $_SESSION['user_id'], 'BORRADOR_FACTURA_ELIMINADO');
                } catch (\Throwable $e) { error_log("Error liberando presupuesto al eliminar borrador: " . $e->getMessage()); }
            }
            $this->facturaModel->eliminarBorrador((int)$id);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Borrador eliminado']);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function generarPdfAjax($id = null) {
        try {
            if (!$id) return $this->jsonResponse(['success' => false, 'mensaje' => 'ID requerido'], 400);
            return $this->jsonResponse(['success' => true, 'pdf_url' => URLROOT . '/facturacion/imprimir/' . (int)$id]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function imprimir($id) {
        $venta = $this->facturaModel->obtenerVentaCompleta($id);
        if (!$venta) die("Factura no encontrada.");
        $tituloPestaña = 'FACTURA - ' . str_pad((string)$venta->id, 3, '0', STR_PAD_LEFT);
        $pdfService = new PdfService();
        $pdfService->generarDocumento('factura', [
            'titulo_pestaña' => $tituloPestaña,
            'titulo_documento' => 'Factura de Venta',
            'documento_id' => $tituloPestaña,
            'venta' => $venta
        ], $tituloPestaña . '.pdf');
        exit;
    }

    public function registrarAbono() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') return;
        header('Content-Type: application/json');
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        try {
            if (!$input || empty($input['venta_id']) || empty($input['monto'])) throw new Exception('Datos incompletos');
            $monto = (float)$input['monto'];
            $metodo = strtoupper($input['metodo'] ?? 'EFECTIVO');
            if ($monto <= 0) throw new Exception('El monto debe ser mayor a cero');
            if (!in_array($metodo, ['EFECTIVO', 'TRANSFERENCIA'])) throw new Exception('Método de pago no válido');
            $resultado = $this->billingService->registrarAbonoSeguro((int)$input['venta_id'], $monto, $metodo);
            if ($resultado) {
                logAction('FACTURACION', 'REGISTRAR_ABONO', "Abono de $" . number_format($monto, 2) . " a Factura #{$input['venta_id']} vía $metodo");
                try { $this->enviarNotificacionAbono((int)$input['venta_id'], $monto, $metodo); }
                catch (\Throwable $e) { error_log('Error enviando notificación de abono: ' . $e->getMessage()); }
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Abono registrado correctamente']);
            }
            throw new Exception('No se pudo registrar el abono');
        } catch (\Throwable $e) {
            error_log("Error en registrarAbono: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    private function enviarNotificacionAbono($facturaId, $monto, $metodo) {
        $db = new Database();
        $db->query("SELECT v.id, v.total, v.pago_efectivo, v.pago_transferencia, v.saldo_pendiente,
                        CONCAT('FAC-', LPAD(v.id, 3, '0')) as id_formateado,
                        COALESCE(vh.placa, v.placa) as placa, COALESCE(vh.modelo, v.modelo_vehiculo) as modelo_vehiculo,
                        c.nombre as cliente_nombre, c.email as cliente_email
                    FROM table_facturas v
                    LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                    LEFT JOIN table_clientes c ON v.cliente_id = c.id
                    WHERE v.id = :id");
        $db->bind(':id', $facturaId);
        $factura = $db->single();
        if (!$factura || empty($factura->cliente_email)) return;
        if (class_exists('\App\Services\EmailService')) {
            $emailService = new \App\Services\EmailService();
            if (method_exists($emailService, 'notificarAbonoRegistrado')) {
                $emailService->notificarAbonoRegistrado([
                    'cliente_nombre' => $factura->cliente_nombre, 'cliente_email' => $factura->cliente_email,
                    'factura_id' => $factura->id, 'id_formateado' => $factura->id_formateado,
                    'placa' => $factura->placa, 'modelo_vehiculo'=> $factura->modelo_vehiculo,
                    'monto_abono' => $monto, 'metodo_pago' => $metodo,
                    'total' => $factura->total, 'pago_efectivo' => $factura->pago_efectivo,
                    'pago_transferencia' => $factura->pago_transferencia, 'saldo_pendiente'=> $factura->saldo_pendiente,
                ]);
            }
        }
    }

    public function imprimirReciboAbono($id = null) {
        RoleGuard::hasAccess(['ADMINISTRADOR', 'CAJERO']);
        if (!$id) die("ID de abono no proporcionado.");
        $abono = $this->facturaModel->obtenerReciboAbono($id);
        if (!$abono) die("El abono #$id no existe.");
        $empresa = $this->empresaModel->obtenerConfiguracion();
        $tituloPestaña = 'RECIBO-ABONO-' . str_pad((string)$abono->abono_id, 4, '0', STR_PAD_LEFT);
        $pdfService = new PdfService();
        $pdfService->generarDocumento('recibo_abono', [
            'titulo_pestaña' => $tituloPestaña,
            'titulo_documento' => 'RECIBO DE ABONO',
            'documento_id' => $tituloPestaña,
            'empresa' => $empresa,
            'abono' => $abono
        ], $tituloPestaña . '.pdf');
        exit;
    }

    public function getAbonosFactura($facturaId = null) {
        try {
            RoleGuard::hasAccess(['ADMINISTRADOR', 'CAJERO']);
            if (!$facturaId) return $this->jsonResponse(['success' => false, 'mensaje' => 'ID requerido'], 400);
            return $this->jsonResponse(['success' => true, 'data' => $this->facturaModel->obtenerAbonosPorFactura($facturaId)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function actualizarEstadoGestion() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') return;
        header('Content-Type: application/json');
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        try {
            RoleGuard::hasAccess(['ADMINISTRADOR', 'CAJERO']);
            if (!$input || empty($input['factura_id']) || empty($input['estado'])) throw new Exception('Datos incompletos');
            $this->facturaModel->actualizarEstadoGestion((int)$input['factura_id'], $input['estado']);
            logAction('FACTURACION', 'ESTADO_GESTION', "Factura #{$input['factura_id']} → {$input['estado']}");
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Estado actualizado']);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function enviarRecordatorio() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') return;
        header('Content-Type: application/json');
        try {
            RoleGuard::hasAccess(['ADMINISTRADOR', 'CAJERO']);
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input || empty($input['factura_id'])) throw new Exception('ID de factura requerido');
            $db = new Database();
            $db->query("SELECT v.id, v.fecha, v.total, v.saldo_pendiente,
                            CONCAT('FAC-', LPAD(v.id, 3, '0')) as id_formateado,
                            COALESCE(vh.placa, v.placa) as placa, COALESCE(vh.modelo, v.modelo_vehiculo) as modelo_vehiculo,
                            c.nombre as cliente_nombre, c.email as cliente_email,
                            DATEDIFF(CURDATE(), DATE(v.fecha)) as dias_atraso
                        FROM table_facturas v
                        LEFT JOIN table_vehiculos vh ON v.placa = vh.placa
                        LEFT JOIN table_clientes c ON v.cliente_id = c.id
                        WHERE v.id = :id AND v.status = 'CREDITO' AND v.saldo_pendiente > 0.05");
            $db->bind(':id', (int)$input['factura_id']);
            $factura = $db->single();
            if (!$factura) throw new Exception('Factura no encontrada o ya está pagada');
            if (empty($factura->cliente_email)) throw new Exception('El cliente no tiene email registrado');
            if (class_exists('\App\Services\EmailService')) {
                $emailService = new \App\Services\EmailService();
                if (method_exists($emailService, 'enviarRecordatorioPago')) {
                    $emailService->enviarRecordatorioPago([
                        'cliente_nombre'  => $factura->cliente_nombre,
                        'cliente_email'   => $factura->cliente_email,
                        'factura_id'      => $factura->id,
                        'id_formateado'   => $factura->id_formateado,
                        'placa'           => $factura->placa,
                        'modelo_vehiculo' => $factura->modelo_vehiculo,
                        'total'           => $factura->total,
                        'saldo_pendiente' => $factura->saldo_pendiente,
                        'dias_atraso'     => $factura->dias_atraso,
                        'fecha_emision'   => $factura->fecha,
                    ]);
                } else throw new Exception('El sistema de email no tiene el método enviarRecordatorioPago');
            } else throw new Exception('El servicio de email no está disponible');
            logAction('FACTURACION', 'ENVIAR_RECORDATORIO', "Recordatorio enviado al cliente de Factura #{$input['factura_id']}");
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Recordatorio enviado al cliente']);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function alertasCredito() {
        try {
            RoleGuard::hasAccess(['ADMINISTRADOR']);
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
            RoleGuard::hasAccess(['ADMINISTRADOR']);
            $db = new Database();
            $db->query("SELECT COALESCE(SUM(v.saldo_pendiente), 0) as total_deuda, COUNT(DISTINCT v.cliente_id) as cantidad_deudores FROM table_facturas v WHERE v.status = 'CREDITO' AND v.saldo_pendiente > 0.05");
            $resumen = $db->single();
            $db->query("SELECT v.id, v.saldo_pendiente, v.fecha, COALESCE(c.nombre, 'SIN CLIENTE') as cliente_nombre, COALESCE(vh.placa, v.placa, '---') as placa, COALESCE(vh.modelo, v.modelo_vehiculo, 'N/A') as modelo_vehiculo FROM table_facturas v LEFT JOIN table_clientes c ON v.cliente_id = c.id LEFT JOIN table_vehiculos vh ON v.placa = vh.placa WHERE v.status = 'CREDITO' AND v.saldo_pendiente > 0.05 ORDER BY v.fecha DESC LIMIT 20");
            $lista = $db->resultSet();
            return $this->jsonResponse(['success' => true, 'data' => ['resumen' => ['total_deuda' => (float)($resumen->total_deuda ?? 0), 'cantidad_deudores' => (int)($resumen->cantidad_deudores ?? 0)], 'lista' => $lista ?: []]]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function getFacturasCliente($clienteId = null) {
        try {
            RoleGuard::hasAccess(['ADMINISTRADOR']);
            if (!$clienteId) return $this->jsonResponse(['success' => false, 'mensaje' => 'ID requerido'], 400);
            $facturas = $this->facturaModel->obtenerFacturasCreditoPorCliente($clienteId);
            if (empty($facturas)) {
                return $this->jsonResponse(['success' => true, 'data' => ['cliente' => null, 'facturas' => [], 'totales' => ['total_deuda' => 0, 'cantidad_facturas' => 0]]]);
            }
            $primera = $facturas[0];
            $cliente = ['id' => $clienteId, 'nombre' => $primera->cliente_nombre ?? 'SIN CLIENTE', 'telefono' => $primera->cliente_telefono ?? '', 'email' => $primera->cliente_email ?? ''];
            $totalDeuda = 0;
            foreach ($facturas as $f) $totalDeuda += (float)$f->saldo_pendiente;
            return $this->jsonResponse(['success' => true, 'data' => ['cliente' => $cliente, 'facturas' => $facturas, 'totales' => ['total_deuda' => $totalDeuda, 'cantidad_facturas' => count($facturas)]]]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function getItemsDevolucion($ventaId = null) {
        try {
            if (!$ventaId) return $this->jsonResponse(['success' => false, 'mensaje' => 'ID requerido'], 400);
            $db = new Database();
            $db->query("SELECT vd.id, vd.producto_id, vd.descripcion, vd.cantidad, vd.precio_unitario, vd.costo_unitario FROM table_facturas_detalle vd WHERE vd.factura_id = :vid AND vd.producto_id IS NOT NULL ORDER BY vd.id");
            $db->bind(':vid', (int)$ventaId);
            return $this->jsonResponse(['success' => true, 'items' => $db->resultSet() ?: []]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function listarDevoluciones() {
        try {
            $limit = (int)($_GET['limit'] ?? 10);
            $offset = (int)($_GET['offset'] ?? 0);
            $search = $_GET['q'] ?? null;
            $desde = $_GET['desde'] ?? null;
            $hasta = $_GET['hasta'] ?? null;
            $devolucionesModel = $this->model('Devoluciones');
            $result = $devolucionesModel->listarDevoluciones($limit, $offset, $search, $desde, $hasta);
            return $this->jsonResponse(['success' => true, 'data' => $result['data'], 'total' => $result['total'], 'totalFiltrados' => $result['total']]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function procesarDevolucion() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') return;
        header('Content-Type: application/json');
        $input = $this->getRequestInput();
        if (!$this->verifyCsrfToken($input)) return $this->jsonResponse(['success' => false, 'error' => 'CSRF inválido.'], 403);
        try {
            if (!$input || empty($input['venta_id']) || empty($input['detalle_id'])) throw new Exception('Datos incompletos para la devolución');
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
            $db = new Database();
            $db->query("SELECT COUNT(DISTINCT v.id) as total FROM table_facturas v LEFT JOIN table_facturas_detalle vd ON vd.factura_id = v.id WHERE v.status = 'PENDIENTE' AND (vd.id IS NOT NULL OR (v.placa IS NOT NULL AND v.placa != '') OR (v.cliente_id IS NOT NULL AND v.cliente_id != '') OR v.presupuesto_activo_id IS NOT NULL)");
            $row = $db->single();
            return $this->jsonResponse(['success' => true, 'total' => (int)($row->total ?? 0)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'total' => 0, 'error' => $e->getMessage()], 500);
        }
    }
}