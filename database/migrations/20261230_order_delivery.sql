-- Run on the selected shop database before deploying checkout changes.
-- Existing orders are left untouched. The file may be run again on MySQL or MariaDB.
SET @delivery_additions = CONCAT_WS(', ',
    IF(EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_phone'
    ), NULL, 'ADD COLUMN delivery_phone VARCHAR(16) NULL'),
    IF(EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_address'
    ), NULL, 'ADD COLUMN delivery_address VARCHAR(500) NULL')
);
SET @delivery_sql = IF(@delivery_additions = '', 'SELECT 1 AS already_installed',
    CONCAT('ALTER TABLE orders ', @delivery_additions));
PREPARE delivery_migration FROM @delivery_sql;
EXECUTE delivery_migration;
DEALLOCATE PREPARE delivery_migration;

SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
  AND COLUMN_NAME IN ('delivery_phone', 'delivery_address');
