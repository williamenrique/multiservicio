
# REGLAS DE TRABAJO (OBLIGATORIAS)
1. ANTES de modificar cualquier archivo, LEE el archivo completo.
2. ANTES de escribir código, MUESTRA un plan corto de archivos a tocar y por qué.
   Espera mi confirmación ("OK") antes de aplicar cambios.
3. Trabaja en FASES. Al terminar cada fase, detente, muestra resumen y espera
   confirmación antes de la siguiente.
4. NO borres código existente sin justificarlo. Si reemplazas, deja comentario
   con el código anterior.
5. Cada archivo modificado debe incluir arriba:
   // [MULTITENANT] cambio: <descripción breve>
6. Si hay ambigüedad, PREGUNTA antes de asumir.
7. No instales librerías nuevas sin avisar.
8. Mantén compatibilidad con PHP 7.4+ / 8.x del hosting actual.
9. La INTERFAZ DE MANTENIMIENTO EXISTENTE NO SE REDISEÑA. Se reutiliza tal cual.
10. El SETUP INICIAL DEL CLIENTE NO SE TOCA. Sigue creando BD + tablas +
    superusuario + licencia trial EN SU BD como hoy. Solo se le añaden los
    registros espejo en la BD maestra (`tenants` + `tenant_licencias`) al final.
11. El SISTEMA DE LICENCIAS EXISTENTE NO SE REDISEÑA. Se extiende al modo
    multi-tenant con una tabla espejo en la BD maestra.
12. CUALQUIER cambio al sistema de licencias debe ser retrocompatible: los
    clientes actuales deben seguir funcionando sin re-generar licencias.
13. NUNCA mover la fuente de verdad de la licencia a la BD maestra. La licencia
    siempre vive en la BD del tenant.

# FASE 0 — EXPLORACIÓN (SOLO LECTURA, NO MODIFICAR NADA)
Lee el proyecto completo y produce un informe con:
- Estructura de carpetas.
- Punto de entrada (index.php, front controller, .htaccess, router).
- Cómo se conecta a la BD (archivo, función, clase, credenciales actuales).
- Cómo se manejan rutas/URLs.
- Cómo se manejan sesiones y login.
- Dónde está la configuración global.
- CÓMO FUNCIONA HOY EL SETUP INICIAL: archivo, pasos exactos, qué crea
  (BD, tablas, usuario admin, licencia trial, config). CRÍTICO.
- MAPA COMPLETO DE LA INTERFAZ DE MANTENIMIENTO: archivos/vistas/controladores,
  rutas, datos que consulta, tablas que lee. CRÍTICO.
- MAPA COMPLETO DEL SISTEMA DE LICENCIAS ACTUAL:
  - ¿En qué tabla de la BD del cliente se guarda la licencia?
  - ¿Qué columnas tiene esa tabla?
  - ¿Cómo se valida? (offline por firma, online contra servidor, hash local)
  - ¿Cómo se aplica el bloqueo? (middleware, check en cada request, etc.)
  - ¿Cómo es el flujo de subida del archivo de licencia? (controlador,
    validación, actualización de la tabla local)
  - ¿Cómo se genera hoy el archivo de licencia? (script, web, manual)
  - ¿El archivo de licencia contiene datos del cliente/dominio?
  - ¿Hay endpoints de validación online? (URLs, claves, etc.)
  CRÍTICO para no romper el sistema y para confirmar que la licencia vive
  en la BD del cliente.
- Esquema actual de la tabla de usuarios (columnas, roles existentes).
- Lista de controladores, modelos, vistas principales.
- Si hay migraciones o SQL de creación de tablas.
- Si hay uploads/archivos por cliente.
- Referencias hardcoded al dominio o a la BD actual.

IMPORTANTE: No escribas código en esta fase. Solo informe. Espera.

# FASE 1 — BASE DE DATOS MAESTRA
Diseña y crea `sql/master.sql` con estas tablas:

