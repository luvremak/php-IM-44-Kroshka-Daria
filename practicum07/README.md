# Практикум 7. Оптимізація API каталогу рослин

Варіант 18: ендпоінт `resource=plants`, індекс на `watering_interval_days`, N+1 для кількості рослин з тим самим інтервалом, кеш `needsWaterToday()`.

## Файли

| Файл | Що робить |
|---|---|
| `api.php` | точка входу API, профілювання часу, пам'яті й кількості запитів |
| `functions.php` | обробники маршрутів, повільний (N+1) і швидкий (GROUP BY) варіанти списку |
| `db.php` | підключення PDO з лічильником `query()` і `execute()` |
| `cache.php` | файловий кеш з TTL 60 с |
| `sql/seed.sql` | додає 2000 тестових рослин |
| `sql/index.sql` | EXPLAIN до індексу, створення індексу, EXPLAIN після |

## Режими

- `api.php?resource=plants&mode=before`: як було. Для кожної рослини окремий запит `COUNT(*)`, `needsWaterToday()` без кешу
- `api.php?resource=plants`: оптимізовано. Один запит `GROUP BY watering_interval_days`, `needsWaterToday()` з кешу

Відповідь списку: `data.plants` (кожна рослина з полем `same_interval_count`) і `data.needs_water_today`.

Результати профілювання повертаються в заголовках `X-Time-Ms`, `X-Memory-Mb`, `X-Query-Count`, `X-Cache` і пишуться в лог `D:\xampp\apache\logs\error.log`. У тіло відповіді їх не додано, бо ab вважає запит невдалим, якщо довжина відповіді змінюється.

Кеш скидається одразу після додавання рослини або поливу (`Cache::forget`), а без змін сам застаріває через 60 секунд.

## Як виміряти

1. База practicum4 з практикуму 4. У phpMyAdmin виконай `sql/seed.sql`
2. Профілювання: `curl.exe -i "http://127.0.0.1/practicum07/api.php?resource=plants&mode=before"` і подивись заголовки
3. Навантаження: `D:\xampp\apache\bin\ab.exe -n 200 -c 20 "http://127.0.0.1/practicum07/api.php?resource=plants&mode=before"`
4. Виконай `sql/index.sql` і порівняй два результати EXPLAIN
5. Повтори кроки 2–3 без `&mode=before`

Щоб виміряти «до» ще раз, прибери індекс: `DROP INDEX idx_plants_watering_interval ON plants;`

## EXPLAIN

`EXPLAIN SELECT * FROM plants WHERE watering_interval_days = 7;`

| | type | key | rows |
|---|---|---|---|
| до індексу | ALL | NULL | 2005 |
| після індексу | ref | idx_plants_watering_interval | 68 |

## Звіт «до / після»

2005 рослин, `ab -n 200 -c 20`.

| Показник | До | Після |
|---|---|---|
| Час виконання одного запиту | ≈ 415 мс | ≈ 3 мс (кеш порожній), ≈ 2,6 мс (з кешу) |
| Пікова пам'ять | 4 МБ | 4 МБ |
| SQL-запитів на один HTTP-запит | 2007 | 3 (кеш порожній), 2 (з кешу) |
| Requests per second | 4,06 | 582,09 |
| Time per request (mean) | 4921 мс | 34 мс |
| Failed requests | 0 | 0 |

Різниця виникає тому, що замість 2005 окремих запитів `COUNT(*)` у циклі виконується один запит з `GROUP BY`, пошук за інтервалом іде по індексу, а не перебором усієї таблиці, і список рослин для поливу береться з кешу без звернення до бази.
