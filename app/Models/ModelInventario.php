<?php
/**
 * Modelo de Inventario
 *
 * Gestiona productos, stock físico, reservas de presupuestos/facturas y kardex.
 * 
 * CONCEPTO DE STOCK:
 *   - stock (físico): cantidad real en almacén.
 *   - reservado: compromisos activos que aún NO han salido del almacén:
 *       • Reservas de presupuestos en estados ANEXADO / ACEPTADO / ACTIVO / EN_PROCESO.
 *       • Items en facturas con status = PENDIENTE (borradores de facturación).
 *   - stock_disponible = stock_físico − reservado.
 * 
 * v2.1: Conflictos de Git merge resueltos. Sin marcadores HEAD/REGISTRO-EMAIL.
 * 
 * v3.0 (2026-10-21) — CONDICIÓN + VISIBILIDAD CATÁLOGO:
 *   • Nuevos campos en table_inventario:
 *       - condicion        ENUM('NUEVO','USADO')  → condición del repuesto
 *       - visible_catalogo TINYINT(1)             → toggle de publicación pública
 *   • listar() ahora devuelve condicion y visible_catalogo.
 *   • crear() y actualizar() aceptan y persisten ambos campos.
 *   • Nuevo método actualizarVisibilidadCatalogo() para el toggle inline
 *     desde la tabla del inventario (PATCH rápido sin abrir el modal).
 *   • Nuevo método contarPublicadosCatalogo() para métricas del dashboard.
 * 
 * IMPORTANTE: el filtro por visible_catalogo SOLO lo aplican las consultas del
 * catálogo público (ModelCatalogo). El inventario interno, taller, facturación
 * y presupuesto ven TODOS los productos ACTIVO sin importar la visibilidad.
 */