## tenants
  id            INT PK AUTO_INCREMENT
  slug          VARCHAR(60) UNIQUE NOT NULL
  subdominio    VARCHAR(120) UNIQUE NOT NULL
  nombre        VARCHAR(150) NOT NULL
  db_host       VARCHAR(120) DEFAULT 'localhost'
  db_name       VARCHAR(120) NOT NULL
  db_user       VARCHAR(120) NOT NULL
  db_pass       VARCHAR(255) NOT NULL
  activo        TINYINT(1) DEFAULT 1
  plan          VARCHAR(50) DEFAULT 'basico'
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

## superadmins
  id            INT PK AUTO_INCREMENT
  nombre        VARCHAR(120) NOT NULL
  email         VARCHAR(150) UNIQUE NOT NULL
  password_hash VARCHAR(255) NOT NULL
  activo        TINYINT(1) DEFAULT 1
  last_login    DATETIME NULL
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP

## tenant_licencias  (ESPEJO informativo — NO fuente de verdad)
  id                    INT PK AUTO_INCREMENT
  tenant_id             INT NOT NULL
  estado                ENUM('trial','activa','vencida','suspendida') DEFAULT 'trial'
  plan                  VARCHAR(50) DEFAULT 'basico'
  fecha_inicio          DATETIME NOT NULL
  fecha_vencimiento     DATETIME NOT NULL
  ultima_sincronizacion DATETIME NULL
  notas                 TEXT NULL
  created_at            DATETIME DEFAULT CURRENT_TIMESTAMP
  updated_at            DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  UNIQUE(tenant_id)
  INDEX(estado), INDEX(fecha_vencimiento)

  -- NOTA IMPORTANTE: esta tabla es SOLO un espejo para que el Superadmin
  -- Global vea el estado de todos los tenants. La fuente de verdad SIEMPRE
  -- está en la tabla de licencia de la BD del tenant. Si esta tabla se
  -- desactualiza o no existe, los tenants siguen funcionando normalmente.

## activity_log
  id            BIGINT PK AUTO_INCREMENT
  tenant_id     INT NULL
  superadmin_id INT NULL
  accion        VARCHAR(100) NOT NULL
  detalle       TEXT NULL
  ip            VARCHAR(45) NULL
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
  INDEX(tenant_id), INDEX(created_at)

NO insertes datos todavía. Espera confirmación.

# FASE 2 — RESOLUCIÓN DE TENANT (MIDDLEWARE)
Crea `TenantResolver`:
1. Lee `$_SERVER['HTTP_HOST']` y extrae el subdominio.
2. Si es dominio principal (sin subdominio o "www"), retorna null
   → modo "dominio principal" (panel Superadmin Global).
3. Si hay subdominio, busca en `tenants` (BD maestra).
4. Si no existe o `activo=0` → 404/403.
5. Guarda el tenant en un objeto global (`Tenant::set($row)`).
6. Expone credenciales de conexión al bootstrap.
7. Debe cargarse ANTES de cualquier conexión de negocio.
8. IMPORTANTE: Debe ejecutarse ANTES del check de licencia, para que el
   check de licencia sepa contra qué BD del tenant validar.

# FASE 3 — CONEXIÓN DINÁMICA A BD
Modifica (o crea) la clase/función de conexión:
1. Si hay tenant resuelto por subdominio → conecta a la BD del tenant
   (flujo normal actual, sin cambios perceptibles).
2. Si NO hay tenant (dominio principal) → conecta a la BD maestra.
3. Permitir "cambiar de BD en caliente" para el Superadmin Global:
   cuando selecciona un cliente, se abre una conexión a la BD de ESE cliente
   sin perder la sesión del Superadmin Global ni cambiar de dominio.
   → Método `DB::connectTo($tenantId)` o `Tenant::switchTo($slug)`.
4. Prohibido credenciales hardcodeadas en código de negocio.
5. Manejo de errores claro: si la BD del tenant no conecta → log + 500.
6. `.env` o `config/tenants.php` con credenciales de la BD maestra.

