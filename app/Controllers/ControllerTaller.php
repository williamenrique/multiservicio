<?php
class ControllerTaller extends Controller {
    private $ordenModel;
    private $vehiculoModel;

    public function __construct() {
        AuthGuard::handle();
        $this->ordenModel = $this->model('Orden');
        $this->vehiculoModel = $this->model('Vehiculo');
    }

    public function index() {
        $ordenesActivas = $this->ordenModel->obtenerOrdenesActivas();
        $resumen = $this->ordenModel->obtenerResumenTaller();
        $this->view('taller/index', [
            'titulo' => 'Panel Operativo del Taller',
            'ordenes' => $ordenesActivas,
            'stats' => $resumen
        ]);
    }

    public function nuevaOrden() {
        $reportModel = $this->model('Reportes');

        $data = [
            'titulo' => 'Nueva Orden de Servicio',
            'staff' => $reportModel->obtenerStaffSimple(),
            'vehiculo' => null,
            'cliente' => null,
            'ultimo_kilometraje' => null
        ];

        $placa = isset($_GET['placa']) ? strtoupper(trim($_GET['placa'])) : '';
        if (!empty($placa)) {
            $vehiculo = $this->vehiculoModel->buscarPorPlaca($placa);
            if ($vehiculo) {
                $data['vehiculo'] = $vehiculo;
                $resKm = $this->ordenModel->obtenerUltimoKilometrajePorPlaca($placa);
                $data['ultimo_kilometraje'] = $resKm ? $resKm->kilometraje : null;
                $clienteModel = $this->model('Cliente');
                if ($vehiculo->cliente_id) {
                    $data['cliente'] = $clienteModel->obtenerPorId($vehiculo->cliente_id);
                }
            }
        }

        $this->view('taller/nueva_orden', $data);
    }

    public function cerradas() {
        $this->view('taller/cerradas', [
            'titulo' => 'Historial de Órdenes Finalizadas'
        ]);
    }

    public function imprimir($id) {
        $db = new Database();
        $db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status IN ('COMPLETADO', 'CREDITO') ORDER BY id DESC LIMIT 1");
        $db->bind(':oid', $id);
        $facturaAsociada = $db->single();

        if ($facturaAsociada) {
            redirect('facturacion/imprimir/' . $facturaAsociada->id);
        } else {
            $orden = $this->ordenModel->obtenerDetalleOrden($id);

            if (!$orden) {
                die("La orden de servicio #$id no existe.");
            }

            $orden->fecha_entrada = $orden->fecha_ingreso;
            $orden->observaciones_entrada = $orden->diagnostico_entrada;
            $orden->checklist = $this->ordenModel->obtenerChecklist($id);
            $orden->servicios = $this->ordenModel->obtenerServicios($id);
            $orden->items = $this->ordenModel->obtenerItemsOrden($id);

            $empresa = $this->model('Empresa')->obtenerConfiguracion();

            $pdfService = new PdfService();
            $pdfService->generarDocumento('orden', [
                'titulo_pestaña' => 'Orden de Servicio',
                'orden' => $orden,
                'empresa' => $empresa,
            ], 'Orden_Servicio_' . $id . '.pdf');
            exit;
        }
    }

