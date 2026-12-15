<?php
/**
 * MAPEO DE RUTAS EXPLÍCITAS
 * 
 * v3.1 (2026-10-13):
 *   • Se agregó 'email/preview' => 'Email@preview' para la vista previa
 *     del email antes de enviarlo.
 * v3.3 (2026-12-02):
 *   • Se agregaron rutas para listar, crear en servidor, restaurar y eliminar
 *     respaldos de base de datos desde el panel de mantenimiento.
 */
return [
    // Garantías
        'garantia'                    => 'Garantia@index',
        'garantia/listarFacturas'     => 'Garantia@listarFacturas',
        'garantia/getDetalleFactura'  => 'Garantia@getDetalleFactura',
        'garantia/procesar'           => 'Garantia@procesar',
        'garantia/historial'          => 'Garantia@historial',
        'garantia/detalle'            => 'Garantia@detalle',
        'garantia/pdf'                => 'Garantia@pdf',
        'garantia/imprimir'           => 'Garantia@imprimir',

    // Devoluciones
    'devoluciones'           => 'Devoluciones@index',
    'devoluciones/historial' => 'Devoluciones@historial',
    'devoluciones/detalle'   => 'Devoluciones@detalle',
    'devoluciones/pdf'       => 'Devoluciones@pdf',
    'devoluciones/imprimir'  => 'Devoluciones@imprimir',

    // Emails
    'email'                     => 'Email@index',
    'email/listar'              => 'Email@listar',
    'email/enviar'              => 'Email@enviar',
    'email/enviar-plantilla'    => 'Email@enviarConPlantilla',
    'email/preview'             => 'Email@preview',
    'email/getClientes'         => 'Email@getClientes',
    'email/obtener'             => 'Email@obtener',
    'email/reenviar'            => 'Email@reenviar',
    'email/plantillas'          => 'Email@plantillas',
    'email/plantillas/listar'   => 'Email@listarPlantillas',
    'email/plantillas/guardar'  => 'Email@guardarPlantilla',
    'email/plantillas/eliminar' => 'Email@eliminarPlantilla',
    'email/plantillas/obtener'  => 'Email@obtenerPlantilla',

    // Presupuestos
    'presupuesto'                        => 'Presupuesto@index',
    'presupuesto/listar'                 => 'Presupuesto@listar',
    'presupuesto/crear'                  => 'Presupuesto@crear',
    'presupuesto/editar'                 => 'Presupuesto@editar',
    'presupuesto/ver'                    => 'Presupuesto@ver',
    'presupuesto/guardar'                => 'Presupuesto@guardar',
    'presupuesto/actualizar'             => 'Presupuesto@actualizar',
    'presupuesto/cambiarEstado'          => 'Presupuesto@cambiarEstado',
    'presupuesto/eliminar'               => 'Presupuesto@eliminar',
    'presupuesto/pdf'                    => 'Presupuesto@pdf',
    'presupuesto/imprimir'               => 'Presupuesto@imprimir',
    'presupuesto/enviarEmail'            => 'Presupuesto@enviarEmail',
    'presupuesto/buscarProductos'        => 'Presupuesto@buscarProductos',
    'presupuesto/buscarClientes'         => 'Presupuesto@buscarClientes',
    'presupuesto/getStats'               => 'Presupuesto@getStats',
    'presupuesto/activar'                => 'Presupuesto@activar',
    'presupuesto/buscarActivos'          => 'Presupuesto@buscarActivos',
    'presupuesto/obtenerActivoCompleto'  => 'Presupuesto@obtenerActivoCompleto',
    'presupuesto/liberarInventario'      => 'Presupuesto@liberarInventario',
    'presupuesto/iniciarProceso'         => 'Presupuesto@iniciarProceso',
    'presupuesto/obtenerReservas'        => 'Presupuesto@obtenerReservas',
    'presupuesto/obtener'                => 'Presupuesto@obtener',
    'presupuesto/aceptar'                => 'Presupuesto@aceptar',
    'presupuesto/convertirAVenta'        => 'Presupuesto@convertirAVenta',

    // Auth
    'login'              => 'Auth@index',
    'logout'             => 'Auth@logout',
    'mi-perfil'          => 'Perfil@index',
    'solicitudes-acceso' => 'Auth@solicitudes',

    // Venta - Buscar presupuestos activos
    'venta/buscarPresupuestosActivos' => 'Venta@buscarPresupuestosActivos',

    // Taller - Corrección de rutas con guiones bajos
    'taller/nueva_orden'              => 'Taller@nuevaOrden',
    'taller/buscarPresupuestosActivos' => 'Taller@buscarPresupuestosActivos',
        'taller/listarVehiculosCerrados'  => 'Taller@listarVehiculosCerrados',

    // Catálogo público - rutas con guiones
    'catalogo/procesar-pedido'    => 'Catalogo@procesarPedido',
    'catalogo/agregar-carrito'    => 'Catalogo@agregarCarrito',
    'catalogo/actualizar-carrito' => 'Catalogo@actualizarCarrito',
    'catalogo/eliminar-carrito'   => 'Catalogo@eliminarCarrito',
    'catalogo/contar-carrito'     => 'Catalogo@contarCarrito',
    'catalogo/limpiar-carrito'    => 'Catalogo@limpiarCarrito',

    // Catálogo staff - gestión de pedidos
    'catalogo/pedidos-pendientes'            => 'Catalogo@pedidosPendientes',
    'catalogo/pedidos-procesados'            => 'Catalogo@pedidosProcesados',
    'catalogo/ver-pedido'                    => 'Catalogo@verPedido',
    'catalogo/procesar-pedido-staff'         => 'Catalogo@procesarPedidoStaff',
    'catalogo/cancelar-pedido-staff'         => 'Catalogo@cancelarPedidoStaff',
    'catalogo/notificaciones-pedidos'        => 'Catalogo@notificacionesPedidos',
    'catalogo/listar-pedidos-pendientes-api' => 'Catalogo@listarPedidosPendientesApi',

    // Inventario — v3.0: toggle inline de visibilidad en catálogo público
    'inventario/actualizar-visibilidad' => 'Inventario@actualizarVisibilidad',

    // --- SETUP ---
    'setup'                     => 'Setup@index',
    'setup/probarConexionDb'    => 'Setup@probarConexionDb',
    'setup/guardarConexionDb'   => 'Setup@guardarConexionDb',
    'setup/instalar'            => 'Setup@instalar',
    'setup/empresa'             => 'Setup@empresa',
    'setup/guardarEmpresa'      => 'Setup@guardarEmpresa',
    'setup/superusuario'        => 'Setup@superusuario',
    'setup/guardarSuperusuario' => 'Setup@guardarSuperusuario',

    // --- MANTENIMIENTO / SUSPENDIDO ---
    'mantenimiento'                     => 'Mantenimiento@index',
    'mantenimiento/estado'              => 'Mantenimiento@estado',
    'mantenimiento/estado-publico'      => 'Mantenimiento@estadoPublico',
    'mantenimiento/toggleMantenimiento' => 'Mantenimiento@toggleMantenimiento',
    'mantenimiento/toggleSuspendido'    => 'Mantenimiento@toggleSuspendido',
    'mantenimiento/actualizarMensaje'   => 'Mantenimiento@actualizarMensaje',
    'mantenimiento/actionToggleBypass'  => 'Mantenimiento@actionToggleBypass',
    'mantenimiento/actionSaveEmailConfig' => 'Mantenimiento@actionSaveEmailConfig',
    'mantenimiento/actionTestEmailConnection' => 'Mantenimiento@actionTestEmailConnection',
    'mantenimiento/actionSendTestEmail' => 'Mantenimiento@actionSendTestEmail',

    // Monitoreo, diagnóstico y limpieza
    'mantenimiento/actionMonitor'          => 'Mantenimiento@actionMonitor',
    'mantenimiento/actionDiagnostics'      => 'Mantenimiento@actionDiagnostics',
    'mantenimiento/actionCleanTemp'        => 'Mantenimiento@actionCleanTemp',
    'mantenimiento/actionCleanOrphanUploads' => 'Mantenimiento@actionCleanOrphanUploads',

    // Herramientas de sistema: Explorador y editor de archivos
    'mantenimiento/actionList'            => 'Mantenimiento@actionList',
    'mantenimiento/actionReadFile'        => 'Mantenimiento@actionReadFile',
    'mantenimiento/actionSaveFile'        => 'Mantenimiento@actionSaveFile',
    'mantenimiento/actionDeleteFile'      => 'Mantenimiento@actionDeleteFile',
    'mantenimiento/actionDeleteDirectory' => 'Mantenimiento@actionDeleteDirectory',
    'mantenimiento/actionRename'          => 'Mantenimiento@actionRename',

    // Herramientas de sistema: Base de datos, backups y restauración
    'mantenimiento/actionGetTables'             => 'Mantenimiento@actionGetTables',
    'mantenimiento/actionProtectedTablesStatus' => 'Mantenimiento@actionProtectedTablesStatus',
    'mantenimiento/actionListBackups'           => 'Mantenimiento@actionListBackups',
    'mantenimiento/actionCreateServerBackup'    => 'Mantenimiento@actionCreateServerBackup',
    'mantenimiento/actionRestoreBackup'         => 'Mantenimiento@actionRestoreBackup',
    'mantenimiento/actionDeleteBackup'          => 'Mantenimiento@actionDeleteBackup',
    'mantenimiento/actionExportTables'          => 'Mantenimiento@actionExportTables',
    'mantenimiento/actionAnalyzeTables'         => 'Mantenimiento@actionAnalyzeTables',
    'mantenimiento/actionOptimizeTables'        => 'Mantenimiento@actionOptimizeTables',
    'mantenimiento/actionDeleteTables'          => 'Mantenimiento@actionDeleteTables',
    'mantenimiento/actionFullBackup'            => 'Mantenimiento@actionFullBackup',

    // Gestión de Logs
    'mantenimiento/actionListLogs'       => 'Mantenimiento@actionListLogs',
    'mantenimiento/actionListLogBackups' => 'Mantenimiento@actionListLogBackups',
    'mantenimiento/actionReadLog'        => 'Mantenimiento@actionReadLog',
    'mantenimiento/actionReadLatestLog'  => 'Mantenimiento@actionReadLatestLog',
    'mantenimiento/actionClearLog'       => 'Mantenimiento@actionClearLog',
    'mantenimiento/actionExportLog'      => 'Mantenimiento@actionExportLog',
    'mantenimiento/actionCreateLogBackup' => 'Mantenimiento@actionCreateLogBackup',
    'mantenimiento/actionDownloadLogBackup' => 'Mantenimiento@actionDownloadLogBackup',
    'mantenimiento/actionDeleteLogBackup' => 'Mantenimiento@actionDeleteLogBackup',
    'mantenimiento/actionClearAllLogs'   => 'Mantenimiento@actionClearAllLogs',

    // Historial de Vehículos
    'historial_vehiculos'         => 'Historial_vehiculos@index',
    'historial_vehiculos/listar'  => 'Historial_vehiculos@listar',
    'historial_vehiculos/obtener' => 'Historial_vehiculos@obtener',
    'historial_vehiculos/buscar'  => 'Historial_vehiculos@buscar',
    
    // Órdenes de Servicio (Taller) - v4.0
    'orden'                              => 'Orden@index',
    'orden/nueva'                        => 'Orden@nueva',
    'orden/detalle'                      => 'Orden@detalle',
    'orden/cerradas'                     => 'Orden@cerradas',
    'orden/guardarOrden'                 => 'Orden@guardarOrden',
    'orden/buscarRepuestos'              => 'Orden@buscarRepuestos',
    'orden/agregarRepuesto'              => 'Orden@agregarRepuesto',
    'orden/eliminarRepuesto'             => 'Orden@eliminarRepuesto',
    'orden/obtenerRepuestos'             => 'Orden@obtenerRepuestosOrden',
    'orden/solicitarAprobacion'          => 'Orden@solicitarAprobacion',
    'orden/aprobarCliente'               => 'Orden@aprobarOrdenCliente',
    'orden/subirAdjunto'                 => 'Orden@subirAdjunto',
    'orden/obtenerAdjuntos'              => 'Orden@obtenerAdjuntos',
    'orden/eliminarAdjunto'              => 'Orden@eliminarAdjunto',
    'orden/crearCotizacionAdicional'     => 'Orden@crearCotizacionAdicional',
    'orden/enviarCotizacionAdicional'    => 'Orden@enviarCotizacionAdicional',
    'orden/aprobarCotizacionAdicional'   => 'Orden@aprobarCotizacionAdicional',
    'orden/obtenerCotizacionesAdicionales' => 'Orden@obtenerCotizacionesAdicionales',
    'orden/subirAdjuntoCotizacion'       => 'Orden@subirAdjuntoCotizacion',
    'orden/facturarDesdeOrden'           => 'Orden@facturarDesdeOrden',
    'orden/logAprobaciones'              => 'Orden@obtenerLogAprobaciones',
    'orden/actualizarEstado'             => 'Orden@actualizarEstado',
    'orden/imprimir'                     => 'Orden@imprimir',

    // Gestión de Licencias
    'mantenimiento/actionGetLicencia'    => 'Mantenimiento@actionGetLicencia',
    'mantenimiento/actionSubirLicencia'  => 'Mantenimiento@actionSubirLicencia',
    'mantenimiento/actionGetTrialDays' => 'Mantenimiento@actionGetTrialDays',
    'mantenimiento/actionGenerarCertificado' => 'Mantenimiento@actionGenerarCertificado',
];