# FASE 4 — REUTILIZAR LA INTERFAZ DE MANTENIMIENTO
Objetivo: la MISMA interfaz de mantenimiento sirve para:
- Superusuario del cliente (Nivel 2) — contra su BD, como hoy.
- Superadmin Global (Nivel 1) — contra la BD del cliente seleccionado.

## 4.1 Refactor mínimo
- NO dupliques vistas.
- Identifica controladores/modelos que sirven la interfaz de mantenimiento.
- Asegúrate de que usen SIEMPRE la conexión "actual" (tenant por subdominio,
  o tenant seleccionado por el Superadmin Global).
- Si hoy usan conexión global hardcodeada, cámbiala por la conexión dinámica.

## 4.2 Contexto de "tenant activo en sesión"
- Para el Superusuario del cliente (Nivel 2): el tenant activo es SIEMPRE
  el de su subdominio. Sin selector. Funciona como hoy.
- Para el Superadmin Global (Nivel 1): el tenant activo es el que eligió
  en el selector. Se guarda en `$_SESSION['superadmin']['tenant_activo'] = slug`.
- La interfaz consulta `Tenant::current()` para saber contra qué BD ejecutar.
  Si no hay tenant activo y es Superadmin Global → pantalla "Selecciona un
  cliente".

## 4.3 Modo solo lectura (PREGÚNTAME antes de implementar)
- ¿El Superadmin Global debe SOLO VER la interfaz del cliente, o también
  ejecutar acciones? Recomendación: solo lectura por defecto.
- Si se permite escribir, pedir confirmación explícita + registrar en
  `activity_log`.
- ESPERA mi respuesta antes de implementar esta parte.

# FASE 5 — SELECTOR DE CLIENTES (para Superadmin Global)
Componente visual (dropdown en el header o pantalla grid de botones) que:
1. Liste todos los tenants activos (de la BD maestra).
2. Permita seleccionar uno.
3. Al seleccionar, guarde el slug en `$_SESSION['superadmin']['tenant_activo']`
   y redirija a la interfaz de mantenimiento.
4. La interfaz se cargue con los datos de ese cliente.
5. Incluya botón "Cambiar de cliente" siempre visible en el header.
6. Si no hay cliente seleccionado, mostrar estado vacío con instrucciones.

PREGÚNTAME: ¿dropdown en el header o grid de botones como landing?
Recomendación: grid de botones como landing + dropdown en el header para
cambiar rápido.

# FASE 6 — SESIÓN Y AUTENTICACIÓN (DOS NIVELES)

## 6.1 Sesión del Superadmin Global
- Login en `multiservicio.com/admin/login`.
- Valida contra `superadmins` (BD maestra).
- Namespace separado: `$_SESSION['superadmin']`.
- NUNCA se mezcla con sesiones de tenants.
- El `tenant_activo` seleccionado vive DENTRO de este namespace.

## 6.2 Sesión de usuarios de tenant
- Login en `{subdominio}.multiservicio.com/login`.
- Valida contra la tabla `users` de la BD del tenant (como hoy).
- Namespace: `$_SESSION['user']` (o como esté hoy).
- Guarda `tenant_id`, `tenant_slug`, `rol` en sesión.
- En cada request autenticado, VALIDA que el `tenant_id` de la sesión
  coincida con el tenant resuelto por subdominio. Si no coincide → logout.
- Un usuario de tenant NO puede loguearse en otro subdominio.

## 6.3 Protección de rutas
- `/admin/*` en dominio principal → solo Superadmin Global.
- Rutas del panel global NO accesibles desde subdominios de tenant.
- Rutas de la interfaz de mantenimiento en subdominio → solo usuarios
  autenticados de ese tenant.
- Superadmin Global NO puede entrar a la interfaz desde subdominios.