    public function listarCerradas() {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $search = trim((string)($_GET['q'] ?? ''));

        $ordenes = $this->ordenModel->obtenerOrdenesCerradas(500, 0, $search !== '' ? $search : null) ?: [];
        foreach ($ordenes as &$ord) {
            $ord->es_factura_directa = false;
            $ord->codigo_display = '#' . $ord->id;
            $ord->fecha_referencia = $ord->fecha_entrega_real ?: $ord->fecha_ingreso;
        }
        unset($ord);

        $db = new Database();
        $sqlFac = "SELECT f.id, f.fecha, f.placa, f.total, f.status, f.origen, f.observaciones,
                          v.marca, v.modelo,
                          COALESCE(c.nombre, 'CLIENTE MOSTRADOR') AS cliente_nombre,
                          COALESCE(s.nombre, u.username, 'MOSTRADOR') AS mecanico_nombre
                   FROM table_facturas f
                   LEFT JOIN table_vehiculos v ON f.placa = v.placa
                   LEFT JOIN table_clientes c ON f.cliente_id = c.id
                   LEFT JOIN table_usuarios u ON f.usuario_id = u.id
                   LEFT JOIN table_staff s ON u.staff_id = s.id
                   WHERE f.orden_id IS NULL
                     AND f.placa IS NOT NULL AND f.placa != ''
                     AND f.status IN ('COMPLETADO', 'CREDITO')";

        $params = [];
        if ($search !== '') {
            $sqlFac .= " AND (f.id LIKE :q1 OR f.placa LIKE :q2 OR c.nombre LIKE :q3 OR f.observaciones LIKE :q4)";
            $like = "%{$search}%";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        $sqlFac .= " ORDER BY f.fecha DESC, f.id DESC";

        $db->query($sqlFac);
        foreach ($params as $k => $v) {
            $db->bind($k, $v);
        }
        $facturasDirectas = $db->resultSet() ?: [];

        foreach ($facturasDirectas as &$fd) {
            $fd->es_factura_directa = true;
            $fd->codigo_display = 'FAC-' . str_pad($fd->id, 4, '0', STR_PAD_LEFT);
            $fd->fecha_referencia = $fd->fecha;
            $fd->fecha_entrega_real = $fd->fecha;
        }
        unset($fd);

        $combinado = array_merge($ordenes, $facturasDirectas);
        usort($combinado, function($a, $b) {
            return strtotime($b->fecha_referencia ?? '1970-01-01') - strtotime($a->fecha_referencia ?? '1970-01-01');
        });

        $totalFiltrados = count($combinado);
        $pagina = array_slice($combinado, max(0, $offset), max(1, $limit));

        return $this->jsonResponse([
            'success' => true,
            'data' => $pagina,
            'total' => $totalFiltrados,
            'totalFiltrados' => $totalFiltrados
        ]);
    }

    public function listarVehiculosCerrados() {
        $limit  = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
        $search = trim((string)($_GET['q'] ?? ''));
        $search = $search !== '' ? $search : null;

        try {
            $vehiculos = $this->ordenModel->obtenerVehiculosConCerradas($limit, $offset, $search);
            $total = $this->ordenModel->contarVehiculosConCerradas($search);

            return $this->jsonResponse([
                'success' => true,
                'data' => $vehiculos ?: [],
                'total' => $total,
                'totalFiltrados' => $total
            ]);
        } catch (Throwable $e) {
            error_log('Error en Taller@listarVehiculosCerrados: ' . $e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'mensaje' => 'Error al consultar vehículos con órdenes cerradas'
            ], 500);
        }
    }

