<?php
/**
 * Controlador de Inventario
 * 
 * v3.0 (2026-10-21) — CONDICIÓN + VISIBILIDAD CATÁLOGO:
 *   • Nuevo endpoint `actualizar-visibilidad` (POST) para el toggle inline
 *     de `visible_catalogo` desde la tabla del inventario.
 *   • `guardar()` acepta y normaliza `condicion` ('NUEVO'|'USADO') y
 *     `visible_catalogo` (0|1) del payload.
 *   • `listar()` ahora propaga `condicion` y `visible_catalogo` (ya vienen
 *     del ModelInventario::listar con i.*).
 *   • Los métodos de Kardex y PDF no se tocan: siguen viendo todos los
 *     productos sin importar visibilidad (regla de negocio).
 */
class ControllerInventario extends Controller {
    private $inventarioModel;

    public function __construct() {
        AuthGuard::handle();
        $this->inventarioModel = $this->model('Inventario');
    }

    public function index() {
        // Permitir que Administradores, Mecánicos y Cajeros vean el stock
        RoleGuard::hasAccess(['ADMINISTRADOR', 'MECANICO', 'CAJERO']);
        $total = $this->inventarioModel->contarTotal();
        $data = [
            'titulo' => 'Control de Inventario',
            'user_role' => $_SESSION['user_role'],
            'total_items' => $total
        ];

        $this->view('inventario/index', $data);
    }

    public function listar() {
        // Detectar búsqueda manual o de DataTables (por compatibilidad)
        $searchValue = $_GET['search']['value'] ?? $_GET['search'] ?? $_GET['q'] ?? null;
        $search = ($searchValue !== '' && $searchValue !== null) ? $searchValue : null;

        // Soporte para paginación manual
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

        $items = $this->inventarioModel->listar($limit, $offset, $search);
        
        // Procesar las rutas de imágenes antes de enviar al frontend
        foreach ($items as $item) {
            if (!empty($item->imagen)) {
                // Si NO empieza con http o data:, le ponemos el prefijo local
                if (!str_starts_with($item->imagen, 'http') && !str_starts_with($item->imagen, 'data:')) {
                    $item->imagen = URLROOT . '/' . $item->imagen;
                }
            } else {
                $item->imagen = null;
            }

            // v3.0: normalizar tipos para el frontend
            $item->condicion = strtoupper($item->condicion ?? 'NUEVO');
            $item->visible_catalogo = (int)($item->visible_catalogo ?? 0);
        }

        $total = $this->inventarioModel->contarTotal();
        $totalFiltrados = $search ? $this->inventarioModel->contarFiltrados($search) : $total;

        return $this->jsonResponse([
            'success' => true,
            'data' => $items,
            'total' => $total,
            'totalFiltrados' => $totalFiltrados
        ]);
    }

    /**
     * Muestra el historial de movimientos (Kardex) para un producto específico.
     */
    public function kardex($producto_id = null) {
        if (!$producto_id) {
            redirect('inventario');
        }

        RoleGuard::isAdmin();
        $producto = $this->inventarioModel->obtenerPorId($producto_id);
        if (!$producto) {
            redirect('inventario?error=producto_no_encontrado');
        }

        if (!empty($producto->imagen)) {
            if (str_starts_with($producto->imagen, 'data:') || str_starts_with($producto->imagen, 'http')) {
                // Es URL externa o Base64, no hacemos nada con el archivo físico
            } else {
                // Validamos localmente
                if (!file_exists(dirname(APPROOT) . '/' . $producto->imagen)) {
                    $producto->imagen = null;
                }
            }
        }

        $costHistory = $this->inventarioModel->getCostHistory($producto_id);

        $this->view('inventario/kardex', [
            'titulo' => 'Kardex de ' . $producto->nombre,
            'producto' => $producto,
            'costHistory' => $costHistory
        ]);
    }