# FASE 7 — AJUSTE AL SETUP INICIAL DEL CLIENTE
El setup inicial actual (BD + tablas + superusuario + licencia trial EN LA
BD DEL CLIENTE) SE MANTIENE IGUAL. Solo se añaden DOS pasos al final:
1. Insertar registro en `tenants` (BD maestra) con slug, subdominio, nombre,
   db_host, db_name, db_user, db_pass, activo=1.
2. Insertar registro ESPEJO en `tenant_licencias` (BD maestra) con los datos
   de la licencia trial que el setup acaba de crear en la BD del cliente
   (estado='trial', fecha_inicio, fecha_vencimiento, plan, ultima_sincronizacion=NOW()).
   ESTE REGISTRO ES SOLO INFORMATIVO. La licencia real vive en la BD del tenant.

- Si la BD maestra no existe o no conecta → el setup del cliente falla con
  mensaje claro ("Primero ejecuta install_master.php").
- Si el subdominio ya existe en `tenants` → error y abortar.
- NO cambies la lógica de creación del superusuario ni de la licencia trial
  en la BD del cliente. Solo añade los 2 registros espejo en BD maestra.

# FASE 8 — INSTALACIÓN DEL SUPERADMIN GLOBAL (una sola vez)
Crea `setup/install_master.php` que:
1. Crea la BD `multiservicio_master`.
2. Crea las tablas `tenants`, `superadmins`, `tenant_licencias`, `activity_log`.
3. Pide email + password del Superadmin Global y lo inserta hasheado.
4. Crea archivo lock `.master_installed` para evitar re-ejecución.
5. NO crea ningún tenant.
6. Muestra la URL de acceso: `multiservicio.com/admin`.

# FASE 9 — EXTENSIÓN DEL SISTEMA DE LICENCIAS A MULTI-TENANT

## 9.1 Lo que NO se toca (regla dura)
- La validación de licencia que corre en el contexto del tenant (subdominio)
  se mantiene EXACTAMENTE como hoy: lee de la BD DEL TENANT, bloquea si
  vence, permite subir archivo para reactivar.
- El flujo del Superusuario del cliente para subir su archivo de licencia
  es IDÉNTICO al actual.
- El formato del archivo de licencia NO cambia.
- La tabla de licencia en la BD del tenant NO cambia de estructura.
- La fuente de verdad de la licencia SIGUE SIENDO la BD del tenant.

## 9.2 Lo que se añade: vista y gestión centralizada
En el panel del Superadmin Global (`/admin`), sección "Licencias":
- Listado de todos los tenants con su estado de licencia LEÍDO DEL ESPEJO
  `tenant_licencias` (BD maestra). Si el espejo está desactualizado, se puede
  forzar sincronización manual.
- Filtros: por estado, por fecha de vencimiento próxima, por plan.
- Acción "Ver detalle": info del tenant + su licencia + historial.
- Acción "Extender licencia": formulario para nueva fecha de vencimiento
  y opcionalmente plan/estado. Al confirmar:
  1. Conecta a la BD DEL TENANT y actualiza su tabla de licencia local
     (misma estructura que usa hoy el sistema).
  2. Si el paso 1 tiene éxito → actualiza el espejo `tenant_licencias` en
     BD maestra con los nuevos datos + `ultima_sincronizacion = NOW()`.
  3. Registra en `activity_log`.
  Si el paso 1 falla → NO tocar el espejo, mostrar error claro. Nunca
  actualizar el espejo sin haber actualizado antes la BD del tenant.
- Acción "Suspender tenant": marca `activo=0` en `tenants` + estado
  'suspendida' en el espejo. El tenant no puede acceder (control de acceso
  normal por `activo=0`). La licencia local del tenant NO se toca.
- Acción "Reactivar tenant": revierte lo anterior.
- Acción "Generar archivo de licencia" (si hoy generas archivos manualmente):
  usa la MISMA lógica/formato actual, pero desde el panel. El archivo se
  descarga y tú se lo envías al cliente.