    public function historial($tipo = 'placa', $valor = '') {
        if (empty($valor)) {
            $valor = $tipo;
            $tipo = 'placa';
        }

        $titulo = "Historial";
        $vehiculo = null;
        $entidad = null;
        $historial = [];
        $movimientosAdicionales = [];

        switch (strtoupper($tipo)) {
            case 'MECANICO':
                $staffModel = $this->model('Personal');
                $entidad = $staffModel->obtenerPorId($valor);
                $historial = $this->ordenModel->obtenerHistorialExtendido('MECANICO', $valor);
                $titulo = "Órdenes del Técnico: " . ($entidad->nombre ?? 'Desconocido');
                break;

            case 'CLIENTE':
                $clienteModel = $this->model('Cliente');
                $entidad = $clienteModel->obtenerPorId($valor);
                $historial = $this->ordenModel->obtenerHistorialExtendido('CLIENTE', $valor);
                $titulo = "Historial del Cliente: " . ($entidad->nombre ?? 'Desconocido');
                break;

            case 'ORDEN':
                $db = new Database();
                $db->query("SELECT placa FROM table_ordenes_servicio WHERE id = :id");
                $db->bind(':id', $valor);
                $res = $db->single();
                if ($res) redirect("taller/historial/placa/{$res->placa}");
                break;

            default:
                $vehiculo = $this->vehiculoModel->buscarPorPlaca($valor);
                $historial = $vehiculo ? $this->vehiculoModel->obtenerHistorial($vehiculo->placa) : [];
                $titulo = "Hoja de Vida: " . strtoupper($valor);
                break;
        }

        $facturasPorOrden = [];
        if ($vehiculo && strtoupper($tipo) === 'PLACA') {
            $placaUpper = strtoupper(trim($vehiculo->placa));
            $db = new Database();
            $facturaModel = $this->model('Facturacion');

            $db->query("SELECT id, orden_id, origen, status, total, saldo_pendiente, observaciones, fecha
                        FROM table_facturas
                        WHERE placa = :placa AND status != 'PENDIENTE'
                        ORDER BY fecha DESC, id DESC");
            $db->bind(':placa', $placaUpper);
            foreach ($db->resultSet() ?: [] as $f) {
                $detalle = $facturaModel->obtenerVentaCompleta($f->id);
                $f->items = $detalle->items ?? [];
                if (!empty($f->orden_id)) {
                    $facturasPorOrden[(int)$f->orden_id] = $f;
                } else {
                    $movimientosAdicionales[] = (object)[
                        'fecha'   => $f->fecha,
                        'tipo'    => 'FACTURA DIRECTA',
                        'codigo'  => 'FAC-' . str_pad($f->id, 4, '0', STR_PAD_LEFT),
                        'estado'  => $f->status,
                        'resumen' => ($f->origen ?: 'MOSTRADOR') . (!empty($f->observaciones) ? ' · ' . $f->observaciones : ''),
                        'monto'   => (float)$f->total,
                        'url'     => URLROOT . '/facturas/ver/' . $f->id
                    ];
                }
            }

            $db->query("SELECT id, numero, estado, total, observaciones, fecha_creacion
                        FROM table_presupuestos
                        WHERE vehiculo_placa = :placa
                        ORDER BY fecha_creacion DESC, id DESC");
            $db->bind(':placa', $placaUpper);
            foreach ($db->resultSet() ?: [] as $p) {
                $movimientosAdicionales[] = (object)[
                    'fecha'   => $p->fecha_creacion,
                    'tipo'    => 'PRESUPUESTO',
                    'codigo'  => $p->numero ?: ('PRE-' . $p->id),
                    'estado'  => $p->estado,
                    'resumen' => $p->observaciones ?: 'Presupuesto de vehículo',
                    'monto'   => (float)$p->total,
                    'url'     => URLROOT . '/presupuesto/ver/' . $p->id
                ];
            }

            $db->query("SELECT id, factura_original_id, tipo_garantia, motivo, monto_total, fecha
                        FROM table_garantias
                        WHERE placa = :placa
                        ORDER BY fecha DESC, id DESC");
            $db->bind(':placa', $placaUpper);
            foreach ($db->resultSet() ?: [] as $g) {
                $movimientosAdicionales[] = (object)[
                    'fecha'   => $g->fecha,
                    'tipo'    => 'GARANTÍA',
                    'codigo'  => 'GAR-' . str_pad($g->id, 4, '0', STR_PAD_LEFT),
                    'estado'  => $g->tipo_garantia,
                    'resumen' => 'Ref. FAC-' . str_pad($g->factura_original_id, 4, '0', STR_PAD_LEFT) . ' · ' . ($g->motivo ?: 'Garantía'),
                    'monto'   => (float)($g->monto_total ?? 0),
                    'url'     => URLROOT . '/garantia/detalle/' . $g->id
                ];
            }

            $db->query("SELECT d.id, d.factura_id, d.descripcion, d.cantidad, d.monto_devuelto, d.destino, d.motivo, d.fecha
                        FROM table_devoluciones d
                        INNER JOIN table_facturas f ON d.factura_id = f.id
                        WHERE f.placa = :placa
                        ORDER BY d.fecha DESC, d.id DESC");
            $db->bind(':placa', $placaUpper);
            foreach ($db->resultSet() ?: [] as $d) {
                $movimientosAdicionales[] = (object)[
                    'fecha'   => $d->fecha,
                    'tipo'    => 'DEVOLUCIÓN',
                    'codigo'  => 'DEV-' . str_pad($d->id, 4, '0', STR_PAD_LEFT),
                    'estado'  => $d->destino ?: 'STOCK',
                    'resumen' => ($d->cantidad ? $d->cantidad . 'x ' : '') . ($d->descripcion ?: 'Ítem') . ($d->motivo ? ' · ' . $d->motivo : ''),
                    'monto'   => (float)($d->monto_devuelto ?? 0),
                    'url'     => URLROOT . '/devoluciones/detalle/' . $d->id
                ];
            }

            usort($movimientosAdicionales, function($a, $b) {
                return strtotime($b->fecha ?? '1970-01-01') - strtotime($a->fecha ?? '1970-01-01');
            });
        }

        if (!empty($historial)) {
            $facturaModel = $this->model('Facturacion');
            $db = new Database();
            foreach ($historial as &$itemH) {
                $itemH->checklist_data = $this->ordenModel->obtenerChecklist($itemH->id);
                $facVinculada = $facturasPorOrden[(int)$itemH->id] ?? null;
                $itemH->factura_vinculada = $facVinculada;
                $itemH->items_facturados = [];

                if ($facVinculada) {
                    $itemH->items_facturados = $facVinculada->items ?? [];
                } else {
                    $db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status != 'ANULADO' ORDER BY id DESC LIMIT 1");
                    $db->bind(':oid', $itemH->id);
                    $resFac = $db->single();
                    if ($resFac) {
                        $vDetalle = $facturaModel->obtenerVentaCompleta($resFac->id);
                        $itemH->items_facturados = $vDetalle->items ?? [];
                    }
                }
            }
            unset($itemH);
        }

        $this->view('taller/historial', [
            'titulo'                  => $titulo,
            'vehiculo'                => $vehiculo,
            'entidad'                 => $entidad,
            'historial'               => $historial,
            'movimientos_adicionales' => $movimientosAdicionales,
            'tipo'                    => strtoupper($tipo)
        ]);
    }

    public function buscar() {
        $term = trim($_GET['q'] ?? '');
        if (strlen($term) < 2) return $this->jsonResponse(['success' => true, 'results' => []]);

        $db = new Database();
        $results = [];

        $db->query("SELECT id, placa FROM table_ordenes_servicio WHERE id LIKE :term1 OR placa LIKE :term2 LIMIT 3");
        $db->bind(':term1', "%$term%");
        $db->bind(':term2', "%$term%");
        foreach ($db->resultSet() as $r) {
            $results[] = ['id' => $r->id, 'tipo' => 'orden', 'title' => "Orden #{$r->id}", 'subtitle' => "Placa vinculada: {$r->placa}", 'icon' => 'file-text'];
        }

        $db->query("SELECT id, nombre FROM table_clientes WHERE nombre LIKE :term1 OR id LIKE :term2 LIMIT 3");
        $db->bind(':term1', "%$term%");
        $db->bind(':term2', "%$term%");
        foreach ($db->resultSet() as $r) {
            $results[] = ['id' => $r->id, 'tipo' => 'cliente', 'title' => $r->nombre, 'subtitle' => "Cliente ID: {$r->id}", 'icon' => 'user'];
        }

        $db->query("SELECT id, nombre FROM table_staff WHERE cargo LIKE '%MECANICO%' AND (nombre LIKE :term1 OR id LIKE :term2) LIMIT 3");
        $db->bind(':term1', "%$term%");
        $db->bind(':term2', "%$term%");
        foreach ($db->resultSet() as $r) {
            $results[] = ['id' => $r->id, 'tipo' => 'mecanico', 'title' => $r->nombre, 'subtitle' => "Mecánico", 'icon' => 'user'];
        }

        $db->query("SELECT placa, marca, modelo, anio, cliente_id FROM table_vehiculos WHERE placa LIKE :term1 LIMIT 5");
        $db->bind(':term1', "%$term%");
        foreach ($db->resultSet() as $r) {
            $results[] = ['id' => $r->placa, 'tipo' => 'placa', 'title' => $r->placa, 'subtitle' => "{$r->marca} {$r->modelo} ({$r->anio})", 'icon' => 'truck'];
        }

        return $this->jsonResponse(['success' => true, 'results' => $results]);
    }

    public function guardarOrden() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['mecanico_id']) && $_SESSION['user_role'] === 'MECANICO') {
                $input['mecanico_id'] = $_SESSION['user_staff_id'];
            }

            $vehiculo = $this->vehiculoModel->buscarPorPlaca($input['placa']);

            if (!$vehiculo) {
                $clienteModel = $this->model('Cliente');
                if (!$clienteModel->obtenerPorId($input['cliente_id'])) {
                    return $this->jsonResponse(['success' => false, 'error' => "El cliente con ID {$input['cliente_id']} no existe. Por favor, regístrelo primero en el módulo de Clientes."], 404);
                }
                if (!$this->vehiculoModel->registrar($input)) {
                    return $this->jsonResponse(['success' => false, 'error' => "Error al registrar el vehículo."]);
                }
            } else {
                $input['cliente_id'] = $vehiculo->cliente_id;
            }

            $input['placa'] = strtoupper(trim($input['placa']));
            $ordenId = $this->ordenModel->crear($input);

            if ($ordenId) {
                if (!empty($input['checklist'])) {
                    $this->ordenModel->guardarChecklist($ordenId, $input['checklist']);
                }

                if (!empty($input['servicios'])) {
                    $this->ordenModel->guardarServicios($ordenId, $input['servicios']);
                }

                if (!empty($input['items'])) {
                    $this->sincronizarItemsOrden($ordenId, $input);
                }

                if (!empty($input['presupuesto_activo_id'])) {
                    try {
                        $presupuestoModel = $this->model('Presupuesto');
                        $presupuestoModel->iniciarProceso((int)$input['presupuesto_activo_id'], false);
                        logAction('TALLER', 'ANEXAR_PRESUPUESTO', "Presupuesto #{$input['presupuesto_activo_id']} anexado a O.S. #{$ordenId}");
                    } catch (\Exception $e) {
                        error_log("Error anexando presupuesto a OS #{$ordenId}: " . $e->getMessage());
                    }
                }

                logAction('TALLER', 'CREATE_OS', "Nueva O.S. #$ordenId para placa {$input['placa']}");

                return $this->jsonResponse(['success' => true, 'id' => $ordenId, 'mensaje' => 'Orden creada correctamente']);
            }
            return $this->jsonResponse(['success' => false, 'error' => 'No se pudo crear la orden']);
        }
    }

