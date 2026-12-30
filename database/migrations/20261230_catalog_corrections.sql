-- Back up the shop database first. Run the entire file in one connection.
-- The sitemap reports UTC. Its PHP formatter reads DATETIME as server-local time.
-- Accept the observed timestamps either as UTC or as UTC+03, consistently for all
-- three rows. If these do not match, verify the live records before proceeding.
-- One joined InnoDB statement updates all three rows or none. The original
-- timestamps prevent another execution from restocking a subsequently sold unit.
-- 1166.67 net + 233.33 VAT = 1400.00 TRY at the shop's 20% rate.

START TRANSACTION;
SET @bsc_change_time = NOW();

UPDATE products AS p20
JOIN part_codes AS c20 ON c20.id = p20.part_code_id
JOIN products AS p40 ON p40.id = 40
JOIN part_codes AS c40 ON c40.id = p40.part_code_id
JOIN products AS p49 ON p49.id = 49
JOIN part_codes AS c49 ON c49.id = p49.part_code_id
SET p20.price = 1166.67, p20.updated_at = @bsc_change_time,
    p40.stock = 1,       p40.updated_at = @bsc_change_time,
    p49.stock = 0,       p49.updated_at = @bsc_change_time
WHERE p20.id = 20
  AND CAST(c20.code AS BINARY) = 'BN94-05074A' AND p20.price = 0.00    AND p20.stock = 1
  AND CAST(c40.code AS BINARY) = '17PW26-4'    AND p40.price = 1200.00 AND p40.stock = 0
  AND CAST(c49.code AS BINARY) = 'WCU507R-1'   AND p49.price = 200.00  AND p49.stock = 1
  AND (
       (p20.updated_at = '2026-10-15 18:22:25'
        AND p40.updated_at = '2026-11-30 18:06:00'
        AND p49.updated_at = '2026-10-24 17:20:22')
    OR (p20.updated_at = '2026-10-15 21:22:25'
        AND p40.updated_at = '2026-11-30 21:06:00'
        AND p49.updated_at = '2026-10-24 20:20:22')
  )
  AND @bsc_change_time > p40.updated_at
  AND (SELECT COUNT(*) FROM information_schema.tables
       WHERE table_schema = DATABASE() AND engine = 'InnoDB'
         AND table_name IN ('products', 'part_codes')) = 2;

-- Save the timestamp only if changed_rows = 3 and COMMIT succeeds.
-- Zero rows means the batch was already applied or the preconditions failed.
SELECT ROW_COUNT() AS changed_rows, @bsc_change_time AS change_time;
COMMIT;

SELECT p.id, c.code, p.stock, p.price, ROUND(p.price * 1.20, 2) AS gross_try, p.updated_at
FROM products AS p JOIN part_codes AS c ON c.id = p.part_code_id
WHERE p.id IN (20, 40, 49)
ORDER BY p.id;