    /**
     * Endpoint AJAX para alimentar la tabla de movimientos de Kardex
     */
    public function kardexData($producto_id) {
        RoleGuard::isAdmin();
        $limit = $_GET['limit'] ?? 10;
        $offset = $_GET['offset'] ?? 0;
        $search = $_GET['q'] ?? null;

        $res = $this->inventarioModel->obtenerKardexPaginado($producto_id, (int)$limit, (int)$offset, $search);
        return $this->jsonResponse([
            'success' => true,
            'data' => $res['data'],
            'total' => $res['total']
        ]);
    }

    /**
     * Genera un PDF detallado (tipo lista) de un único movimiento de Kardex
     */
    public function imprimirMovimiento($id) {
        RoleGuard::isAdmin();
        $db = new Database();
        $db->query("SELECT k.*, i.nombre as producto_nombre, i.categoria, u.username, s.nombre as usuario_nombre,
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
                          JOIN table_inventario i ON k.producto_id = i.id
                          LEFT JOIN table_usuarios u ON k.usuario_id = u.id
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          LEFT JOIN table_proveedores p ON p.id = k.proveedor_id
                          WHERE k.id = :id");
        $db->bind(':id', $id);
        $movimiento = $db->single();

        if (!$movimiento) die("Movimiento no encontrado.");

        $tituloPestaña = 'MOVIMIENTO DE KARDEX - #' . str_pad((string)$movimiento->id, 6, '0', STR_PAD_LEFT);

        $pdfService = new PdfService();
        $pdfService->generarDocumento('kardex_individual', [
            'titulo_pestaña' => $tituloPestaña,
            'titulo_documento' => 'Detalle de Movimiento de Inventario',
            'documento_numero' => $tituloPestaña,
            'fecha_documento' => date('d/m/Y', strtotime($movimiento->fecha)),
            'doc_color' => '#2563eb',
            'mov' => $movimiento,
            'documento_id' => $movimiento->id
        ], $tituloPestaña . '.pdf');
        exit;
    }

    /**
     * Genera un PDF con todo el historial de Kardex del producto en formato de lista legible
     */
    public function imprimirKardexCompleto($producto_id) {
        RoleGuard::isAdmin();
        $producto = $this->inventarioModel->obtenerPorId($producto_id);
        if (!$producto) die("Producto no encontrado.");

        $db = new Database();
        $db->query("SELECT k.*, s.nombre as usuario_nombre,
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
                          LEFT JOIN table_proveedores p ON p.id = k.proveedor_id
                          WHERE k.producto_id = :pid ORDER BY k.fecha DESC, k.id DESC");
        $db->bind(':pid', $producto_id);
        $movimientos = $db->resultSet();

        $tituloPestaña = 'REPORTE KARDEX - ' . mb_strtoupper($producto->nombre, 'UTF-8');

        $pdfService = new PdfService();
        $pdfService->generarDocumento('kardex_reporte', [
            'titulo_pestaña' => $tituloPestaña,
            'titulo_documento' => 'Historial de Kardex',
            'documento_numero' => $tituloPestaña,
            'fecha_documento' => date('d/m/Y'),
            'doc_color' => '#16a34a',
            'producto' => $producto,
            'movimientos' => $movimientos,
            'documento_id' => $producto->id
        ], $tituloPestaña . '.pdf');
        exit;
    }

    /**
     * Guarda o actualiza un producto del inventario
     * 
     * v3.0: acepta y normaliza condicion ('NUEVO'|'USADO') y
     * visible_catalogo (0|1) del payload (FormData o JSON).
     */
    public function guardar() {
        RoleGuard::isAdmin();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Detectar si los datos vienen por JSON o por FormData (POST tradicional)
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            $input = [];
            
            if (strpos($contentType, 'application/json') !== false) {
                // Para JSON, leer del input stream
                $json = json_decode(file_get_contents('php://input'), true);
                $input = $json ?? [];
            } else {
                // Para FormData (multipart/form-data) y application/x-www-form-urlencoded, usar $_POST
                $input = $_POST;
            }

            if (empty($input['nombre']) || !isset($input['precio'])) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Nombre y precio son requeridos'], 400);
            }

            try {
                // Normalizar nombre del producto (Siempre en mayúsculas para integridad 2.0)
                if (!empty($input['nombre'])) {
                    $input['nombre'] = mb_strtoupper(trim($input['nombre']), 'UTF-8');
                }

                // Normalizar marca a mayúsculas
                if (!empty($input['marca'])) {
                    $input['marca'] = mb_strtoupper(trim($input['marca']), 'UTF-8');
                }

                // Normalizar descripción a mayúsculas
                if (!empty($input['descripcion'])) {
                    $input['descripcion'] = mb_strtoupper(trim($input['descripcion']), 'UTF-8');
                }

                // Normalizar código a mayúsculas
                if (!empty($input['codigo'])) {
                    $input['codigo'] = mb_strtoupper(trim($input['codigo']), 'UTF-8');
                }

                // ─── v3.0: Normalizar condicion y visible_catalogo ───
                $condicion = isset($input['condicion']) ? strtoupper(trim((string)$input['condicion'])) : null;
                if ($condicion !== null && !in_array($condicion, ['NUEVO', 'USADO'], true)) {
                    $condicion = 'NUEVO';
                }
                if ($condicion !== null) {
                    $input['condicion'] = $condicion;
                }

                if (array_key_exists('visible_catalogo', $input)) {
                    $input['visible_catalogo'] = (int)$input['visible_catalogo'] === 1 ? 1 : 0;
                }

                // Obtener el producto actual si es edición para gestionar el archivo viejo
                $prodActual = !empty($input['id']) ? $this->inventarioModel->obtenerPorId($input['id']) : null;

                // Procesar subida de imagen si se adjuntó un archivo
                if (isset($_FILES['imagen_archivo']) && $_FILES['imagen_archivo']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = UPLOADS_DIR . DIRECTORY_SEPARATOR . 'inventario' . DIRECTORY_SEPARATOR;
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                    $fileExtension = strtolower(pathinfo($_FILES['imagen_archivo']['name'], PATHINFO_EXTENSION));
                    // Nombre único basado en el tiempo y un hash aleatorio
                    $newFileName = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExtension;
                    $destPath = $uploadDir . $newFileName;

                    if (move_uploaded_file($_FILES['imagen_archivo']['tmp_name'], $destPath)) {
                        $oldFilePath = $prodActual && !empty($prodActual->imagen)
                            ? uploadFilePath((string)$prodActual->imagen)
                            : null;
                        if ($oldFilePath !== null) {
                            @unlink($oldFilePath);
                        }
                        // Asignamos la nueva ruta para guardar en la base de datos
                        $input['imagen'] = 'assets/uploads/inventario/' . $newFileName;
                    }
                } else {
                    // Si no se subió un archivo nuevo por $_FILES
                    if (empty($input['imagen'])) {
                        // Si el campo de texto está vacío, conservamos la imagen previa en edición o null en creación
                        $input['imagen'] = ($prodActual && isset($prodActual->imagen)) ? $prodActual->imagen : null;
                    } else {
                        // Si el usuario pegó una URL o Base64 en el campo de texto:
                        // Verificamos si antes había un archivo físico para borrarlo
                        if ($prodActual && !empty($prodActual->imagen) && is_string($prodActual->imagen)) {
                            $oldFilePath = uploadFilePath($prodActual->imagen);
                            $newFilePath = uploadFilePath((string)$input['imagen']);
                            if ($oldFilePath !== null && $newFilePath === null) {
                                @unlink($oldFilePath);
                            }
                        }
                    }
                }

                if (!empty($input['id'])) {
                    $res = $this->inventarioModel->actualizar($input);
                    $mensaje = 'Producto actualizado correctamente.';
                } else {
                    $res = $this->inventarioModel->crear($input);
                    $mensaje = 'Producto creado correctamente.';
                }

                return $this->jsonResponse(['success' => $res, 'mensaje' => $mensaje]);
            } catch (Exception $e) {
                return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
            }
        }
    }