- Acción "Sincronizar espejo": fuerza una lectura de la licencia real desde
  la BD del tenant y actualiza `tenant_licencias` en BD maestra. Útil si el
  espejo se desincronizó.
- (Opcional) Historial de licencias por tenant (tabla
  `tenant_licencias_historial` en BD maestra).

## 9.3 Sincronización (reglas)
- La sincronización SIEMPRE va DEL TENANT HACIA LA MAESTRA en el flujo normal
  (cuando el cliente sube licencia, se refleja en el espejo).
- Cuando el Superadmin Global modifica una licencia, el flujo es:
  MAESTRA (panel) → TENANT (escribe licencia real) → MAESTRA (actualiza espejo).
  Es decir: la escritura real siempre va al tenant; el espejo se actualiza
  DESPUÉS de confirmar la escritura en el tenant.
- Clase reutilizable `LicenciaSync`:
  - `syncFromTenant($tenantId)`: lee la licencia real del tenant y actualiza
    el espejo en BD maestra. Best-effort: si falla, log y sigue.
  - `syncToTenant($tenantId, $nuevaLicencia)`: escribe la licencia real en
    la BD del tenant. Si falla → devuelve error y NO actualiza el espejo.
- La sincronización desde el tenant (cuando el cliente sube archivo) es
  best-effort: si la BD maestra no responde, NO bloquea al cliente. Su
  licencia local ya está actualizada y funciona.
- Registrar `ultima_sincronizacion` en el espejo cada vez que se actualice.

## 9.4 Resiliencia (regla dura)
- Si la BD maestra no está accesible → los tenants siguen funcionando con
  su licencia local. NUNCA bloquear a un tenant por fallos de la BD maestra.
- El panel del Superadmin Global sí depende de la BD maestra (es su única
  fuente de datos). Si no conecta → error claro en el panel.

## 9.5 Aislamiento de licencias entre tenants (regla dura)
- La licencia de un tenant NO puede afectar a otro.
- Extender/suspender/revocar la licencia de taller-chispa NO cambia nada en
  taller-pro.
- Cada operación del panel global actúa SOLO sobre el tenant seleccionado.
- Validar en el código que cada operación de licencia reciba un tenant_id
  explícito y lo use para conectarse a la BD correcta.

## 9.6 Preguntas obligatorias antes de implementar esta fase
PREGÚNTAME:
- ¿En qué tabla exacta de la BD del cliente se guarda hoy la licencia?
  ¿Qué columnas tiene?
- ¿Cómo se valida hoy? (offline por firma, online contra servidor tuyo,
  hash local)
- ¿Cómo generas hoy los archivos de licencia? (script, web, manual)
- ¿El archivo de licencia contiene datos del cliente/dominio? (ej: firmado
  con el dominio, para que no se pueda copiar a otro tenant)
- ¿Quieres que el Superadmin Global pueda generar los archivos de licencia
  desde su panel? (recomendado sí)
- ¿Debe haber historial de licencias por tenant?
- ¿El trial lo controla el setup inicial o hay algún servidor central?
- Confirmar: ¿la licencia actual se guarda en la BD del cliente y NO en un
  archivo de configuración? (necesario para el modelo multi-tenant)

# FASE 10 — PANEL SUPERADMIN GLOBAL (Nivel 1)
Sección `/admin` en el dominio principal:
- Login separado (tabla `superadmins` BD maestra).
- Landing: grid de botones con los tenants activos (o dropdown).
- Al elegir un cliente → carga la MISMA interfaz de mantenimiento contra
  la BD de ese cliente.
- En el header de la interfaz (cuando es Superadmin Global): indicador
  "Viendo: {nombre cliente}" + botón "Cambiar cliente".
- Gestión de tenants: crear, activar/desactivar, ver estado de conexión.
- Gestión de licencias (Fase 9.2): ver, extender, suspender, reactivar,
  generar archivo, sincronizar espejo, historial.
- Gestión de superadmins globales (crear/desactivar).
- Ver `activity_log` global.
- NO mezclar con login de tenants. Namespace separado.

