-- Agrega un identificador de sesión hasheado para limitar el bypass al navegador activador.
-- Ejecutar una vez en bases existentes que ya tengan table_config_sistema.

SET @migration_schema = DATABASE();

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = @migration_schema
       AND table_name = 'table_config_sistema'
       AND column_name = 'hash_sesion_excluida_mantenimiento') = 0,
    'ALTER TABLE `table_config_sistema` ADD COLUMN `hash_sesion_excluida_mantenimiento` CHAR(64) DEFAULT NULL AFTER `usuario_excluido_mantenimiento`',
    'SET @migration_noop = 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
