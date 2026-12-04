-- Migración para bases de datos existentes que aún no tienen table_config_email.
-- Las instalaciones nuevas crean esta tabla desde app/Config/schema.sql.
-- Ejecutar en BD existente: mysql -u root -p nombre_base_datos < sql/migration_email_config.sql
CREATE TABLE IF NOT EXISTS `table_config_email` (
    `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `smtp_host` VARCHAR(255) NOT NULL DEFAULT '',
    `smtp_port` SMALLINT UNSIGNED NOT NULL DEFAULT 587,
    `smtp_username` VARCHAR(255) NOT NULL DEFAULT '',
    `smtp_password` TEXT NOT NULL,
    `smtp_encryption` VARCHAR(10) NOT NULL DEFAULT 'tls',
    `from_address` VARCHAR(255) NOT NULL DEFAULT '',
    `from_name` VARCHAR(255) NOT NULL DEFAULT '',
    `admin_email` VARCHAR(255) NOT NULL DEFAULT '',
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `updated_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
