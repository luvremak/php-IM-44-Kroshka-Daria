SET NAMES utf8mb4;

USE practicum4;

SET SESSION max_recursive_iterations = 10000;

INSERT INTO plants (name, watering_interval_days, last_watered_at)
WITH RECURSIVE seq (n) AS (
    SELECT 1
    UNION ALL
    SELECT n + 1 FROM seq WHERE n < 2000
)
SELECT
    CONCAT('Рослина ', n),
    1 + (n MOD 30),
    CURDATE() - INTERVAL (n MOD 45) DAY
FROM seq;

SELECT COUNT(*) AS plants_total FROM plants;
