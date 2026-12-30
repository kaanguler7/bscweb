-- Deliberately disabled. Check the original correction report (3 rows changed)
-- and confirm there were no later sales or edits. Replace NULL below with that
-- report's exact quoted change_time ('YYYY-MM-DD HH:MM:SS'), never NOW() or a
-- timestamp obtained from a later product lookup. Do not bypass a failed guard.
-- The original timestamps are not restored so the forward migration stays inert.
SET @bsc_applied_time = NULL;
START TRANSACTION;

UPDATE products AS p20
JOIN part_codes AS c20 ON c20.id = p20.part_code_id
JOIN products AS p40 ON p40.id = 40
JOIN part_codes AS c40 ON c40.id = p40.part_code_id
JOIN products AS p49 ON p49.id = 49
JOIN part_codes AS c49 ON c49.id = p49.part_code_id
SET p20.price = 0.00, p20.updated_at = NOW(),
    p40.stock = 0,    p40.updated_at = NOW(),
    p49.stock = 1,    p49.updated_at = NOW()
WHERE p20.id = 20
  AND @bsc_applied_time IS NOT NULL
  AND CAST(c20.code AS BINARY) = 'BN94-05074A' AND p20.price = 1166.67 AND p20.stock = 1
  AND CAST(c40.code AS BINARY) = '17PW26-4'    AND p40.price = 1200.00 AND p40.stock = 1
  AND CAST(c49.code AS BINARY) = 'WCU507R-1'   AND p49.price = 200.00  AND p49.stock = 0
  AND p20.updated_at = @bsc_applied_time
  AND p40.updated_at = @bsc_applied_time
  AND p49.updated_at = @bsc_applied_time
  AND (SELECT COUNT(*) FROM information_schema.tables
       WHERE table_schema = DATABASE() AND engine = 'InnoDB'
         AND table_name IN ('products', 'part_codes')) = 2;

SELECT ROW_COUNT() AS changed_rows;
COMMIT;

SELECT p.id, c.code, p.stock, p.price, ROUND(p.price * 1.20, 2) AS gross_try, p.updated_at
FROM products AS p JOIN part_codes AS c ON c.id = p.part_code_id
WHERE p.id IN (20, 40, 49)
ORDER BY p.id;
