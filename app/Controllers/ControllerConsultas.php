<?php
use chillerlan\QRCode\{QRCode, QROptions};
use chillerlan\QRCode\Output\QRGdImagePNG;

/**
 * Controlador para consultas públicas (Historial mediante QR)
 * El nombre 'Consultas' evita conflictos con carpetas del sistema.
 */
class ControllerConsultas extends Controller {

    private $vehiculoModel;
    private $ordenModel;

    public function __construct() {
        // Acceso público sin AuthGuard::handle()
        $this->vehiculoModel = $this->model('Vehiculo');
        $this->ordenModel = $this->model('Orden');
    }

    public function generateVehicleQr($placa) {
        ini_set('display_errors', 0);

        $placa = strtoupper(trim($placa));

        if (!class_exists('chillerlan\QRCode\QRCode')) {
            return $this->jsonResponse(['success' => false, 'error' => 'Librería QRCode no encontrada. Ejecute composer install.'], 500);
        }

        if (!extension_loaded('gd')) {
            return $this->jsonResponse(['success' => false, 'error' => 'La extensión PHP GD no está activa en su servidor.'], 500);
        }

        if (empty($placa)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Placa no proporcionada.']);
            exit;
        }

        $publicHistoryUrl = URLROOT . '/consultas/showVehicleHistoryByQr/' . $placa;

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel'        => 1,
            'scale'           => 8,
            'outputBase64'    => false,
            'bgColor'         => [255, 255, 255],
            'moduleValues'    => [0 => [0, 0, 0], 1 => [255, 255, 255]],
        ]);

        try {
            $qrcode = new QRCode($options);
            $imageData = $qrcode->render($publicHistoryUrl);

            while (ob_get_level() > 0) ob_end_clean();

            if (strpos($imageData, 'data:image/png;base64,') === 0) {
                $imageData = base64_decode(str_replace('data:image/png;base64,', '', $imageData));
            }

            if (substr($imageData, 0, 8) !== "\x89PNG\x0d\x0a\x1a\x0a") {
                error_log("Error: La salida del QR no es un PNG válido para placa $placa.");
                throw new Exception("La librería no generó una imagen PNG válida.");
            }

            header('Content-Type: image/png');
            header('Content-Length: ' . strlen($imageData));
            header('Cache-Control: no-store, no-cache, must-revalidate');

            echo $imageData;
            exit;
        } catch (Throwable $e) {
            error_log("Error generando QR para placa $placa: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Error al generar el código QR.']);
            exit;
        }
    }

    private function parseKilometrajeNumerico($kmRaw) {
        if ($kmRaw === null || $kmRaw === '') return null;
        $digits = preg_replace('/[^0-9]/', '', (string)$kmRaw);
        if ($digits === '') return null;
        return (int)$digits;
    }

    private function calcularMantenimientoAceite($ordenes, $eventosUnificados) {
        $intervaloPorDefecto = 5000;
        $ultimoKm = null;
        $ultimoKmFecha = null;
        $ultimoCambioAceiteKm = null;
        $ultimoCambioAceiteFecha = null;
        $ultimoCambioAceiteDetalle = null;

        foreach ($ordenes as $os) {
            $kmNum = $this->parseKilometrajeNumerico($os->kilometraje ?? '');
            if ($kmNum !== null && $ultimoKm === null) {
                $ultimoKm = $kmNum;
                $ultimoKmFecha = $os->fecha_ingreso ?? null;
            }

            $textoOs = strtoupper(
                ($os->diagnostico_entrada ?? '') . ' ' .
                ($os->diagnostico_salida ?? '') . ' ' .
                ($os->observaciones ?? '')
            );
            foreach ($os->items_facturados ?? [] as $it) {
                $textoOs .= ' ' . strtoupper($it->descripcion ?? '');
            }
            foreach ($os->servicios_data ?? [] as $srv) {
                $textoOs .= ' ' . strtoupper($srv->descripcion ?? '');
            }
            foreach ($os->repuestos_data ?? [] as $rep) {
                $textoOs .= ' ' . strtoupper($rep->descripcion ?? '');
            }

            if ($ultimoCambioAceiteKm === null && (strpos($textoOs, 'ACEITE') !== false || strpos($textoOs, 'LUBRICANTE') !== false)) {
                if ($kmNum !== null) {
                    $ultimoCambioAceiteKm = $kmNum;
                    $ultimoCambioAceiteFecha = $os->fecha_ingreso ?? null;
                    $ultimoCambioAceiteDetalle = 'Orden #' . $os->id;
                }
            }
        }

        if ($ultimoCambioAceiteKm === null) {
            foreach ($eventosUnificados as $ev) {
                $textoEv = strtoupper(($ev['titulo'] ?? '') . ' ' . ($ev['subtitulo'] ?? ''));
                foreach ($ev['items'] ?? [] as $it) {
                    $textoEv .= ' ' . strtoupper($it->descripcion ?? '');
                }
                if (strpos($textoEv, 'ACEITE') !== false || strpos($textoEv, 'LUBRICANTE') !== false) {
                    $ultimoCambioAceiteFecha = $ev['fecha'] ?? null;
                    $ultimoCambioAceiteDetalle = $ev['titulo'] ?? 'Registro de servicio';
                    if ($ultimoKm !== null) {
                        $ultimoCambioAceiteKm = $ultimoKm;
                    }
                    break;
                }
            }
        }

        $baseKm = $ultimoCambioAceiteKm ?? $ultimoKm;
        $proximoKm = $baseKm !== null ? ($baseKm + $intervaloPorDefecto) : null;
        $kmRestantes = ($proximoKm !== null && $ultimoKm !== null) ? ($proximoKm - $ultimoKm) : null;

        return [
            'ultimo_km'                    => $ultimoKm,
            'ultimo_km_fecha'              => $ultimoKmFecha,
            'intervalo_km'                 => $intervaloPorDefecto,
            'ultimo_cambio_aceite_km'      => $ultimoCambioAceiteKm,
            'ultimo_cambio_aceite_fecha'   => $ultimoCambioAceiteFecha,
            'ultimo_cambio_aceite_detalle' => $ultimoCambioAceiteDetalle,
            'proximo_cambio_aceite_km'     => $proximoKm,
            'km_restantes_aceite'          => $kmRestantes,
        ];
    }

    public function showVehicleHistoryByQr($placa) {
        $placa = strtoupper(trim($placa));
        if (empty($placa)) {
            $this->view('errores/404', ['titulo' => 'Vehículo no encontrado']);
            exit;
        }

        $vehiculo = $this->vehiculoModel->buscarPorPlaca($placa);
        if (!$vehiculo) {
            $this->view('errores/404', ['titulo' => 'Vehículo no encontrado']);
            exit;
        }

        $historial = $this->vehiculoModel->obtenerHistorial($placa) ?: [];
        $facturaModel = $this->model('Facturacion');
        $db = new Database();

        // Todas las facturas válidas asociadas a la placa (no PENDIENTE, no ANULADO)
        $db->query("SELECT id, orden_id, origen, status, subtotal, iva_monto, total, pago_efectivo, pago_transferencia, saldo_pendiente, observaciones, fecha
                    FROM table_facturas
                    WHERE placa = :placa AND status != 'ANULADO' AND status != 'PENDIENTE'
                    ORDER BY fecha DESC, id DESC");
        $db->bind(':placa', $placa);
        $facturasRaw = $db->resultSet() ?: [];

        $facturasPorOrden = [];
        $facturasDirectas = [];

        foreach ($facturasRaw as $fac) {
            $db->query("SELECT descripcion, cantidad, precio_unitario
                        FROM table_facturas_detalle
                        WHERE factura_id = :fid
                        ORDER BY id ASC");
            $db->bind(':fid', $fac->id);
            $fac->items = $db->resultSet() ?: [];

            if (!empty($fac->orden_id)) {
                $facturasPorOrden[(int)$fac->orden_id] = $fac;
            } else {
                $facturasDirectas[] = $fac;
            }
        }

        foreach ($historial as &$itemH) {
            $itemH->checklist_data = $this->ordenModel->obtenerChecklist($itemH->id);
            $itemH->servicios_data = $this->ordenModel->obtenerServicios($itemH->id);
            $itemH->repuestos_data = $this->ordenModel->obtenerRepuestos($itemH->id);
            $facturaVinculada = $facturasPorOrden[(int)$itemH->id] ?? null;
            $itemH->factura_vinculada = $facturaVinculada;

            $itemH->items_facturados = [];
            if ($facturaVinculada) {
                $vDetalle = $facturaModel->obtenerVentaCompleta($facturaVinculada->id);
                $itemH->items_facturados = array_map(function($item) {
                    return (object)[
                        'descripcion'     => $item->descripcion,
                        'cantidad'        => $item->cantidad,
                        'precio_unitario' => $item->precio_unitario
                    ];
                }, $vDetalle->items ?? ($facturaVinculada->items ?? []));
            }
        }
        unset($itemH);

        // Garantías aplicadas a la placa
        $db->query("SELECT g.id, g.factura_original_id, g.tipo_garantia, g.motivo, g.monto_total, g.destino_repuesto, g.fecha
                    FROM table_garantias g
                    WHERE g.placa = :placa
                    ORDER BY g.fecha DESC, g.id DESC");
        $db->bind(':placa', $placa);
        $garantias = $db->resultSet() ?: [];

        // Devoluciones asociadas a facturas de la placa
        $db->query("SELECT d.id, d.factura_id, d.descripcion, d.cantidad, d.monto_devuelto, d.destino, d.motivo, d.fecha
                    FROM table_devoluciones d
                    INNER JOIN table_facturas f ON d.factura_id = f.id
                    WHERE f.placa = :placa
                    ORDER BY d.fecha DESC, d.id DESC");
        $db->bind(':placa', $placa);
        $devoluciones = $db->resultSet() ?: [];

        // Cronología unificada: Orden + Factura vinculada van en UNA SOLA entrada consolidada
        $eventosUnificados = [];

        foreach ($historial as $os) {
            $fac = $os->factura_vinculada ?? null;
            $tieneFactura = !empty($fac);
            $codigoFac = $tieneFactura ? ('FAC-' . str_pad($fac->id, 4, '0', STR_PAD_LEFT)) : null;

            $eventosUnificados[] = [
                'fecha'               => $tieneFactura ? $fac->fecha : $os->fecha_ingreso,
                'fecha_orden'         => $os->fecha_ingreso,
                'categoria'           => $tieneFactura ? 'ORDEN_FACTURADA' : 'ORDEN',
                'etiqueta'            => $tieneFactura ? ('Orden #' . $os->id . ' · ' . $codigoFac) : ('Orden #' . $os->id),
                'estado'              => $os->estado ?? 'RECIBIDO',
                'estado_factura'      => $tieneFactura ? ($fac->status ?? 'COMPLETADO') : null,
                'titulo'              => $tieneFactura
                    ? ('Atención de Taller (Orden #' . $os->id . ' · ' . $codigoFac . ')')
                    : ('Orden de Servicio #' . $os->id),
                'subtitulo'           => (!empty($os->kilometraje) ? 'Km: ' . $os->kilometraje . ' · ' : '') . ($os->diagnostico_entrada ?: 'Servicio de taller'),
                'diagnostico_entrada' => $os->diagnostico_entrada ?? '',
                'diagnostico_salida'  => $os->diagnostico_salida ?? '',
                'observaciones'       => $os->observaciones ?? '',
                'tecnico'             => $os->mecanico_nombre ?? null,
                'checklist'           => $os->checklist_data ?? [],
                'servicios'           => $os->servicios_data ?? [],
                'items'               => $tieneFactura ? ($fac->items ?? []) : [],
                'subtotal'            => $tieneFactura ? (float)($fac->subtotal ?? 0) : null,
                'iva_monto'           => $tieneFactura ? (float)($fac->iva_monto ?? 0) : null,
                'saldo_pendiente'     => $tieneFactura ? (float)($fac->saldo_pendiente ?? 0) : null,
                'monto'               => $tieneFactura ? (float)($fac->total ?? 0) : null
            ];
        }

        foreach ($facturasDirectas as $f) {
            $codigoFac = 'FAC-' . str_pad($f->id, 4, '0', STR_PAD_LEFT);
            $eventosUnificados[] = [
                'fecha'               => $f->fecha,
                'fecha_orden'         => null,
                'categoria'           => 'FACTURA_DIRECTA',
                'etiqueta'            => $codigoFac,
                'estado'              => $f->status ?? 'COMPLETADO',
                'estado_factura'      => $f->status ?? 'COMPLETADO',
                'titulo'              => 'Facturación Directa — ' . $codigoFac,
                'subtitulo'           => ($f->origen ?: 'MOSTRADOR') . (!empty($f->observaciones) ? ' · ' . $f->observaciones : ''),
                'diagnostico_entrada' => '',
                'diagnostico_salida'  => '',
                'observaciones'       => $f->observaciones ?? '',
                'tecnico'             => null,
                'checklist'           => [],
                'servicios'           => [],
                'items'               => $f->items ?? [],
                'subtotal'            => (float)($f->subtotal ?? 0),
                'iva_monto'           => (float)($f->iva_monto ?? 0),
                'saldo_pendiente'     => (float)($f->saldo_pendiente ?? 0),
                'monto'               => (float)($f->total ?? 0)
            ];
        }

        foreach ($garantias as $g) {
            $eventosUnificados[] = [
                'fecha'               => $g->fecha,
                'fecha_orden'         => null,
                'categoria'           => 'GARANTIA',
                'etiqueta'            => 'GAR-' . str_pad($g->id, 4, '0', STR_PAD_LEFT),
                'estado'              => $g->tipo_garantia ?? 'SERVICIO',
                'estado_factura'      => null,
                'titulo'              => 'Garantía Aplicada #' . $g->id . ' (' . ($g->tipo_garantia ?? 'SERVICIO') . ')',
                'subtitulo'           => $g->motivo ?: 'Atención por garantía',
                'diagnostico_entrada' => '',
                'diagnostico_salida'  => '',
                'observaciones'       => '',
                'tecnico'             => null,
                'checklist'           => [],
                'servicios'           => [],
                'items'               => [],
                'subtotal'            => null,
                'iva_monto'           => null,
                'saldo_pendiente'     => null,
                'monto'               => (float)($g->monto_total ?? 0)
            ];
        }

        foreach ($devoluciones as $d) {
            $eventosUnificados[] = [
                'fecha'               => $d->fecha,
                'fecha_orden'         => null,
                'categoria'           => 'DEVOLUCION',
                'etiqueta'            => 'DEV-' . str_pad($d->id, 4, '0', STR_PAD_LEFT),
                'estado'              => $d->destino ?? 'STOCK',
                'estado_factura'      => null,
                'titulo'              => 'Devolución #' . $d->id . (!empty($d->descripcion) ? ' — ' . $d->descripcion : ''),
                'subtitulo'           => ($d->cantidad ? 'Cant.: ' . $d->cantidad . ' · ' : '') . ($d->motivo ?: 'Devolución registrada'),
                'diagnostico_entrada' => '',
                'diagnostico_salida'  => '',
                'observaciones'       => '',
                'tecnico'             => null,
                'checklist'           => [],
                'servicios'           => [],
                'items'               => [],
                'subtotal'            => null,
                'iva_monto'           => null,
                'saldo_pendiente'     => null,
                'monto'               => (float)($d->monto_devuelto ?? 0)
            ];
        }

        usort($eventosUnificados, function($a, $b) {
            return strtotime($b['fecha'] ?? '1970-01-01') - strtotime($a['fecha'] ?? '1970-01-01');
        });

        $mantenimientoAceite = $this->calcularMantenimientoAceite($historial, $eventosUnificados);

        $data = [
            'titulo'               => 'Historial Vehicular: ' . $placa,
            'vehiculo'             => $vehiculo,
            'historial'            => $historial,
            'facturas'             => $facturasRaw,
            'garantias'            => $garantias,
            'devoluciones'         => $devoluciones,
            'eventos_unificados'   => $eventosUnificados,
            'mantenimiento_aceite' => $mantenimientoAceite
        ];

        $this->view('public/vehicle_history_qr', $data);
    }
}