    private function sincronizarItemsOrden($ordenId, $input) {
        try {
            $modelFacturacion = $this->model('Facturacion');

            $db = new Database();
            $db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE' LIMIT 1");
            $db->bind(':oid', $ordenId);
            $borradorExistente = $db->single();
            $facturaId = $borradorExistente ? $borradorExistente->id : null;

            $subtotal = 0;
                $iva = 0.0;
            $itemsArr = $input['items'] ?? [];
            foreach ($itemsArr as $item) {
                    $precio = (float)($item['precio'] ?? 0);
                    $cantidad = (int)($item['cantidad'] ?? 0);
                    $sub = round($precio * $cantidad, 2);
                    $subtotal += $sub;

                    // IVA POR ÍTEM: usar aplica_iva (0/1) del payload
                    $aplicaIva = isset($item['aplica_iva']) ? (int)$item['aplica_iva'] : 0;
                    $ivaPct = isset($item['iva_porcentaje']) ? (float)$item['iva_porcentaje'] : 0;
                    $ivaMonto = isset($item['iva_monto']) ? (float)$item['iva_monto'] : 0;
                
                    if ($aplicaIva === 1) {
                        if ($ivaMonto > 0) {
                            $iva += $ivaMonto;
                        } elseif ($ivaPct > 0) {
                            $iva += round($sub * ($ivaPct / 100), 2);
                        }
                    }
            }
                $subtotal = round($subtotal, 2);
                $iva = round($iva, 2);
                $total = round($subtotal + $iva, 2);

            $mecanicoIdSanitizado = !empty($input['mecanico_id']) ? $input['mecanico_id'] : null;

            $datosFactura = [
                'id_db' => $facturaId,
                'orden_id' => $ordenId,
                'cliente_id' => $input['cliente_id'],
                'placa' => $input['placa'],
                'modelo' => $input['modelo'] ?? '',
                'pago_efectivo' => 0,
                'pago_transferencia' => 0,
                'mecanico_id' => $mecanicoIdSanitizado,
                'presupuesto_activo_id' => !empty($input['presupuesto_activo_id']) ? (int)$input['presupuesto_activo_id'] : null
            ];

            $totales = [
                'subtotal' => $subtotal,
                    'iva' => $iva,
                    'total' => $total,
                    'saldo' => $total
            ];

            $ventaId = $modelFacturacion->guardarCabeceraVenta($datosFactura, 'PENDIENTE', $totales, $_SESSION['user_id']);

            if (!$ventaId) return;

            if ($facturaId) {
                $db->query("DELETE FROM table_facturas_detalle WHERE factura_id = :fid");
                $db->bind(':fid', $ventaId);
                $db->execute();
            }

            foreach ($itemsArr as $item) {
                if (empty($item['nombre']) && empty($item['id'])) {
                    continue;
                }

                $esProducto = (strtoupper($item['tipo'] ?? '') === 'PRODUCTO');
                $descripcion = $item['nombre'] ?? $item['descripcion'] ?? 'Ítem';
                $productoIdSanitizado = ($esProducto && !empty($item['id'])) ? (int)$item['id'] : null;

                if ($esProducto) {
                    $rawCond = strtoupper(trim((string)($item['condicion_item'] ?? '')));
                    $condicionItem = in_array($rawCond, ['NUEVO', 'USADO'], true) ? $rawCond : null;
                } else {
                    $condicionItem = 'SERVICIO';
                }

                    // IVA POR ÍTEM: calcular subtotal_linea, iva_monto, total_linea
                    $precio = (float)($item['precio'] ?? 0);
                    $cantidad = (int)($item['cantidad'] ?? 0);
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
                                  (factura_id, producto_id, mecanico_id, descripcion, cantidad, precio_unitario, costo_unitario, condicion_item, 
                                   aplica_iva, iva_porcentaje, iva_monto, subtotal_linea, total_linea) 
                                  VALUES (:fid, :pid, :mid, :desc, :cant, :pre, :costo, :cond, 
                                          :aplica_iva, :iva_pct, :iva_monto, :subtotal_linea, :total_linea)");
                $db->bind(':fid', $ventaId);
                $db->bind(':pid', $productoIdSanitizado);
                $db->bind(':mid', $mecanicoIdSanitizado);
                $db->bind(':desc', mb_strtoupper($descripcion, 'UTF-8'));
                    $db->bind(':cant', $cantidad);
                    $db->bind(':pre', $precio);
                $costoUnitario = 0.0;
                if ($esProducto && $productoIdSanitizado) {
                    $proveedorId = $item['proveedor_id'] ?? null;
                    $costoUnitario = $this->resolverCostoRealProducto($db, $productoIdSanitizado, $proveedorId);
                }
                $db->bind(':costo', $costoUnitario);
                $db->bind(':cond', $condicionItem);
                    $db->bind(':aplica_iva', $aplicaIva);
                    $db->bind(':iva_pct', $ivaPct);
                    $db->bind(':iva_monto', $ivaMonto);
                    $db->bind(':subtotal_linea', $subtotalLinea);
                    $db->bind(':total_linea', $totalLinea);
                $db->execute();
            }
        } catch (Exception $e) {
            error_log("Error sincronizando items de OS: " . $e->getMessage());
        }
    }

