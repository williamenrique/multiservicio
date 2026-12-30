<?php
class ModelProveedor {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: \App\Core\Database::getInstance();
    }

       /**
     * Obtener todos los proveedores
     */
    public function listar($limit = null, $offset = null, $search = null) {
        $sql = "SELECT * FROM table_proveedores";
        $params = [];

        if ($search) {
            $sql .= " WHERE nombre LIKE :search_nom 
                         OR id LIKE :search_id 
                         OR telefono LIKE :search_tel";
            $params[':search_nom'] = "%$search%";
            $params[':search_id']  = "%$search%";
            $params[':search_tel'] = "%$search%";
        }

        $sql .= " ORDER BY nombre ASC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit']  = (int)$limit;
            $params[':offset'] = (int)$offset;
        }

        $this->db->query($sql);
        foreach ($params as $k => $v) $this->db->bind($k, $v);

        return $this->db->resultSet();
    }

    /**
     * Busca proveedores por ID, nombre, teléfono o email para el buscador global.
     */
    public function searchProveedores($term) {
        $like = "%$term%";
        $this->db->query("SELECT id, nombre, telefono, email FROM table_proveedores
                          WHERE (id LIKE :term_id 
                              OR nombre LIKE :term_nom 
                              OR telefono LIKE :term_tel 
                              OR email LIKE :term_email)
                          ORDER BY nombre ASC LIMIT 5");
        $this->db->bind(':term_id',    $like);
        $this->db->bind(':term_nom',   $like);
        $this->db->bind(':term_tel',   $like);
        $this->db->bind(':term_email', $like);
        return $this->db->resultSet();
    }

    public function contarTotal() {
        $this->db->query("SELECT COUNT(*) as total FROM table_proveedores");
        return (int)$this->db->single()->total;
    }

    public function contarFiltrados($search) {
        $like = "%$search%";
        $this->db->query("SELECT COUNT(*) as total FROM table_proveedores 
                          WHERE nombre LIKE :search_nom 
                             OR id LIKE :search_id 
                             OR telefono LIKE :search_tel");
        $this->db->bind(':search_nom', $like);
        $this->db->bind(':search_id',  $like);
        $this->db->bind(':search_tel', $like);
        return (int)$this->db->single()->total;
    }

    /**
     * Obtiene un solo proveedor por su identificador (NIT/ID)
     */
    public function obtenerPorId($id) {
        $this->db->query("SELECT * FROM table_proveedores WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function listarDeudas() {
        $this->db->query("SELECT p.id, p.nombre, p.telefono, 
                          SUM(c.total) as total_compras,
                          SUM(c.pagado) as total_pagado,
                          SUM(c.total - c.pagado) as saldo_pendiente,
                          MIN(CASE WHEN c.total > c.pagado THEN c.fecha_vencimiento ELSE NULL END) as proximo_vencimiento,
                          COUNT(CASE WHEN c.total > c.pagado THEN 1 END) as facturas_pendientes
                          FROM table_proveedores p
                          INNER JOIN table_compras c ON p.id = c.proveedor_id
                          GROUP BY p.id, p.nombre, p.telefono
                          HAVING saldo_pendiente > 0
                          ORDER BY proximo_vencimiento ASC");
        return $this->db->resultSet();
    }

    public function obtenerComprasPendientes($proveedorId) {
        $this->db->query("SELECT * FROM table_compras 
                          WHERE proveedor_id = :pid AND (total - pagado) > 0 
                          ORDER BY fecha ASC");
        $this->db->bind(':pid', $proveedorId);
        return $this->db->resultSet();
    }

    public function registrarPagoCompra($datos) {
        try {
            $this->db->beginTransaction();

            // 1. Obtener estado actual de la compra
            $this->db->query("SELECT total, pagado FROM table_compras WHERE id = :id");
            $this->db->bind(':id', $datos['compra_id']);
            $compra = $this->db->single();

            if (!$compra) throw new Exception("Compra no encontrada");

            // 2. Validaciones de negocio
            if (empty($datos['monto']) || (float)$datos['monto'] <= 0) {
                throw new Exception("El monto del abono debe ser mayor a cero");
            }
            
            $nuevoPagado = (float)$compra->pagado + (float)$datos['monto'];
            $nuevoStatus = ($nuevoPagado >= (float)$compra->total) ? 'PAGADO' : 'PENDIENTE';

            // 3. Registrar el abono en el historial (Para flujo de caja granular)
            $this->db->query("INSERT INTO table_abonos_proveedores (compra_id, monto, metodo_pago, usuario_id) 
                              VALUES (:cid, :monto, :metodo, :uid)");
            $this->db->bind(':cid', $datos['compra_id']);
            $this->db->bind(':monto', $datos['monto']);
            $this->db->bind(':metodo', $datos['metodo_pago'] ?? 'EFECTIVO');
            $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
            $this->db->execute();

            // 4. Actualizar saldo en la cabecera de la compra
            $this->db->query("UPDATE table_compras SET pagado = :pag, status = :status, usuario_id = :uid WHERE id = :id");
            $this->db->bind(':pag', $nuevoPagado);
            $this->db->bind(':status', $nuevoStatus);
            $this->db->bind(':uid', $_SESSION['user_id']);
            $this->db->bind(':id', $datos['compra_id']);
            $this->db->execute();

            // 5. Registrar Egreso en el Libro Mayor (table_transacciones)
            $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) 
                              VALUES (1, 'EGRESO', 'ABONO_PROVEEDOR', :monto, :ref, :desc, :uid)");
            $this->db->bind(':monto', $datos['monto']);
            $this->db->bind(':ref', $datos['compra_id']);
            $this->db->bind(':desc', "PAGO A PROVEEDOR - COMPRA #{$datos['compra_id']} (" . ($datos['metodo_pago'] ?? 'EFECTIVO') . ")");
            $this->db->bind(':uid', $_SESSION['user_id']);
            $this->db->execute();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Obtiene el historial de pagos realizados a una compra específica
     */
    public function obtenerHistorialAbonos($compraId) {
        $this->db->query("SELECT a.*, u.username 
                          FROM table_abonos_proveedores a 
                          LEFT JOIN table_usuarios u ON a.usuario_id = u.id 
                          WHERE a.compra_id = :cid ORDER BY a.fecha DESC");
        $this->db->bind(':cid', $compraId);
        return $this->db->resultSet();
    }

    public function registrarCompra($datos) {
        try {
            $this->db->beginTransaction();

            $cantidadRaw = $datos['cantidad'] ?? null;
            $costoRaw = $datos['costo'] ?? 0;
            $pagadoRaw = $datos['pagado'] ?? 0;
            if (!is_numeric($cantidadRaw) || (float)$cantidadRaw < 0 || floor((float)$cantidadRaw) !== (float)$cantidadRaw) {
                throw new Exception('La cantidad debe ser un número entero igual o mayor a cero.');
            }
            if (!is_numeric($costoRaw) || (float)$costoRaw < 0 || !is_numeric($pagadoRaw) || (float)$pagadoRaw < 0) {
                throw new Exception('El costo y el abono deben ser iguales o mayores a cero.');
            }

            $productoId = $datos['producto_id'] ?? null;
            $costo = (float)$costoRaw;
            $cantidad = (int)$cantidadRaw;
            $pagado = (float)$pagadoRaw;
            $esSoloAsignacion = ($cantidad === 0); // Cantidad 0 = solo asignar producto a proveedor sin stock
            if (empty($datos['proveedor_id'])) {
                throw new Exception('Debe seleccionar un proveedor.');
            }
            $this->db->query("SELECT es_propio FROM table_proveedores WHERE id = :id");
            $this->db->bind(':id', $datos['proveedor_id']);
            $proveedor = $this->db->single();
            if (!$proveedor) {
                throw new Exception('El proveedor seleccionado no existe.');
            }
            if ((int)$proveedor->es_propio === 1) {
                throw new Exception('El stock propio se registra desde Inventario, no como compra a proveedor.');
            }
            if ($esSoloAsignacion && $pagado > 0) {
                throw new Exception('No se puede registrar un abono al vincular un artículo sin ingreso de stock.');
            }
            
            // 1. Si el producto no existe (ID null), lo creamos en el inventario
            if (empty($productoId)) {
                if (trim((string)($datos['nombre'] ?? '')) === '') {
                    throw new Exception('Debe indicar el nombre del artículo.');
                }
                $precioVenta = (float)($datos['precio_venta'] ?? ($costo * 1.30));
                $stockInicial = $esSoloAsignacion ? 0 : $cantidad;
                $this->db->query("INSERT INTO table_inventario (nombre, categoria, stock, ultimo_costo, costo_promedio, precio)
                                  VALUES (:nom, :cat, :stock, :costo, :cpp, :precio)");
                $this->db->bind(':nom', mb_strtoupper($datos['nombre'], 'UTF-8'));
                $this->db->bind(':cat', mb_strtoupper($datos['categoria'] ?? 'REPUESTOS', 'UTF-8'));
                $this->db->bind(':stock', $stockInicial);
                $this->db->bind(':costo', $costo);
                $this->db->bind(':cpp', $costo);
                $this->db->bind(':precio', $precioVenta);
                $this->db->execute();
                $productoId = $this->db->lastInsertId();
            } else if (!$esSoloAsignacion) {
                // 2. Si existe, recalculamos CPP (Costo Promedio Ponderado)
                $this->db->query("SELECT stock, costo_promedio, precio FROM table_inventario WHERE id = :id");
                $this->db->bind(':id', $productoId);
                $actual = $this->db->single();
                if (!$actual) {
                    throw new Exception('El artículo seleccionado ya no existe en el inventario.');
                }

                $stockActual = (float)($actual->stock ?? 0);
                $cppActual = (float)($actual->costo_promedio ?? 0);
                $nuevaCant = (float)$datos['cantidad'];
                
                // Fórmula CPP: ((Stock Actual * CPP Actual) + (Nueva Cant * Nuevo Costo)) / (Stock Actual + Nueva Cant)
                $nuevoCpp = ($stockActual > 0) 
                    ? (($stockActual * $cppActual) + ($nuevaCant * $costo)) / ($stockActual + $nuevaCant)
                    : $costo;

                // Mantenemos el precio actual si no se envía uno nuevo explícitamente
                $precioVenta = isset($datos['precio_venta']) ? (float)$datos['precio_venta'] : (float)$actual->precio;

                $this->db->query("UPDATE table_inventario SET stock = stock + :cant, ultimo_costo = :costo, costo_promedio = :cpp, precio = :precio, estado = 'ACTIVO' WHERE id = :id");
                $this->db->bind(':cant', $datos['cantidad']);
                $this->db->bind(':costo', $costo);
                $this->db->bind(':cpp', $nuevoCpp);
                $this->db->bind(':precio', $precioVenta);
                $this->db->bind(':id', $productoId);
                $this->db->execute();
            }

            // 2b. Actualizar/Insertar stock específico del proveedor en table_stock_proveedor
            // Si es solo asignación (cantidad=0), insertamos con 0 para crear la relación
            $cantProveedor = $esSoloAsignacion ? 0 : $cantidad;
            $this->db->query("INSERT INTO table_stock_proveedor (producto_id, proveedor_id, cantidad)
                              VALUES (:pid, :prov, :cant)
                              ON DUPLICATE KEY UPDATE cantidad = cantidad + :cant2, fecha_actualizacion = CURRENT_TIMESTAMP");
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':prov', $datos['proveedor_id']);
            $this->db->bind(':cant', $cantProveedor);
            $this->db->bind(':cant2', $cantProveedor);
            $this->db->execute();

            // Si es solo asignación (cantidad=0), no creamos compra, kardex, ni transacciones
            if ($esSoloAsignacion) {
                $this->db->commit();
                return true;
            }

            // 3. Registrar Cabecera de Compra (Deuda) - SOLO si cantidad > 0
            $totalCompra = $cantidad * $costo;
            $statusCompra = ($pagado >= $totalCompra) ? 'PAGADO' : 'PENDIENTE';
            
            $this->db->query("INSERT INTO table_compras (proveedor_id, total, pagado, status, fecha_vencimiento, usuario_id) 
                              VALUES (:prov, :total, :pagado, :status, :vence, :uid)");
            $this->db->bind(':prov', $datos['proveedor_id']);
            $this->db->bind(':total', $totalCompra);
            $this->db->bind(':pagado', $pagado);
            $this->db->bind(':status', $statusCompra);
            $this->db->bind(':vence', !empty($datos['fecha_cobro']) ? $datos['fecha_cobro'] : null);
            $this->db->bind(':uid', $_SESSION['user_id']);
            $this->db->execute();
            $compraId = $this->db->lastInsertId();

            // 4. Registrar Movimiento en Kardex vinculado a la compra
            $invModel = new ModelInventario($this->db);
            $invModel->registrarMovimiento(
                $productoId,
                'ENTRADA_COMPRA',
                $cantidad,
                $compraId,
                "Compra a proveedor Factura #$compraId",
                $datos['proveedor_id']
            );

            // 5. Registrar Detalle de la Compra
            $this->db->query("INSERT INTO table_compras_detalle (compra_id, producto_id, descripcion, cantidad, costo_unitario) 
                              VALUES (:cid, :pid, :desc, :cant, :costo)");
            $this->db->bind(':cid', $compraId);
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':desc', mb_strtoupper($datos['nombre'], 'UTF-8'));
            $this->db->bind(':cant', $cantidad);
            $this->db->bind(':costo', $costo);
            $this->db->execute();

            // 6. Registrar Egreso en el Libro Mayor (table_transacciones) si hubo pago inmediato
            if ($pagado > 0) {
                $this->db->query("INSERT INTO table_transacciones (cuenta_id, tipo, categoria, monto, referencia_id, descripcion, usuario_id) 
                                  VALUES (1, 'EGRESO', 'COMPRA_PROVEEDOR', :monto, :ref, :desc, :uid)");
                $this->db->bind(':monto', $pagado);
                $this->db->bind(':ref', $compraId);
                $this->db->bind(':desc', "COMPRA DE REPUESTOS #$compraId - " . mb_strtoupper($datos['nombre'], 'UTF-8'));
                $this->db->bind(':uid', $_SESSION['user_id']);
                $this->db->execute();
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error en registrarCompra: " . $e->getMessage());
            throw $e;
        }
    }

    public function guardar($data) {
        $id = mb_strtoupper(trim($data['id'] ?? ''), 'UTF-8');
        $nombre = mb_strtoupper(trim($data['nombre'] ?? ''), 'UTF-8');
        $email = mb_strtolower(trim($data['email'] ?? ''), 'UTF-8');
        $direccion = mb_strtoupper(trim($data['direccion'] ?? ''), 'UTF-8');
        $idExistente = mb_strtoupper(trim($data['id_existente'] ?? ''), 'UTF-8');

        if ($idExistente === 'LOCAL' && $id !== 'LOCAL') {
            throw new Exception('El identificador del stock propio debe conservarse como LOCAL.');
        }
        if ($id === 'LOCAL' && $idExistente !== 'LOCAL') {
            throw new Exception('El identificador LOCAL está reservado para el stock propio.');
        }

        if ($idExistente !== '') {
            $this->db->query("UPDATE table_proveedores SET id = :new_id, nombre = :nom, telefono = :tel, email = :em, direccion = :dir WHERE id = :old_id");
            $this->db->bind(':new_id', $id);
            $this->db->bind(':old_id', $idExistente);
        } else {
            $this->db->query("INSERT INTO table_proveedores (id, nombre, telefono, email, direccion) VALUES (:id, :nom, :tel, :em, :dir)");
            $this->db->bind(':id', $id);
        }
        $this->db->bind(':nom', $nombre);
        $this->db->bind(':tel', $data['telefono'] ?? '');
        $this->db->bind(':em', $email);
        $this->db->bind(':dir', $direccion);
        return $this->db->execute();
    }

    /**
     * Verifica la existencia de un ID (NIT/Cédula) en la tabla de proveedores
     */
    public function existeId($id, $excludeId = null) {
        $sql = "SELECT COUNT(*) as total FROM table_proveedores WHERE id = :id";
        
        // Si estamos editando, excluimos el ID original para permitir guardar sin cambios
        if ($excludeId) {
            $sql .= " AND id <> :exclude";
        }

        $this->db->query($sql);
        $this->db->bind(':id', mb_strtoupper(trim($id), 'UTF-8'));
        if ($excludeId) {
            $this->db->bind(':exclude', mb_strtoupper(trim($excludeId), 'UTF-8'));
        }

        $res = $this->db->single();
        return (int)$res->total > 0;
    }

    /**
     * Verifica la existencia de un email en la tabla de proveedores
     */
    public function existeEmail($email, $id = null) {
        $sql = "SELECT COUNT(*) as total FROM table_proveedores WHERE email = :email";
        
        // Si estamos editando, excluimos el ID del proveedor actual
        if ($id) {
            $sql .= " AND id <> :id";
        }

        $this->db->query($sql);
        $this->db->bind(':email', $email);
        if ($id) {
            $this->db->bind(':id', $id);
        }

        $res = $this->db->single();
        return (int)$res->total > 0;
    }

    public function eliminar($id) {
        if ($id === 'LOCAL') {
            throw new Exception('El origen de stock propio no se puede eliminar.');
        }

        $this->db->query("SELECT
                              (SELECT COUNT(*) FROM table_stock_proveedor WHERE proveedor_id = :stock_id) +
                              (SELECT COUNT(*) FROM table_facturas_detalle WHERE proveedor_id = :detalle_id) +
                              (SELECT COUNT(*) FROM table_compras WHERE proveedor_id = :compra_id) +
                              (SELECT COUNT(*) FROM table_kardex WHERE proveedor_id = :kardex_id) AS referencias");
        $this->db->bind(':stock_id', $id);
        $this->db->bind(':detalle_id', $id);
        $this->db->bind(':compra_id', $id);
        $this->db->bind(':kardex_id', $id);
        if ((int)$this->db->single()->referencias > 0) {
            throw new Exception('No se puede eliminar un proveedor que conserva existencias o historial asociado.');
        }

        $this->db->query("DELETE FROM table_proveedores WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function obtenerDetalleCompra($id) {
        $this->db->query("SELECT c.*, p.nombre as proveedor_nombre, p.telefono as proveedor_telefono, 
                          u.username as usuario_nombre 
                          FROM table_compras c
                          INNER JOIN table_proveedores p ON c.proveedor_id = p.id
                          INNER JOIN table_usuarios u ON c.usuario_id = u.id
                          WHERE c.id = :id");
        $this->db->bind(':id', $id);
        $compra = $this->db->single();

        if ($compra) {
            $this->db->query("SELECT cd.*, i.nombre as producto_nombre 
                              FROM table_compras_detalle cd 
                              LEFT JOIN table_inventario i ON cd.producto_id = i.id
                              WHERE cd.compra_id = :id");
            $this->db->bind(':id', $id);
            $compra->items = $this->db->resultSet();
        }
        return $compra;
    }

    /**
     * Obtiene todos los artículos/productos asociados a un proveedor
     * AGORA USA table_stock_proveedor para mostrar SOLO el stock de ESE proveedor
     * Agrupa por producto y muestra información consolidada
     * Soporta búsqueda, paginación (limit/offset)
     * Muestra el costo unitario de la última compra a este proveedor
     */
    public function obtenerArticulosPorProveedor($proveedorId, $search = null, $limit = null, $offset = null) {
        $sql = "SELECT 
                            i.id as producto_id,
                            i.codigo,
                            i.nombre as producto_nombre,
                            i.marca,
                            i.categoria,
                            COALESCE(sp.cantidad, 0) as stock_proveedor,
                            COALESCE(sp.cantidad, 0) as stock_actual,
                            COALESCE(sp.cantidad, 0) as stock,
                            i.stock as stock_total,
                            i.ultimo_costo,
                            i.costo_promedio,
                            i.precio as precio_venta,
                            i.estado,
                            COALESCE(SUM(CASE WHEN c.id IS NOT NULL THEN cd.cantidad ELSE 0 END), 0) as total_comprado_historico,
                            COALESCE(SUM(CASE WHEN c.id IS NOT NULL THEN cd.cantidad ELSE 0 END), 0) as total_comprado,
                            (SELECT cd2.costo_unitario 
                             FROM table_compras_detalle cd2
                             INNER JOIN table_compras c2 ON cd2.compra_id = c2.id
                             WHERE cd2.producto_id = i.id AND c2.proveedor_id = :prov_sub
                             ORDER BY c2.fecha DESC LIMIT 1) as costo_unitario_proveedor,
                            COUNT(DISTINCT c.id) as num_facturas,
                            MAX(c.fecha) as ultima_compra,
                            MIN(c.fecha) as primera_compra
                          FROM table_inventario i
                          LEFT JOIN table_stock_proveedor sp ON i.id = sp.producto_id AND sp.proveedor_id = :prov_stock
                          LEFT JOIN table_compras_detalle cd ON i.id = cd.producto_id
                          LEFT JOIN table_compras c ON cd.compra_id = c.id AND c.proveedor_id = :prov_compra
                          WHERE (c.id IS NOT NULL OR sp.id IS NOT NULL)";
        
        $params = [
            ':prov_sub'      => $proveedorId,
            ':prov_stock'    => $proveedorId,
            ':prov_compra'   => $proveedorId,
        ];
        
        if ($search) {
            $sql .= " AND (i.nombre LIKE :search_nom 
                        OR i.codigo LIKE :search_cod 
                        OR i.marca LIKE :search_mar 
                        OR i.categoria LIKE :search_cat)";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_cod'] = $like;
            $params[':search_mar'] = $like;
            $params[':search_cat'] = $like;
        }
        
        $sql .= " GROUP BY i.id, i.codigo, i.nombre, i.marca, i.categoria, i.stock, i.ultimo_costo, i.costo_promedio, i.precio, i.estado, sp.cantidad, sp.id
                  ORDER BY i.nombre ASC";
        
        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit']  = (int)$limit;
            $params[':offset'] = (int)$offset;
        }
        
        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        return $this->db->resultSet();
    }

    /**
     * Cuenta el total de artículos de un proveedor (para paginación)
     * Incluye productos con compras históricas Y productos asignados en table_stock_proveedor
     */
    public function contarArticulosPorProveedor($proveedorId, $search = null) {
        $sql = "SELECT COUNT(DISTINCT i.id) as total
                FROM table_inventario i
                LEFT JOIN table_compras_detalle cd ON i.id = cd.producto_id
                LEFT JOIN table_compras c ON cd.compra_id = c.id AND c.proveedor_id = :prov_compra
                LEFT JOIN table_stock_proveedor sp ON i.id = sp.producto_id AND sp.proveedor_id = :prov_stock
                WHERE (c.id IS NOT NULL OR sp.id IS NOT NULL)";
        
        $params = [':prov_compra' => $proveedorId, ':prov_stock' => $proveedorId];
        
        if ($search) {
            $sql .= " AND (i.nombre LIKE :search_nom 
                        OR i.codigo LIKE :search_cod 
                        OR i.marca LIKE :search_mar 
                        OR i.categoria LIKE :search_cat)";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_cod'] = $like;
            $params[':search_mar'] = $like;
            $params[':search_cat'] = $like;
        }
        
        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
        return (int)$this->db->single()->total;
    }
        /**
     * FIX v3.29: Devuelve las facturas de proveedores próximas a vencer
     * (dentro de N días) y las ya vencidas, con saldo pendiente.
     * 
     * @param int $diasLimite Días de anticipación (default 7)
     * @return array ['vencidas' => [...], 'proximas' => [...]]
     */
    public function obtenerFacturasPorVencer($diasLimite = 7) {
        $vencidas = [];
        $proximas = [];
        $hoy = new DateTime();
        $hoy->setTime(0, 0, 0);

        // Vencidas: fecha_vencimiento < HOY, con saldo pendiente
        $this->db->query("SELECT 
                            c.id as compra_id,
                            c.proveedor_id,
                            c.total,
                            c.pagado,
                            (c.total - c.pagado) as saldo,
                            c.fecha_vencimiento,
                            p.nombre as proveedor_nombre,
                            p.telefono as proveedor_telefono,
                            DATEDIFF(CURDATE(), c.fecha_vencimiento) as dias_vencido
                          FROM table_compras c
                          INNER JOIN table_proveedores p ON c.proveedor_id = p.id
                          WHERE c.status = 'PENDIENTE'
                            AND (c.total - c.pagado) > 0.01
                            AND c.fecha_vencimiento IS NOT NULL
                            AND c.fecha_vencimiento < CURDATE()
                          ORDER BY c.fecha_vencimiento ASC");
        $vencidas = $this->db->resultSet() ?: [];

        // Próximas: fecha_vencimiento entre HOY y HOY+dias, con saldo pendiente
        $this->db->query("SELECT 
                            c.id as compra_id,
                            c.proveedor_id,
                            c.total,
                            c.pagado,
                            (c.total - c.pagado) as saldo,
                            c.fecha_vencimiento,
                            p.nombre as proveedor_nombre,
                            p.telefono as proveedor_telefono,
                            DATEDIFF(c.fecha_vencimiento, CURDATE()) as dias_restantes
                          FROM table_compras c
                          INNER JOIN table_proveedores p ON c.proveedor_id = p.id
                          WHERE c.status = 'PENDIENTE'
                            AND (c.total - c.pagado) > 0.01
                            AND c.fecha_vencimiento IS NOT NULL
                            AND c.fecha_vencimiento >= CURDATE()
                            AND c.fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL :dias DAY)
                          ORDER BY c.fecha_vencimiento ASC");
        $this->db->bind(':dias', (int)$diasLimite);
        $proximas = $this->db->resultSet() ?: [];

        return [
            'vencidas' => $vencidas,
            'proximas' => $proximas,
            'total_alertas' => count($vencidas) + count($proximas)
        ];
    }
}