    /**
     * Endpoint AJAX: devuelve códigos existentes y sugiere correlativo según prefijo
     * GET /inventario/codigos?prefijo=BOMGAS-
     */
    public function codigos() {
        $prefijo = $_GET['prefijo'] ?? null;
        $codigos = $this->inventarioModel->obtenerCodigos();
        $sugerido = null;

        if ($prefijo && $prefijo !== '') {
            $correlativo = $this->inventarioModel->obtenerSiguienteCorrelativo($prefijo);
            $sugerido = $prefijo . str_pad((string)$correlativo, 3, '0', STR_PAD_LEFT);
        }

        return $this->jsonResponse([
            'success' => true,
            'codigos' => array_column($codigos, 'codigo'),
            'sugerido' => $sugerido
        ]);
    }

    /**
     * Endpoint AJAX: devuelve todas las marcas únicas existentes en el inventario
     * GET /inventario/marcas
     */
    public function marcas() {
        $marcas = $this->inventarioModel->obtenerMarcas();
        return $this->jsonResponse([
            'success' => true,
            'marcas' => array_column($marcas, 'marca')
        ]);
    }

    /**
     * Inactiva un producto del inventario (Borrado lógico)
     * Se cambia el estado a 'INACTIVO' para preservar el historial contable.
     */
    public function eliminar($id) {
        RoleGuard::isAdmin();
        $res = $this->inventarioModel->eliminar($id);
        return $this->jsonResponse(['success' => $res, 'mensaje' => $res ? 'Producto inactivado correctamente' : 'Error al procesar la solicitud']);
    }