class ModelInventario {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: \App\Core\Database::getInstance();
    }

    /**
     * SQL reutilizable: suma de reservas activas de presupuestos.
     */
    private function getSqlReservado() {
        return "COALESCE((
                    SELECT SUM(pr.cantidad_reservada) 
                    FROM table_presupuestos_reservas pr
                    JOIN table_presupuestos p ON pr.presupuesto_id = p.id
                    WHERE pr.producto_id = i.id 
                      AND pr.estado = 'RESERVADA' 
                      AND p.estado IN ('ANEXADO', 'ACTIVO', 'ACEPTADO', 'EN_PROCESO')
                ), 0)";
    }

    /**
     * SQL reutilizable: suma de items en facturas PENDIENTES (borradores).
     */
    private function getSqlPendientesFactura() {
        return "COALESCE((
                    SELECT SUM(vd.cantidad) 
                    FROM table_facturas_detalle vd 
                    JOIN table_facturas v ON vd.factura_id = v.id 
                    WHERE vd.producto_id = i.id AND v.status = 'PENDIENTE'
                ), 0)";
    }

    /**
     * Lista productos con cálculo completo de stock físico, reservado y disponible.
     * Soporta paginación y búsqueda.
     * 
     * v3.0: devuelve también condicion y visible_catalogo.
     */
    public function listar($limit = null, $offset = null, $search = null) {
        $reservadoSql  = $this->getSqlReservado();
        $pendientesSql = $this->getSqlPendientesFactura();

        $sql = "SELECT i.*, 
                ($reservadoSql) as reservado,
                ($pendientesSql) as pendientes_factura,
                (i.stock - ($reservadoSql) - ($pendientesSql)) as stock_disponible
                FROM table_inventario i";
        
        $params = [];
        if ($search) {
            $sql .= " WHERE i.nombre LIKE :search_nom 
                        OR i.categoria LIKE :search_cat 
                        OR i.codigo LIKE :search_cod";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_cat'] = $like;
            $params[':search_cod'] = $like;
        }

        $sql .= " ORDER BY i.nombre ASC";
        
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
     * Lista productos con información de ofertas (para catálogo público).
     * Incluye cálculo de reservas.
     * 
     * ⚠️ NOTA v3.0: este método NO filtra por visible_catalogo. Se mantiene
     * por retrocompatibilidad, pero el catálogo público REAL usa ModelCatalogo.
     * Si se usa desde el catálogo, el llamador debe filtrar la visibilidad.
     */
    public function listarConOfertas($limit = null, $offset = null, $search = null, $categoria = null) {
        $reservadoSql  = $this->getSqlReservado();
        $pendientesSql = $this->getSqlPendientesFactura();

        $sql = "SELECT i.*, 
                ($reservadoSql) as reservado,
                ($pendientesSql) as pendientes_factura,
                (i.stock - ($reservadoSql) - ($pendientesSql)) as stock_disponible,
                CASE 
                    WHEN i.oferta_activa = 1 
                         AND i.oferta_porcentaje > 0 
                         AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                         AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                    THEN ROUND(i.precio * (1 - i.oferta_porcentaje / 100), 2)
                    ELSE i.precio
                END as precio_final,
                CASE 
                    WHEN i.oferta_activa = 1 
                         AND i.oferta_porcentaje > 0 
                         AND (i.oferta_fecha_inicio IS NULL OR i.oferta_fecha_inicio <= CURDATE())
                         AND (i.oferta_fecha_fin IS NULL OR i.oferta_fecha_fin >= CURDATE())
                    THEN 1
                    ELSE 0
                END as en_oferta_vigente
                FROM table_inventario i
                WHERE i.estado = 'ACTIVO'";
        
        $params = [];
        
        if ($search) {
            $sql .= " AND (i.nombre LIKE :search_nom OR i.categoria LIKE :search_cat)";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_cat'] = $like;
        }
        
        if ($categoria) {
            $sql .= " AND i.categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        $sql .= " ORDER BY i.nombre ASC";
        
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
     * Cuenta total de productos con ofertas (para paginación catálogo).
     */
    public function contarConOfertas($search = null, $categoria = null) {
        $sql = "SELECT COUNT(*) as total FROM table_inventario i WHERE i.estado = 'ACTIVO'";
        $params = [];
        
        if ($search) {
            $sql .= " AND (i.nombre LIKE :search_nom OR i.categoria LIKE :search_cat)";
            $like = "%$search%";
            $params[':search_nom'] = $like;
            $params[':search_cat'] = $like;
        }
        
        if ($categoria) {
            $sql .= " AND i.categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        $this->db->query($sql);
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }

        return (int)$this->db->single()->total;
    }

    /**
     * Retorna la cantidad total de registros en el inventario.
     */
    public function contarTotal() {
        $this->db->query("SELECT COUNT(*) as total FROM table_inventario");
        return (int)$this->db->single()->total;
    }

    /**
     * Retorna la cantidad de registros que coinciden con la búsqueda.
     */
    public function contarFiltrados($search) {
        $like = "%$search%";
        $this->db->query("SELECT COUNT(*) as total FROM table_inventario 
                          WHERE nombre LIKE :search_nom 
                             OR categoria LIKE :search_cat
                             OR codigo LIKE :search_cod");
        $this->db->bind(':search_nom', $like);
        $this->db->bind(':search_cat', $like);
        $this->db->bind(':search_cod', $like);
        return (int)$this->db->single()->total;
    }

    /**
     * v3.0: Cuenta productos publicados en el catálogo público.
     * Útil para el dashboard / métricas.
     */
    public function contarPublicadosCatalogo() {
        $this->db->query("SELECT COUNT(*) as total FROM table_inventario 
                          WHERE estado = 'ACTIVO' AND visible_catalogo = 1");
        return (int)$this->db->single()->total;
    }

    public function buscar($termino) {
        $this->db->query("SELECT * FROM table_inventario 
                          WHERE nombre LIKE :term 
                          OR categoria LIKE :term 
                          ORDER BY nombre ASC");
        $this->db->bind(':term', "%$termino%");
        return $this->db->resultSet();
    }

    /**
     * Busca repuestos por código, nombre o categoría para el buscador global.
     */
    public function searchRepuestos($term) {
        $like = "%$term%";
        $this->db->query("SELECT id, codigo, nombre, categoria, stock, condicion 
                          FROM table_inventario
                          WHERE (codigo LIKE :term_cod 
                              OR nombre LIKE :term_nom 
                              OR categoria LIKE :term_cat 
                              OR id LIKE :term_id)
                          AND estado = 'ACTIVO'
                          ORDER BY nombre ASC LIMIT 5");
        $this->db->bind(':term_cod', $like);
        $this->db->bind(':term_nom', $like);
        $this->db->bind(':term_cat', $like);
        $this->db->bind(':term_id',  $like);
        return $this->db->resultSet();
    }

    /**
     * Obtiene un producto por su ID con todos los cálculos de stock.
     */
    public function obtenerPorId($id) {
        $reservadoSql = $this->getSqlReservado();
        $pendientesSql = $this->getSqlPendientesFactura();

        $this->db->query("SELECT i.*, 
                          ($reservadoSql) as reservado,
                          ($pendientesSql) as pendientes_factura,
                          (i.stock - ($reservadoSql) - ($pendientesSql)) as stock_disponible
                          FROM table_inventario i
                          WHERE i.id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    /**
     * Crea un producto.
     * 
     * v3.0: acepta y persiste condicion y visible_catalogo.
     *   - condicion: DEFAULT 'NUEVO' si no viene.
     *   - visible_catalogo: DEFAULT 0 si no viene.
     */
    public function crear($datos) {
        $condicion = isset($datos['condicion']) ? strtoupper(trim($datos['condicion'])) : 'NUEVO';
        if (!in_array($condicion, ['NUEVO', 'USADO'], true)) {
            $condicion = 'NUEVO';
        }
        $visibleCatalogo = isset($datos['visible_catalogo']) ? (int)$datos['visible_catalogo'] : 0;
        if ($visibleCatalogo !== 0 && $visibleCatalogo !== 1) {
            $visibleCatalogo = 0;
        }
        $stockInicial = $this->normalizarStock($datos['stock'] ?? 0);

        $this->db->beginTransaction();
        try {
        $this->db->query("INSERT INTO table_inventario (codigo, nombre, marca, categoria, condicion, visible_catalogo, descripcion, stock, stock_minimo, ultimo_costo, costo_promedio, precio, imagen, dias_garantia, oferta_activa, oferta_porcentaje, oferta_fecha_inicio, oferta_fecha_fin) 
                          VALUES (:codigo, :nombre, :marca, :categoria, :condicion, :visible_catalogo, :descripcion, :stock, :smin, :costo, :cprom, :precio, :imagen, :diasGarantia, :ofertaActiva, :ofertaPorcentaje, :ofertaFechaInicio, :ofertaFechaFin)");
        
        $this->db->bind(':codigo', $datos['codigo'] ?? null);
        $this->db->bind(':nombre', mb_strtoupper($datos['nombre'], 'UTF-8'));
        $this->db->bind(':marca', !empty($datos['marca']) ? mb_strtoupper($datos['marca'], 'UTF-8') : null);
        $this->db->bind(':categoria', mb_strtoupper($datos['categoria'], 'UTF-8'));
        $this->db->bind(':condicion', $condicion);
        $this->db->bind(':visible_catalogo', $visibleCatalogo);
        $this->db->bind(':descripcion', !empty($datos['descripcion']) ? mb_strtoupper($datos['descripcion'], 'UTF-8') : null);
        $this->db->bind(':stock', $stockInicial);
        $this->db->bind(':smin', $datos['stock_minimo'] ?? 5);
        $this->db->bind(':costo', $datos['ultimo_costo'] ?? 0);
        $this->db->bind(':cprom', $datos['costo_promedio'] ?? $datos['ultimo_costo'] ?? 0);
        $this->db->bind(':precio', $datos['precio']);
        $this->db->bind(':imagen', $datos['imagen'] ?? null);
        $this->db->bind(':diasGarantia', !empty($datos['dias_garantia']) ? (int)$datos['dias_garantia'] : null);
        $this->db->bind(':ofertaActiva', isset($datos['oferta_activa']) ? (int)$datos['oferta_activa'] : 0);
        $this->db->bind(':ofertaPorcentaje', isset($datos['oferta_porcentaje']) ? (float)$datos['oferta_porcentaje'] : 0.00);
        $this->db->bind(':ofertaFechaInicio', !empty($datos['oferta_fecha_inicio']) ? $datos['oferta_fecha_inicio'] : null);
        $this->db->bind(':ofertaFechaFin', !empty($datos['oferta_fecha_fin']) ? $datos['oferta_fecha_fin'] : null);

        if (!$this->db->execute()) {
            throw new Exception("Error al insertar el producto en la base de datos.");
        }

        $productoId = $this->db->lastInsertId();

        // Si se ingresa stock inicial, registrarlo como stock propio (proveedor LOCAL)
        if ($stockInicial > 0) {
            $this->db->query("INSERT INTO table_stock_proveedor (producto_id, proveedor_id, cantidad)
                              VALUES (:pid, 'LOCAL', :cant)
                              ON DUPLICATE KEY UPDATE cantidad = cantidad + :cant2, fecha_actualizacion = CURRENT_TIMESTAMP");
            $this->db->bind(':pid', $productoId);
            $this->db->bind(':cant', $stockInicial);
            $this->db->bind(':cant2', $stockInicial);
            if (!$this->db->execute()) {
                throw new Exception('No se pudo asignar el stock inicial al origen propio.');
            }
            $this->registrarMovimiento(
                $productoId,
                'AJUSTE_MANUAL',
                $stockInicial,
                null,
                'STOCK INICIAL REGISTRADO DESDE INVENTARIO',
                'LOCAL',
                0,
                $stockInicial
            );
        }

        $this->db->commit();
        return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Actualiza un producto.
     *
     * v3.0: acepta y persiste condicion y visible_catalogo.
     *   Si no se envían, conserva los valores actuales del producto.
     */
    public function actualizar($datos) {
        // Si solo se pasan campos de oferta (id + campos de oferta), obtener el producto actual y fusionar
        $camposOferta = ['oferta_activa', 'oferta_porcentaje', 'oferta_fecha_inicio', 'oferta_fecha_fin'];
        $soloOferta = isset($datos['id']) && count(array_diff(array_keys($datos), array_merge(['id'], $camposOferta))) === 0;
        
        // Obtener producto actual para preservar campos de oferta si no se envían en la actualización
        $productoActual = null;
        if (isset($datos['id'])) {
            $this->db->query("SELECT * FROM table_inventario WHERE id = :id");
            $this->db->bind(':id', $datos['id']);
            $productoActual = $this->db->single();
            if (!$productoActual) {
                throw new Exception("Producto no encontrado.");
            }
        }
        
        if ($soloOferta) {
            $datos = array_merge((array)$productoActual, $datos);
        }

        // Resolver condicion (payload > actual > 'NUEVO')
        $condicion = isset($datos['condicion'])
            ? strtoupper(trim((string)$datos['condicion']))
            : strtoupper(trim((string)($productoActual->condicion ?? 'NUEVO')));
        if (!in_array($condicion, ['NUEVO', 'USADO'], true)) {
            $condicion = 'NUEVO';
        }

        // Resolver visible_catalogo (payload > actual > 0)
        if (array_key_exists('visible_catalogo', $datos)) {
            $visibleCatalogo = (int)$datos['visible_catalogo'];
        } else {
            $visibleCatalogo = (int)($productoActual->visible_catalogo ?? 0);
        }
        if ($visibleCatalogo !== 0 && $visibleCatalogo !== 1) {
            $visibleCatalogo = 0;
        }
        $stockNuevo = array_key_exists('stock', $datos)
            ? $this->normalizarStock($datos['stock'])
            : (int)($productoActual->stock ?? 0);

        $this->db->beginTransaction();
        try {
        $this->db->query("UPDATE table_inventario 
                          SET codigo = :codigo,
                              nombre = :nombre,
                              marca = :marca,
                              categoria = :categoria,
                              condicion = :condicion,
                              visible_catalogo = :visible_catalogo,
                              descripcion = :descripcion,
                              stock = :stock,
                              stock_minimo = :smin,
                              ultimo_costo = :costo,
                              costo_promedio = :cprom,
                              precio = :precio, 
                              imagen = :imagen,
                              dias_garantia = :diasGarantia,
                              oferta_activa = :ofertaActiva,
                              oferta_porcentaje = :ofertaPorcentaje,
                              oferta_fecha_inicio = :ofertaFechaInicio,
                              oferta_fecha_fin = :ofertaFechaFin
                          WHERE id = :id");
        
        $this->db->bind(':id', $datos['id']);
        $this->db->bind(':codigo', $datos['codigo'] ?? null);
        $this->db->bind(':nombre', isset($datos['nombre']) ? mb_strtoupper($datos['nombre'], 'UTF-8') : '');
        $this->db->bind(':marca', !empty($datos['marca']) ? mb_strtoupper($datos['marca'], 'UTF-8') : null);
        $this->db->bind(':categoria', isset($datos['categoria']) ? mb_strtoupper($datos['categoria'], 'UTF-8') : '');
        $this->db->bind(':condicion', $condicion);
        $this->db->bind(':visible_catalogo', $visibleCatalogo);
        $this->db->bind(':descripcion', !empty($datos['descripcion']) ? mb_strtoupper($datos['descripcion'], 'UTF-8') : null);
        $this->db->bind(':stock', $stockNuevo);
        $this->db->bind(':smin', $datos['stock_minimo'] ?? 5);
        $this->db->bind(':costo', $datos['ultimo_costo'] ?? 0);
        $this->db->bind(':cprom', $datos['costo_promedio'] ?? 0);
        $this->db->bind(':precio', $datos['precio'] ?? 0);
        $this->db->bind(':imagen', $datos['imagen'] ?? null);
        $this->db->bind(':diasGarantia', !empty($datos['dias_garantia']) ? (int)$datos['dias_garantia'] : null);
        $this->db->bind(':ofertaActiva', isset($datos['oferta_activa']) ? (int)$datos['oferta_activa'] : (int)($productoActual->oferta_activa ?? 0));
        $this->db->bind(':ofertaPorcentaje', isset($datos['oferta_porcentaje']) ? (float)$datos['oferta_porcentaje'] : (float)($productoActual->oferta_porcentaje ?? 0.00));
        $this->db->bind(':ofertaFechaInicio', !empty($datos['oferta_fecha_inicio']) ? $datos['oferta_fecha_inicio'] : ($productoActual->oferta_fecha_inicio ?? null));
        $this->db->bind(':ofertaFechaFin', !empty($datos['oferta_fecha_fin']) ? $datos['oferta_fecha_fin'] : ($productoActual->oferta_fecha_fin ?? null));

        if (!$this->db->execute()) {
            throw new Exception("Error al actualizar los datos del producto.");
        }

        // Mantener la suma de existencias por origen igual al stock general.
        if ($productoActual) {
            $stockAnterior = (int)($productoActual->stock ?? 0);
            $diferencia = $stockNuevo - $stockAnterior;

            if ($diferencia !== 0) {
                $asignaciones = $this->ajustarAtribucionStock((int)$datos['id'], $diferencia);
                $stockMovimiento = $stockAnterior;
                foreach ($asignaciones as $asignacion) {
                    $stockSiguiente = $stockMovimiento + ($diferencia > 0
                        ? (int)$asignacion['cantidad']
                        : -(int)$asignacion['cantidad']);
                    $this->registrarMovimiento(
                        (int)$datos['id'],
                        'AJUSTE_MANUAL',
                        (int)$asignacion['cantidad'],
                        null,
                        'AJUSTE MANUAL DE EXISTENCIAS DESDE INVENTARIO',
                        $asignacion['proveedor_id'],
                        $stockMovimiento,
                        $stockSiguiente
                    );
                    $stockMovimiento = $stockSiguiente;
                }
            }
        }

        $this->db->commit();
        return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Actualiza solo los campos de oferta de un producto.
     */
    public function actualizarOferta($id, $ofertaActiva, $ofertaPorcentaje, $ofertaFechaInicio, $ofertaFechaFin) {
        $this->db->query("UPDATE table_inventario 
                          SET oferta_activa = :ofertaActiva,
                              oferta_porcentaje = :ofertaPorcentaje,
                              oferta_fecha_inicio = :ofertaFechaInicio,
                              oferta_fecha_fin = :ofertaFechaFin
                          WHERE id = :id");
        
        $this->db->bind(':id', $id);
        $this->db->bind(':ofertaActiva', (int)$ofertaActiva);
        $this->db->bind(':ofertaPorcentaje', (float)$ofertaPorcentaje);
        $this->db->bind(':ofertaFechaInicio', !empty($ofertaFechaInicio) ? $ofertaFechaInicio : null);
        $this->db->bind(':ofertaFechaFin', !empty($ofertaFechaFin) ? $ofertaFechaFin : null);

        if (!$this->db->execute()) {
            throw new Exception("Error al actualizar la oferta del producto.");
        }
        return true;
    }

    /**
     * v3.0: Actualiza SOLO el flag visible_catalogo (toggle inline desde la tabla).
     *
     * @param int $id
     * @param int $visible 0|1
     * @return bool
     * @throws Exception si el producto no existe o el valor no es válido
     */
    public function actualizarVisibilidadCatalogo($id, $visible) {
        $visible = (int)$visible;
        if ($visible !== 0 && $visible !== 1) {
            throw new Exception("Valor de visibilidad inválido. Debe ser 0 o 1.");
        }

        // Verificar existencia
        $this->db->query("SELECT id, estado FROM table_inventario WHERE id = :id");
        $this->db->bind(':id', (int)$id);
        $producto = $this->db->single();
        if (!$producto) {
            throw new Exception("Producto no encontrado.");
        }

        // Advertir si intentan publicar un INACTIVO (no bloquea, solo se ignora)
        if ($visible === 1 && strtoupper((string)$producto->estado) !== 'ACTIVO') {
            // El catálogo público filtra por estado='ACTIVO' AND visible_catalogo=1,
            // así que publicar un INACTIVO no tendría efecto visible.
            // No bloqueamos, pero el admin debe saberlo.
            // Dejamos que se guarde el flag igual; el filtro de estado lo oculta.
        }

        $this->db->query("UPDATE table_inventario SET visible_catalogo = :vis WHERE id = :id");
        $this->db->bind(':vis', $visible);
        $this->db->bind(':id', (int)$id);

        if (!$this->db->execute()) {
            throw new Exception("Error al actualizar la visibilidad del producto.");
        }
        return true;
    }

    public function eliminar($id) {
        $this->db->query("DELETE FROM table_inventario WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    /**
     * Obtiene todos los códigos únicos existentes en el inventario.
     */
    public function obtenerCodigos() {
        $this->db->query("SELECT DISTINCT codigo FROM table_inventario WHERE codigo IS NOT NULL AND codigo != '' ORDER BY codigo ASC");
        return $this->db->resultSet();
    }

    /**
     * Obtiene todas las marcas únicas existentes en el inventario.
     */
    public function obtenerMarcas() {
        $this->db->query("SELECT DISTINCT marca FROM table_inventario WHERE marca IS NOT NULL AND marca != '' ORDER BY marca ASC");
        return $this->db->resultSet();
    }

    /**
     * Obtiene el siguiente número correlativo para un prefijo de código dado.
     */
    public function obtenerSiguienteCorrelativo($prefijo) {
        $this->db->query("SELECT codigo FROM table_inventario WHERE codigo LIKE :prefijo ORDER BY codigo DESC LIMIT 1");
        $this->db->bind(':prefijo', $prefijo . '%');
        $ultimo = $this->db->single();
        
        if ($ultimo && preg_match('/-(\d+)$/', $ultimo->codigo, $m)) {
            return (int)$m[1] + 1;
        }
        return 1;
    }

    /**
     * Registra un movimiento en el Kardex.
     * 
     * ⚠️ NO modifica el stock físico. Solo registra la bitácora.
     */
    public function registrarMovimiento($producto_id, $tipo, $cantidad, $referencia = null, $obs = null, $proveedorId = null, $stockAnteriorOverride = null, $stockActualOverride = null) {
        $this->db->query("SELECT stock FROM table_inventario WHERE id = :id");
        $this->db->bind(':id', $producto_id);
        $prod = $this->db->single();
        
        if (!$prod) {
            throw new Exception("No se encontró el producto #$producto_id para registrar el Kardex.");
        }

        $stock_actual = (int)$prod->stock;
        $es_entrada = in_array($tipo, ['ENTRADA_COMPRA', 'DEVOLUCION', 'GARANTIA'], true);
        $stock_anterior = $stockAnteriorOverride !== null
            ? (int)$stockAnteriorOverride
            : ($es_entrada ? ($stock_actual - $cantidad) : ($stock_actual + $cantidad));
        if ($stockActualOverride !== null) {
            $stock_actual = (int)$stockActualOverride;
        }

        $this->db->query("INSERT INTO table_kardex
                          (producto_id, proveedor_id, tipo_movimiento, cantidad, stock_anterior, stock_actual, referencia_id, usuario_id, observacion)
                          VALUES (:pid, :proveedor_id, :tipo, :cant, :ant, :act, :ref, :uid, :obs)");
        $this->db->bind(':pid', $producto_id);
        $this->db->bind(':proveedor_id', $proveedorId);
        $this->db->bind(':tipo', $tipo);
        $this->db->bind(':cant', $cantidad);
        $this->db->bind(':ant', $stock_anterior);
        $this->db->bind(':act', $stock_actual);
        $this->db->bind(':ref', $referencia);
        $this->db->bind(':uid', $_SESSION['user_id'] ?? null);
        $this->db->bind(':obs', $obs);
        
        if (!$this->db->execute()) {
            throw new Exception('No se pudo registrar el movimiento en el Kardex.');
        }
        return true;
    }

    /**
     * Obtiene los movimientos de Kardex con soporte para paginación y búsqueda.
     */
    public function obtenerKardexPaginado($producto_id, $limit = 10, $offset = 0, $search = null) {
        $where = "WHERE k.producto_id = :pid";
        if ($search) {
            $where .= " AND (k.tipo_movimiento LIKE :search
                            OR k.observacion LIKE :search
                            OR k.referencia_id LIKE :search
                            OR k.proveedor_id LIKE :search
                            OR p.nombre LIKE :search)";
        }

        $this->db->query("SELECT COUNT(*) as total
                          FROM table_kardex k
                          LEFT JOIN table_proveedores p ON p.id = k.proveedor_id
                          $where");
        $this->db->bind(':pid', $producto_id);
        if ($search) $this->db->bind(':search', "%$search%");
        $total = (int)$this->db->single()->total;

        $this->db->query("SELECT k.*, u.username, s.nombre as usuario_nombre, i.nombre as producto_nombre,
                                 COALESCE(
                                     p.nombre,
                                     (SELECT GROUP_CONCAT(DISTINCT fp.nombre ORDER BY fp.nombre SEPARATOR ', ')
                                      FROM table_facturas_detalle fd
                                      INNER JOIN table_proveedores fp ON fp.id = fd.proveedor_id
                                      WHERE fd.factura_id = k.referencia_id
                                        AND fd.producto_id = k.producto_id),
                                     'ORIGEN NO REGISTRADO'
                                 ) as proveedor_nombre
                          FROM table_kardex k
                          LEFT JOIN table_usuarios u ON k.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          LEFT JOIN table_inventario i ON k.producto_id = i.id
                          LEFT JOIN table_proveedores p ON p.id = k.proveedor_id
                          $where
                          ORDER BY k.fecha DESC, k.id DESC
                          LIMIT :limit OFFSET :offset");
        $this->db->bind(':pid', $producto_id);
        if ($search) $this->db->bind(':search', "%$search%");
        $this->db->bind(':limit', (int)$limit);
        $this->db->bind(':offset', (int)$offset);
        
        return ['data' => $this->db->resultSet(), 'total' => $total];
    }

    /**
     * Obtiene el historial de costos de un producto a partir de sus compras.
     */
    public function getCostHistory($productId) {
        $this->db->query("SELECT cd.costo_unitario, c.fecha
                          FROM table_compras_detalle cd
                          JOIN table_compras c ON cd.compra_id = c.id
                          WHERE cd.producto_id = :pid
                          ORDER BY c.fecha ASC");
        $this->db->bind(':pid', $productId);
        return $this->db->resultSet();
    }

    /**
     * Obtiene los productos que están en nivel crítico o agotados.
     */
    public function obtenerBajoStock() {
        $this->db->query("SELECT id, nombre, stock, stock_minimo FROM table_inventario WHERE stock <= stock_minimo ORDER BY stock ASC");
        return $this->db->resultSet();
    }

    /**
     * Obtiene el desglose de stock por proveedor para un producto.
     * Desglosa las unidades atribuidas a cada proveedor (incluyendo LOCAL).
     * @param int $productoId
     * @return array Array de objetos con proveedor_id, proveedor_nombre, cantidad, es_propio
     */
    public function obtenerStockPorProveedor($productoId) {
        $this->db->query("SELECT sp.proveedor_id, sp.cantidad, p.nombre as proveedor_nombre, p.es_propio
                          FROM table_stock_proveedor sp
                          INNER JOIN table_proveedores p ON sp.proveedor_id = p.id
                          WHERE sp.producto_id = :pid
                          ORDER BY p.es_propio DESC, p.nombre ASC");
        $this->db->bind(':pid', $productoId);
        return $this->db->resultSet();
    }

    public function descontarStockProveedor($productoId, $proveedorId, $cantidad) {
        $this->db->query("UPDATE table_stock_proveedor
                          SET cantidad = cantidad - :cantidad,
                              fecha_actualizacion = CURRENT_TIMESTAMP
                          WHERE producto_id = :producto_id
                            AND proveedor_id = :proveedor_id
                            AND cantidad >= :cantidad_disponible");
        $this->db->bind(':cantidad', (int)$cantidad);
        $this->db->bind(':producto_id', (int)$productoId);
        $this->db->bind(':proveedor_id', $proveedorId);
        $this->db->bind(':cantidad_disponible', (int)$cantidad);
        $this->db->execute();
        return $this->db->rowCount() > 0;
    }

    public function descontarStockPorOrigenes($productoId, $cantidad) {
        $porDescontar = (int)$cantidad;
        if ($porDescontar <= 0) {
            throw new Exception('La cantidad debe ser mayor a cero.');
        }

        $this->db->query("SELECT sp.proveedor_id, sp.cantidad
                          FROM table_stock_proveedor sp
                          INNER JOIN table_proveedores p ON p.id = sp.proveedor_id
                          WHERE sp.producto_id = :producto_id AND sp.cantidad > 0
                          ORDER BY p.es_propio DESC, sp.fecha_creacion ASC, sp.proveedor_id ASC");
        $this->db->bind(':producto_id', (int)$productoId);
        $origenes = $this->db->resultSet();
        $asignaciones = [];

        foreach ($origenes as $origen) {
            if ($porDescontar <= 0) {
                break;
            }
            $cantidadOrigen = min($porDescontar, (int)$origen->cantidad);
            if (!$this->descontarStockProveedor($productoId, $origen->proveedor_id, $cantidadOrigen)) {
                throw new Exception('El stock por proveedor cambió. Actualice la operación e intente de nuevo.');
            }
            $asignaciones[] = [
                'proveedor_id' => $origen->proveedor_id,
                'cantidad' => $cantidadOrigen
            ];
            $porDescontar -= $cantidadOrigen;
        }

        if ($porDescontar > 0) {
            throw new Exception('El stock por proveedor no alcanza para completar la operación.');
        }
        return $asignaciones;
    }

    public function incrementarStockProveedor($productoId, $proveedorId, $cantidad) {
        $this->db->query("INSERT INTO table_stock_proveedor (producto_id, proveedor_id, cantidad)
                          VALUES (:producto_id, :proveedor_id, :cantidad)
                          ON DUPLICATE KEY UPDATE cantidad = cantidad + :cantidad_actualizar,
                                                  fecha_actualizacion = CURRENT_TIMESTAMP");
        $this->db->bind(':producto_id', (int)$productoId);
        $this->db->bind(':proveedor_id', $proveedorId);
        $this->db->bind(':cantidad', (int)$cantidad);
        $this->db->bind(':cantidad_actualizar', (int)$cantidad);
        return $this->db->execute();
    }

    private function ajustarAtribucionStock($productoId, $diferencia) {
        $asignaciones = [];
        if ($diferencia > 0) {
            if (!$this->incrementarStockProveedor($productoId, 'LOCAL', $diferencia)) {
                throw new Exception('No se pudo ajustar el stock del negocio.');
            }
            return [['proveedor_id' => 'LOCAL', 'cantidad' => (int)$diferencia]];
        }

        $porDescontar = abs((int)$diferencia);
        $this->db->query("SELECT sp.proveedor_id, sp.cantidad
                          FROM table_stock_proveedor sp
                          INNER JOIN table_proveedores p ON p.id = sp.proveedor_id
                          WHERE sp.producto_id = :producto_id AND sp.cantidad > 0
                          ORDER BY p.es_propio DESC, sp.fecha_creacion ASC, sp.proveedor_id ASC");
        $this->db->bind(':producto_id', $productoId);
        foreach ($this->db->resultSet() as $origen) {
            if ($porDescontar <= 0) {
                break;
            }
            $cantidad = min($porDescontar, (int)$origen->cantidad);
            $this->db->query("UPDATE table_stock_proveedor
                              SET cantidad = cantidad - :cantidad,
                                  fecha_actualizacion = CURRENT_TIMESTAMP
                              WHERE producto_id = :producto_id
                                AND proveedor_id = :proveedor_id
                                AND cantidad >= :cantidad_actual");
            $this->db->bind(':cantidad', $cantidad);
            $this->db->bind(':producto_id', $productoId);
            $this->db->bind(':proveedor_id', $origen->proveedor_id);
            $this->db->bind(':cantidad_actual', $cantidad);
            if (!$this->db->execute()) {
                throw new Exception('No se pudo ajustar el stock asignado al origen.');
            }
            $asignaciones[] = [
                'proveedor_id' => $origen->proveedor_id,
                'cantidad' => $cantidad
            ];
            $porDescontar -= $cantidad;
        }

        if ($porDescontar > 0) {
            throw new Exception('El stock asignado por proveedor no coincide con el inventario.');
        }
        return $asignaciones;
    }

    private function normalizarStock($stock) {
        if ($stock === null || trim((string)$stock) === '') {
            return 0;
        }
        if (!is_numeric($stock) || (float)$stock < 0 || floor((float)$stock) !== (float)$stock) {
            throw new Exception('El stock debe ser un número entero igual o mayor a cero.');
        }
        return (int)$stock;
    }
}