    public function obtenerDetalle($id) {
        try {
            $orden = $this->ordenModel->obtenerDetalleOrden($id);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'error' => 'Orden no encontrada'], 404);
            }

            $reportModel = $this->model('Reportes');
            $staff = $reportModel->obtenerStaffSimple();

            $db = new Database();
            $db->query("SELECT id FROM table_facturas WHERE orden_id = :oid AND status = 'PENDIENTE' LIMIT 1");
            $db->bind(':oid', $id);
            $borrador = $db->single();

            $items = [];
            if ($borrador) {
                $facturaModel = $this->model('Facturacion');
                $venta = $facturaModel->obtenerVentaCompleta($borrador->id);
                if ($venta && !empty($venta->items)) {
                    $items = array_map(function($it) {
                        return [
                            'id' => $it->producto_id,
                            'nombre' => $it->descripcion,
                            'precio' => (float)$it->precio_unitario,
                            'cantidad' => (int)$it->cantidad,
                            'tipo' => $it->producto_id ? 'PRODUCTO' : 'SERVICIO',
                            'condicion_item' => $it->condicion_item ?? null
                        ];
                    }, $venta->items);
                }
            }

            $servicios = $this->ordenModel->obtenerServicios($id);
            $logs = $this->ordenModel->obtenerLogsEstado($id);
            $checklist = $this->ordenModel->obtenerChecklist($id);

            return $this->jsonResponse([
                'success' => true,
                'data' => $orden,
                'items' => $items,
                'servicios' => $servicios,
                'staff' => $staff,
                'logs' => $logs,
                'checklist' => $checklist
            ]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerVehiculoPorPlaca($placa) {
        $vehiculo = $this->vehiculoModel->buscarPorPlaca($placa);
        $ultimoKilometraje = null;
        if ($vehiculo) {
            $resKilometraje = $this->ordenModel->obtenerUltimoKilometrajePorPlaca($placa);
            $ultimoKilometraje = $resKilometraje ? $resKilometraje->kilometraje : null;
        }
        return $this->jsonResponse([
            'success' => !!$vehiculo,
            'data' => $vehiculo,
            'ultimo_kilometraje' => $ultimoKilometraje
        ]);
    }

    public function obtenerLogs($id) {
        $logs = $this->ordenModel->obtenerLogsEstado($id);
        return $this->jsonResponse(['success' => true, 'data' => $logs]);
    }

    public function obtenerChecklist($id) {
        $checklist = $this->ordenModel->obtenerChecklist($id);
        return $this->jsonResponse(['success' => true, 'data' => $checklist]);
    }

    public function cambiarEstado() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['id']) || empty($input['estado'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            }

            $orden = $this->ordenModel->obtenerDetalleOrden($input['id']);
            if (!$orden) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Orden no encontrada'], 404);
            }

            // VALIDACIÓN CRÍTICA: No permitir DIAGNOSTICANDO/EN_REPARACION/LISTO sin aprobación
            if (in_array($input['estado'], ['DIAGNOSTICANDO', 'EN_REPARACION', 'LISTO'], true)) {
                if ($orden->estado_aprobacion !== 'APROBADA' && $orden->estado_aprobacion !== 'NO_REQUERIDA') {
                    return $this->jsonResponse([
                        'success' => false, 
                        'mensaje' => 'No se puede cambiar a "' . $input['estado'] . '" sin aprobación del cliente. Estado actual: ' . $orden->estado_aprobacion
                    ], 400);
                }
            }

            if ($this->ordenModel->actualizarEstado($input['id'], $input['estado'], 'Cambio de estado desde el panel de taller')) {
                if (in_array($input['estado'], ['DIAGNOSTICANDO', 'EN_REPARACION', 'LISTO'])) {
                    $this->prepararBorradorDesdeOrden($input['id']);
                }
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Estado actualizado correctamente']);
            }
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al actualizar el estado']);
        }
    }

    private function prepararBorradorDesdeOrden($ordenId) {
        $modelFacturacion = $this->model('Facturacion');
        $borrador = $modelFacturacion->obtenerBorradorPorOrden($ordenId);
        if ($borrador) return;

        $orden = $this->ordenModel->obtenerDetalleOrden($ordenId);
        if (!$orden) return;

        $datosBase = [
            'placa' => $orden->placa,
            'cliente_id' => $orden->cliente_id,
            'modelo' => $orden->modelo,
            'mecanico_id' => $orden->mecanico_id,
            'items' => []
        ];
        $this->sincronizarItemsOrden($ordenId, $datosBase);
    }

    public function entregarOrden() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['id'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de orden requerido'], 400);
            }

            $comentario = !empty($input['comentario']) ? $input['comentario'] : 'Vehículo entregado al cliente.';
            $this->ordenModel->completarServiciosPendientes($input['id']);

            if ($this->ordenModel->actualizarEstado($input['id'], 'ENTREGADO', $comentario)) {
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Orden finalizada correctamente']);
            }
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al procesar la entrega']);
        }
    }

    public function obtenerAlertas() {
        $db = new Database();
        $db->query("SELECT os.id, os.placa, os.estado, os.mecanico_id, os.fecha_entrega_estimada, os.fecha_ingreso,
                          TIMESTAMPDIFF(MINUTE, NOW(), os.fecha_entrega_estimada) as minutos_restantes,
                          v.marca, v.modelo,
                          CASE 
                            WHEN os.mecanico_id IS NULL THEN 'SIN_MECANICO'
                            WHEN os.fecha_entrega_estimada < NOW() THEN 'VENCIDA'
                            WHEN os.estado = 'RECIBIDO' AND DATEDIFF(NOW(), os.fecha_ingreso) >= 1 THEN 'ESTANCADA'
                            ELSE 'PENDIENTE'
                          END as tipo_alerta,
                          CASE 
                            WHEN os.mecanico_id IS NULL THEN 'Pendiente de asignar técnico'
                            WHEN os.fecha_entrega_estimada < NOW() THEN 'Entrega fuera de tiempo'
                            WHEN os.estado = 'RECIBIDO' AND DATEDIFF(NOW(), os.fecha_ingreso) >= 1 THEN 'Sin seguimiento (24h+)'
                            ELSE 'En tiempo'
                          END as descripcion_alerta
                    FROM table_ordenes_servicio os
                    LEFT JOIN table_vehiculos v ON os.placa = v.placa
                    WHERE os.estado NOT IN ('ENTREGADO', 'ANULADO')
                    ORDER BY minutos_restantes ASC");

        return $this->jsonResponse([
            'success' => true,
            'total' => count($db->resultSet() ?: []),
            'data' => $db->resultSet() ?: []
        ]);
    }

    public function asignarMecanico() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') return;
        header('Content-Type: application/json');

        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $ordenId = $input['id'] ?? $input['orden_id'] ?? null;
            $mecanicoId = $input['mecanico_id'] ?? null;

            if (empty($ordenId)) {
                return $this->jsonResponse(['success' => false, 'error' => 'ID de orden requerido'], 400);
            }

            $mecanicoIdFinal = (!empty($mecanicoId) && $mecanicoId !== '0') ? $mecanicoId : null;
            $db = new Database();
            $db->query("UPDATE table_ordenes_servicio SET mecanico_id = :mid WHERE id = :id");
            $db->bind(':mid', $mecanicoIdFinal);
            $db->bind(':id', (int)$ordenId);

            if ($db->execute()) {
                logAction('TALLER', 'ASIGNAR_MECANICO', "O.S. #{$ordenId} → " . ($mecanicoIdFinal ?: 'SIN ASIGNAR'));
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Mecánico actualizado correctamente']);
            }
            return $this->jsonResponse(['success' => false, 'error' => 'Error al actualizar el registro']);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function obtenerServicios($id) {
        return $this->jsonResponse(['success' => true, 'data' => $this->ordenModel->obtenerServicios($id)]);
    }

    public function actualizarEstadoServicio() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input['id']) || empty($input['estado'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Datos incompletos'], 400);
            }
            if ($this->ordenModel->actualizarEstadoServicio($input['id'], $input['estado'])) {
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Estado del servicio actualizado']);
            }
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al actualizar el servicio']);
        }
    }

    public function guardarServicio() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input['orden_id']) || empty($input['descripcion'])) {
                return $this->jsonResponse(['success' => false, 'error' => 'Datos incompletos'], 400);
            }
            if ($this->ordenModel->agregarServicio($input['orden_id'], ['descripcion' => $input['descripcion'], 'estado' => $input['estado'] ?? 'PENDIENTE'])) {
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Servicio agregado correctamente']);
            }
            return $this->jsonResponse(['success' => false, 'error' => 'Error al agregar el servicio']);
        }
    }

    public function eliminarServicio() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input['id'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de servicio requerido'], 400);
            }
            if ($this->ordenModel->eliminarServicio($input['id'])) {
                return $this->jsonResponse(['success' => true, 'mensaje' => 'Servicio eliminado correctamente']);
            }
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Error al eliminar el servicio']);
        }
    }

    public function buscarPresupuestosActivos() {
        try {
            $search = $_GET['q'] ?? '';
            $presupuestoModel = $this->model('Presupuesto');
            return $this->jsonResponse(['success' => true, 'data' => $presupuestoModel->buscarActivos($search)]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function eliminarOrden($id = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
        }
        RoleGuard::hasAccess(['ADMINISTRADOR']);
        header('Content-Type: application/json');

        try {
            if (!$id || !is_numeric($id)) {
                return $this->jsonResponse(['success' => false, 'error' => 'ID de orden inválido'], 400);
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $motivo = trim((string)($input['motivo'] ?? ''));
            if ($motivo === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'El motivo es obligatorio'], 400);
            }
            $this->ordenModel->eliminarOrdenCompleta((int)$id, $motivo);
            return $this->jsonResponse(['success' => true, 'mensaje' => "Orden #{$id} eliminada correctamente"]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function actualizarOrden() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
        }
        RoleGuard::hasAccess(['ADMINISTRADOR']);
        header('Content-Type: application/json');

        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $ordenId = $input['id'] ?? $input['orden_id'] ?? null;
            if (empty($ordenId)) {
                return $this->jsonResponse(['success' => false, 'error' => 'ID de orden requerido'], 400);
            }
            $datos = [];
            foreach (['mecanico_id', 'fecha_entrega_estimada', 'observaciones', 'diagnostico_salida'] as $campo) {
                if (array_key_exists($campo, $input)) {
                    $datos[$campo] = ($campo === 'mecanico_id' && (empty($input[$campo]) || $input[$campo] === '0')) ? null : $input[$campo];
                }
            }
            $persistido = $this->ordenModel->actualizarOrden((int)$ordenId, $datos);
            return $this->jsonResponse(['success' => true, 'mensaje' => 'Orden actualizada correctamente', 'data' => $persistido]);
        } catch (Throwable $e) {
            return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function contarActivas() {
        try {
            $db = new Database();
            $db->query("SELECT COUNT(*) as total FROM table_ordenes_servicio WHERE estado NOT IN ('ENTREGADO', 'CANCELADO', 'ANULADO')");
            $row = $db->single();
            return $this->jsonResponse(['success' => true, 'total' => (int)($row->total ?? 0)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['success' => false, 'total' => 0, 'error' => $e->getMessage()], 500);
        }
    }

    private function resolverCostoRealProducto($db, $productoId, $proveedorId = null) {
        if (empty($productoId)) return 0.0;

        if (!empty($proveedorId)) {
            $db->query("SELECT cd.costo_unitario
                        FROM table_compras_detalle cd
                        INNER JOIN table_compras c ON c.id = cd.compra_id
                        WHERE cd.producto_id = :pid
                          AND c.proveedor_id = :prov
                          AND c.status IN ('PENDIENTE','PAGADO')
                          AND cd.costo_unitario > 0
                        ORDER BY c.fecha DESC, cd.id DESC
                        LIMIT 1");
            $db->bind(':pid', (int)$productoId);
            $db->bind(':prov', $proveedorId);
            $row = $db->single();
            if ($row && (float)$row->costo_unitario > 0) return (float)$row->costo_unitario;
        }

        $db->query("SELECT cd.costo_unitario
                    FROM table_compras_detalle cd
                    INNER JOIN table_compras c ON c.id = cd.compra_id
                    WHERE cd.producto_id = :pid
                      AND c.status IN ('PENDIENTE','PAGADO')
                      AND cd.costo_unitario > 0
                    ORDER BY c.fecha DESC, cd.id DESC
                    LIMIT 1");
        $db->bind(':pid', (int)$productoId);
        $row = $db->single();
        if ($row && (float)$row->costo_unitario > 0) return (float)$row->costo_unitario;

        return 0.0;
    }
}