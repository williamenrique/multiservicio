-- Agrega fechas de inicio/fin para programar mantenimiento y suspensión.
-- Ejecutar después de crear table_config_sistema en bases existentes.

SET @migration_schema = DATABASE();

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = @migration_schema
       AND table_name = 'table_config_sistema'
       AND column_name = 'inicio_mantenimiento') = 0,
    'ALTER TABLE `table_config_sistema` ADD COLUMN `inicio_mantenimiento` DATETIME DEFAULT NULL AFTER `mensaje_mantenimiento`',
    'SET @migration_noop = 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = @migration_schema
       AND table_name = 'table_config_sistema'
       AND column_name = 'fin_mantenimiento') = 0,
    'ALTER TABLE `table_config_sistema` ADD COLUMN `fin_mantenimiento` DATETIME DEFAULT NULL AFTER `inicio_mantenimiento`',
    'SET @migration_noop = 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = @migration_schema
       AND table_name = 'table_config_sistema'
       AND column_name = 'inicio_suspendido_pago') = 0,
    'ALTER TABLE `table_config_sistema` ADD COLUMN `inicio_suspendido_pago` DATETIME DEFAULT NULL AFTER `mensaje_suspendido`',
    'SET @migration_noop = 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = @migration_schema
       AND table_name = 'table_config_sistema'
       AND column_name = 'fin_suspendido_pago') = 0,
    'ALTER TABLE `table_config_sistema` ADD COLUMN `fin_suspendido_pago` DATETIME DEFAULT NULL AFTER `inicio_suspendido_pago`',
    'SET @migration_noop = 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
