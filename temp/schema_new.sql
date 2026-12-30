-- ============================================================================
-- MULTISERVICIO -- SCHEMA COMPLETO v4.3 (2026-12-29) CORREGIDO Y OPTIMIZADO
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================================
-- 1. ROLES Y SEGURIDAD
-- ============================================================================
CREATE TABLE IF NOT EXISTS 	able_roles (
  id int(11) NOT NULL AUTO_INCREMENT,
  
ombre_rol varchar(50) NOT NULL,
  descripcion text DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO 	able_roles (id, 
ombre_rol, descripcion) VALUES
(1, 'ADMINISTRADOR', 'Acceso total al sistema'),
(2, 'MECANICO', 'Acceso a taller y ordenes de servicio'),
(3, 'CAJERO', 'Acceso a facturacion y ventas');

CREATE TABLE IF NOT EXISTS 	able_company_settings (
  id int(11) NOT NULL DEFAULT 1,
  
ame varchar(100) NOT NULL,
  
it varchar(50) DEFAULT NULL,
  iva decimal(5,2) DEFAULT 19.00,
  direccion text DEFAULT NULL,
  	elefono varchar(50) DEFAULT NULL,
  logo varchar(255) DEFAULT NULL,
  dias_garantia_devolucion int(11) DEFAULT 5,
  dias_garantia_servicio int(11) NOT NULL DEFAULT 15,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS 	able_staff (
  id varchar(50) NOT NULL,
  cedula varchar(20) NOT NULL,
  
ombre varchar(100) NOT NULL,
  cargo varchar(50) DEFAULT NULL,
  	elefono varchar(20) DEFAULT NULL,
  email varchar(100) DEFAULT NULL,
  direccion text DEFAULT NULL,
  oto varchar(255) DEFAULT 'img/default.png',
  oto_frente varchar(255) DEFAULT 'img/default.png',
  estado enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO',
  echa_creacion timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY cedula (cedula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS 	able_usuarios (
  id int(11) NOT NULL AUTO_INCREMENT,
  staff_id varchar(50) DEFAULT NULL,
  username varchar(50) NOT NULL,
  password varchar(255) NOT NULL,
  ole_id int(11) DEFAULT NULL,
  estado enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO',
  echa_registro timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY username (username),
  KEY staff_id (staff_id),
  KEY ole_id (ole_id),
  CONSTRAINT 	able_usuarios_ibfk_1 FOREIGN KEY (staff_id) REFERENCES 	able_staff (id) ON DELETE CASCADE,
  CONSTRAINT 	able_usuarios_ibfk_2 FOREIGN KEY (ole_id) REFERENCES 	able_roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS 	able_usuario_sessions (
  usuario_id int(11) NOT NULL,
  	ipo enum('WEB','APP') NOT NULL DEFAULT 'APP',
  session_id varchar(255) NOT NULL,
  ip_address varchar(45) DEFAULT NULL,
  usuario_agent text DEFAULT NULL,
  last_activity timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (usuario_id,	ipo),
  UNIQUE KEY uk_usuario_tipo (usuario_id,	ipo),
  KEY idx_sessions_tipo (	ipo),
  CONSTRAINT 	able_usuario_sessions_ibfk_1 FOREIGN KEY (usuario_id) REFERENCES 	able_usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS 	able_recuperaciones (
  id int(11) NOT NULL AUTO_INCREMENT,
  usuario_id int(11) DEFAULT NULL,
  	ipo varchar(50) DEFAULT 'RECUPERACION',
  echa timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY usuario_id (usuario_id),
  CONSTRAINT 	able_recuperaciones_ibfk_1 FOREIGN KEY (usuario_id) REFERENCES 	able_usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS 	able_audit_logs (
  id int(11) NOT NULL AUTO_INCREMENT,
  usuario_id int(11) DEFAULT NULL,
  modulo varchar(50) DEFAULT NULL,
  ccion varchar(50) DEFAULT NULL,
  descripcion text DEFAULT NULL,
  ip_address varchar(45) DEFAULT NULL,
  echa timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_audit_fecha (echa),
  KEY idx_audit_modulo (modulo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 2. CLIENTES Y VEHICULOS
-- ============================================================================
CREATE TABLE IF NOT EXISTS 	able_clientes (
  id varchar(50) NOT NULL,
  
ombre varchar(100) NOT NULL,
  	elefono varchar(20) DEFAULT NULL,
  email varchar(100) DEFAULT NULL,
  direccion text DEFAULT NULL,
  echa_registro timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY 
ombre (
ombre),
  KEY 	elefono (	elefono)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS 	able_vehiculos (
  placa varchar(20) NOT NULL,
  cliente_id varchar(50) DEFAULT NULL,
  marca varchar(50) DEFAULT NULL,
  modelo varchar(50) DEFAULT NULL,
  nio int(4) DEFAULT NULL,
  color varchar(30) DEFAULT NULL,
  PRIMARY KEY (placa),
  KEY cliente_id (cliente_id),
  CONSTRAINT 	able_vehiculos_ibfk_1 FOREIGN KEY (cliente_id) REFERENCES 	able_clientes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