# FASE 11 — MIGRACIONES POR TENANT (opcional)
- Centraliza migraciones en `migrations/`.
- Script `scripts/migrar_todos.php` y `scripts/migrar_tenant.php`.
- Tabla `migrations` en cada BD de tenant.
- NOTA: si el sistema actual no usa migraciones formales, sáltate esta fase.

# FASE 12 — PRUEBAS Y VALIDACIÓN
1. Ejecuta `install_master.php` → verifica BD maestra + Superadmin Global.
2. Crea 2 tenants de prueba con el setup actual (+ pasos de registro):
   `taller-chispa` y `taller-pro`.
3. Verifica aislamiento de datos:
   - Login Superusuario taller-chispa → interfaz de mantenimiento con datos
     de taller-chispa. Igual que hoy.
   - Login Superusuario taller-pro → interfaz con datos de taller-pro.
     Igual que hoy.
   - Superadmin Global selecciona taller-chispa → interfaz muestra datos de
     taller-chispa. Cambia a taller-pro → muestra datos de taller-pro.
   - Datos NO se mezclan.
   - Superusuario de taller-chispa NO puede loguearse en taller-pro.
   - Superadmin Global NO puede entrar a interfaz desde un subdominio.
4. Verifica licencias por tenant (AISLAMIENTO):
   - taller-chispa está en trial con SU fecha de vencimiento (en SU BD).
   - taller-pro está en trial con SU fecha de vencimiento (en SU BD).
   - Las fechas son independientes.
   - Vence el trial de taller-chispa (cambiar fecha en SU BD) → taller-chispa
     bloqueado, taller-pro SIGUE funcionando.
   - Superadmin Global ve taller-chispa como "vencida" en su panel; taller-pro
     sigue como "trial".
   - Superadmin Global extiende licencia de taller-chispa → se escribe en la
     BD de taller-chispa + se actualiza el espejo. taller-chispa reactivado.
     taller-pro NO se afecta.
   - Superusuario de taller-pro sube su archivo de licencia en su subdominio
     → se valida igual que hoy + se sincroniza el espejo. taller-chispa NO
     se afecta.
   - Simula caída de BD maestra → ambos tenants siguen funcionando con sus
     licencias locales.
   - Simula espejo desactualizado → Superadmin Global fuerza sincronización
     y el espejo se corrige leyendo la licencia real de cada BD del tenant.
5. Documenta en `README_MULTITENANT.md`:
   - Flujo de instalación (install_master → luego setup de clientes).
   - Cómo crear un nuevo cliente.
   - Cómo el Superadmin Global cambia entre clientes.
   - Cómo funciona el sistema de licencias en multi-tenant:
     * La licencia vive en la BD del tenant (fuente de verdad).
     * El espejo en BD maestra es solo informativo.
     * Validación siempre contra BD del tenant.
     * Resiliencia ante caída de BD maestra.
     * Aislamiento total entre tenants.
   - Cómo extender/suspender/reactivar una licencia.
   - Cómo generar archivos de licencia.
   - Cómo sincronizar el espejo si se desactualiza.
   - Cómo migrar (si aplica).
   - Cómo hacer backup.
   - DNS wildcard + SSL wildcard requeridos.
   - Los niveles de usuario y sus permisos.
   - Qué se tocó del setup viejo (solo los 2 registros espejo).
   - Qué se tocó del sistema de licencias (extensión con espejo + panel
     global; el flujo local NO cambia).

# ORDEN DE EJECUCIÓN
FASE 0 → 1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10 → 11 → 12
Detente tras cada fase y espera confirmación.

# PREGUNTAS QUE DEBES HACERME ANTES DE EMPEZAR
1. ¿Cómo se conecta hoy el sistema a la BD? (archivo/ruta exacta)
2. ¿Usa PDO, mysqli o wrapper propio?
3. ¿Maneja sesiones con PHP nativo, JWT, o algo más?
4. ¿Cómo funciona HOY el setup inicial exactamente? (archivo, pasos, qué crea)
5. ¿Dónde está la interfaz de mantenimiento? (controladores, vistas, rutas,
   tablas que consulta).
