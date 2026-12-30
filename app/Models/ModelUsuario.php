<?php
/**
 * Modelo de Usuario
 * Gestiona la autenticación, sesiones y recuperación de cuentas.
 * 
 * v2.1 (2026-10-09) — P3-05:
 *   • FIX seguridad: `obtenerSolicitudesPendientes()` ya no devuelve el hash
 *     real de la contraseña al frontend. Se reemplaza por un placeholder
 *     `$HASH_OCULTO$` que empieza con `$` para no romper la detección que
 *     hace `app.js` con `startsWith('$')`.
 *   • Si el password es texto plano (usuario legacy que aún no hizo login),
 *     se devuelve tal cual porque el admin necesita verlo para entregárselo.
 *   • Antes: se exponía el hash bcrypt completo al JavaScript del cliente,
 *     permitiendo ataques de fuerza bruta offline si se filtraba el HTML.
 */
class ModelUsuario {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: \App\Core\Database::getInstance();
    }

    /**
     * Busca un usuario activo cruzando datos con el personal y sus roles.
     * Permite identificar al usuario por su Username, Email o Cédula.
     *
     * v2.2 (2026-10-27) — FIX HY093:
     *   Con ATTR_EMULATE_PREPARES=false, un mismo placeholder NO puede
     *   repetirse. Antes el WHERE usaba :id tres veces (username, email,
     *   cédula) y PDO lanzaba "Invalid parameter number". Ahora se usan
     *   :id_user, :id_email y :id_cedula con el mismo valor.
     */
    public function buscarPorIdentificador($identificador) {
        $this->db->query("SELECT u.*, s.nombre, s.email, s.foto, r.nombre_rol 
                          FROM table_usuarios u
                          LEFT JOIN table_staff s ON u.staff_id = s.id
                          LEFT JOIN table_roles r ON u.role_id = r.id
                          WHERE (u.username = :id_user OR s.email = :id_email OR s.cedula = :id_cedula)
                          AND u.estado = 'ACTIVO'");
        $this->db->bind(':id_user',  $identificador);
        $this->db->bind(':id_email', $identificador);
        $this->db->bind(':id_cedula', $identificador);
        return $this->db->single();
    }

    public function actualizarPassword($id, $hash) {
        $this->db->query("UPDATE table_usuarios SET password = :hash WHERE id = :id");
        $this->db->bind(':hash', $hash);
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    /**
     * Obtiene la sesión activa de un usuario filtrando por tipo (WEB o APP).
     * @param int $usuarioId
     * @param string $tipo 'WEB' o 'APP'
     * @return object|false
     */
    public function obtenerSesionActiva($usuarioId, $tipo = null) {
        if ($tipo) {
            $this->db->query("SELECT session_id FROM table_usuario_sessions WHERE usuario_id = :uid AND tipo = :tipo");
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':tipo', $tipo);
        } else {
            // Retrocompatibilidad: sin tipo, busca cualquier sesión
            $this->db->query("SELECT session_id FROM table_usuario_sessions WHERE usuario_id = :uid");
            $this->db->bind(':uid', $usuarioId);
        }
        return $this->db->single();
    }

    /**
     * Registra o reemplaza la sesión para un usuario en una plataforma específica.
     * Usa REPLACE con la UK (usuario_id, tipo) para garantizar solo 1 sesión por tipo.
     */
    public function registrarSesion($data) {
        $this->db->query("REPLACE INTO table_usuario_sessions (usuario_id, tipo, session_id, ip_address, usuario_agent) 
                          VALUES (:uid, :tipo, :sid, :ip, :ua)");
        $this->db->bind(':uid', $data['usuario_id']);
        $this->db->bind(':tipo', $data['tipo'] ?? 'WEB');
        $this->db->bind(':sid', $data['session_id']);
        $this->db->bind(':ip', $data['ip_address']);
        $this->db->bind(':ua', $data['usuario_agent']);
        return $this->db->execute();
    }

    /**
     * Elimina las sesiones de un usuario. Si se especifica $tipo, solo elimina esa plataforma.
     */
    public function eliminarSesiones($usuarioId, $tipo = null) {
        if ($tipo) {
            $this->db->query("DELETE FROM table_usuario_sessions WHERE usuario_id = :uid AND tipo = :tipo");
            $this->db->bind(':uid', $usuarioId);
            $this->db->bind(':tipo', $tipo);
        } else {
            $this->db->query("DELETE FROM table_usuario_sessions WHERE usuario_id = :uid");
            $this->db->bind(':uid', $usuarioId);
        }
        return $this->db->execute();
    }

    public function registrarSolicitudRecuperacion($usuarioId) {
        $this->db->query("INSERT INTO table_recuperaciones (usuario_id) VALUES (:uid)");
        $this->db->bind(':uid', $usuarioId);
        return $this->db->execute();
    }

    /**
     * Obtiene las solicitudes pendientes para la vista de recuperación (solo admin).
     * 
     * FIX P3-05: NUNCA devuelve el hash real. Si el password es un hash,
     * se reemplaza por '$HASH_OCULTO$' (empieza con $ para no romper el JS).
     * Si es texto plano (usuario legacy), se devuelve tal cual.
     */
    public function obtenerSolicitudesPendientes() {
        $this->db->query("SELECT r.*, u.username, s.nombre, s.cedula, u.password, u.id as user_id
                          FROM table_recuperaciones r
                          JOIN table_usuarios u ON r.usuario_id = u.id
                          JOIN table_staff s ON u.staff_id = s.id
                          ORDER BY r.fecha DESC");
        $rows = $this->db->resultSet();

        // FIX P3-05: Sanitizar el campo password antes de devolverlo
        foreach ($rows as $row) {
            if (isset($row->password) && is_string($row->password)) {
                if (strpos($row->password, '$2y$') === 0 || strpos($row->password, '$argon') === 0) {
                    // Es un hash bcrypt/argon → reemplazar por placeholder
                    // Empieza con $ para que app.js lo detecte como hash
                    $row->password = '$HASH_OCULTO$';
                }
                // Si es texto plano, se deja tal cual (el admin necesita verlo)
            }
        }
        return $rows;
    }

    public function eliminarSolicitud($id) {
        $this->db->query("DELETE FROM table_recuperaciones WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}