    /**
     * Configurar oferta para un producto
     * POST /inventario/oferta
     */
    public function oferta() {
        RoleGuard::isAdmin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        // Leer input según Content-Type
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $input = [];
        
        if (strpos($contentType, 'application/json') !== false) {
            // Para JSON, leer del input stream
            $json = json_decode(file_get_contents('php://input'), true);
            $input = $json ?? [];
        } else {
            // Para FormData (multipart/form-data) y application/x-www-form-urlencoded, usar $_POST
            $input = $_POST;
        }

        $id = (int)($input['id'] ?? 0);
        if (!$id) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de producto requerido'], 400);
        }

        // Verificar que el producto existe y tiene stock > 1
        $producto = $this->inventarioModel->obtenerPorId($id);
        if (!$producto) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Producto no encontrado'], 404);
        }

        if ($producto->stock <= 1) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'El producto debe tener stock mayor a 1 unidad para poder ponerlo en oferta'], 400);
        }

        $ofertaActiva = isset($input['oferta_activa']) ? (int)$input['oferta_activa'] : 0;
        $ofertaPorcentaje = isset($input['oferta_porcentaje']) ? (float)$input['oferta_porcentaje'] : 0.00;
        $ofertaFechaInicio = !empty($input['oferta_fecha_inicio']) ? $input['oferta_fecha_inicio'] : null;
        $ofertaFechaFin = !empty($input['oferta_fecha_fin']) ? $input['oferta_fecha_fin'] : null;

        // Validaciones
        if ($ofertaActiva) {
            // Validar que se proporcione porcentaje de descuento
            if ($ofertaPorcentaje <= 0 || $ofertaPorcentaje > 100) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'El porcentaje de oferta es obligatorio y debe estar entre 1 y 100'], 400);
            }
            
            // Validar que se proporcione al menos fecha de inicio o fecha de fin
            if (empty($ofertaFechaInicio) && empty($ofertaFechaFin)) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'Debe especificar al menos una fecha (inicio o fin) para la oferta'], 400);
            }
            
            if ($ofertaFechaInicio && $ofertaFechaFin && $ofertaFechaInicio > $ofertaFechaFin) {
                return $this->jsonResponse(['success' => false, 'mensaje' => 'La fecha de inicio no puede ser posterior a la fecha de fin'], 400);
            }
        }

        try {
            $res = $this->inventarioModel->actualizarOferta(
                $id,
                $ofertaActiva,
                $ofertaPorcentaje,
                $ofertaFechaInicio,
                $ofertaFechaFin
            );
            
            $mensaje = $ofertaActiva 
                ? 'Oferta activada correctamente' 
                : 'Oferta desactivada correctamente';

            return $this->jsonResponse(['success' => $res, 'mensaje' => $mensaje]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    /**
     * Elimina la oferta de un producto (la desactiva y limpia los campos)
     * DELETE /inventario/oferta/{id}
     */
    public function eliminarOferta($id) {
        RoleGuard::isAdmin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        $id = (int)$id;
        if (!$id) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de producto requerido'], 400);
        }

        // Verificar que el producto existe
        $producto = $this->inventarioModel->obtenerPorId($id);
        if (!$producto) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Producto no encontrado'], 404);
        }

        try {
            // Desactivar oferta y limpiar campos
            $res = $this->inventarioModel->actualizarOferta(
                $id,
                0,           // oferta_activa = 0
                0.00,        // oferta_porcentaje = 0
                null,        // oferta_fecha_inicio = null
                null         // oferta_fecha_fin = null
            );
            
            return $this->jsonResponse(['success' => $res, 'mensaje' => 'Oferta eliminada correctamente']);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    /**
     * v3.0: Actualiza SOLO el flag visible_catalogo de un producto (toggle inline).
     * 
     * POST /inventario/actualizar-visibilidad
     * Payload JSON: { "id": <int>, "visible_catalogo": 0|1 }
     * 
     * Regla:
     *   - Solo ADMINISTRADOR puede cambiar la visibilidad.
     *   - El producto debe existir.
     *   - No valida stock ni estado: si está INACTIVO, el catálogo público
     *     lo seguirá ocultando por el filtro estado='ACTIVO'.
     */
    public function actualizarVisibilidad() {
        RoleGuard::isAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Método no permitido'], 405);
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $input = [];
        if (strpos($contentType, 'application/json') !== false) {
            $json = json_decode(file_get_contents('php://input'), true);
            $input = $json ?? [];
        } else {
            $input = $_POST;
        }

        $id = (int)($input['id'] ?? 0);
        if (!$id) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de producto requerido'], 400);
        }

        if (!array_key_exists('visible_catalogo', $input)) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'Campo visible_catalogo requerido'], 400);
        }

        $visible = (int)$input['visible_catalogo'];
        if ($visible !== 0 && $visible !== 1) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'visible_catalogo debe ser 0 o 1'], 400);
        }

        try {
            $this->inventarioModel->actualizarVisibilidadCatalogo($id, $visible);

            $mensaje = $visible
                ? 'Producto publicado en el catálogo.'
                : 'Producto oculto del catálogo.';

            return $this->jsonResponse([
                'success' => true,
                'mensaje' => $mensaje,
                'visible_catalogo' => $visible
            ]);
        } catch (Exception $e) {
            return $this->jsonResponse(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtiene el desglose de stock por proveedor para un producto.
     * GET /inventario/stockPorProveedor/{productoId}
     */
    public function stockPorProveedor($productoId = null) {
        if (!$productoId) {
            return $this->jsonResponse(['success' => false, 'mensaje' => 'ID de producto requerido'], 400);
        }

        $stockPorProveedor = $this->inventarioModel->obtenerStockPorProveedor((int)$productoId);

        return $this->jsonResponse([
            'success' => true,
            'data' => $stockPorProveedor ?: []
        ]);
    }
}