6. ¿Qué roles existen hoy en la tabla de usuarios?
7. ¿El dominio principal hoy es la app del cliente o solo landing?
8. ¿El hosting permite crear BD dinámicamente vía PHP?
9. ¿Quieres sesiones aisladas por subdominio o compartidas?
10. ¿Hay archivos subidos por usuarios? ¿Dónde se guardan hoy?
11. ¿Usa Composer / autoload PSR-4 o requires manuales?
12. Para el Superadmin Global en la interfaz del cliente: ¿solo lectura o
    puede ejecutar acciones? Recomendación: solo lectura.
13. Para el selector de clientes: ¿dropdown en header o grid de botones
    como landing? Recomendación: grid + dropdown.
14. MAPA DEL SISTEMA DE LICENCIAS ACTUAL: ¿en qué tabla de la BD del cliente
    se guarda? ¿qué columnas tiene? ¿cómo se valida? ¿offline por firma,
    online contra servidor tuyo, hash local? ¿cómo se genera el archivo de
    licencia? ¿el archivo contiene datos del cliente/dominio?
15. CONFIRMAR: ¿la licencia actual se guarda en la BD del cliente (tabla)
    y NO en un archivo de configuración? (necesario para el modelo
    multi-tenant)
16. ¿Quieres que el Superadmin Global pueda generar los archivos de
    licencia desde su panel? (recomendado sí)
17. ¿Debe haber historial de licencias por tenant?
18. ¿El trial lo controla el setup inicial o hay algún servidor central?
19. ¿La interfaz de mantenimiento tiene rutas con parámetros que dependan
    del tenant? (ej: /mantenimiento/usuarios, /mantenimiento/reportes).

# CRITERIOS DE ÉXITO
- Un solo código en un solo hosting.
- N clientes, cada uno con su BD.
- Acceso por subdominio (cliente.multiservicio.com).
- Superusuario del cliente: setup, interfaz y flujo de licencia IDÉNTICOS
  a hoy.
- Superadmin Global: misma interfaz de mantenimiento reutilizada con
  selector de clientes; panel centralizado de licencias.
- Datos aislados entre tenants.
- LICENCIAS AISLADAS POR TENANT: cada cliente con SU licencia en SU BD,
  validada contra SU BD, con SU fecha de vencimiento, SU estado, SU plan.
- Espejo en BD maestra solo informativo; resiliente a caídas.
- Sesiones separadas entre Superadmin Global y tenants.
- Cero funcionalidades rotas respecto al sistema actual.
- Licencias ya emitidas siguen siendo válidas sin regenerar.
- Documentación completa para operar el SaaS.

# QUÉ NO HACER
- No rediseñes la interfaz de mantenimiento existente.
- No dupliques vistas de mantenimiento.
- No cambies la lógica del setup inicial del cliente (solo añade los
  registros espejo en `tenants` y `tenant_licencias`).
- No rediseñes el sistema de licencias actual (solo extiéndelo con espejo
  y panel global).
- No muevas la fuente de verdad de la licencia a la BD maestra. La licencia
  SIEMPRE vive en la BD del tenant.
- No valides licencias contra la BD maestra. Solo contra la BD del tenant.
- No cambies el formato del archivo de licencia.
- No bloquees a un tenant por fallos de la BD maestra.
- No permitas que la licencia de un tenant afecte a otro.
- No refactorices lógica de negocio.
- No cambies el framework MVC.
- No introduzcas dependencias nuevas sin avisar.
- No toques credenciales de producción sin respaldo.
- No ejecutes migraciones sobre la BD actual sin backup previo.
- No compartas tabla de usuarios entre Superadmin Global y tenants.
- No permitas que el Superadmin Global modifique datos de negocio sin
  confirmación explícita.