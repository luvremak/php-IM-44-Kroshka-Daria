# API каталогу догляду за рослинами

Базова адреса: `http://localhost/practicum06/api.php`

Усі відповіді мають формат JSON і однакову структуру:

```json
{ "success": true, "data": { } }
{ "success": false, "error": "опис помилки", "errors": { "поле": "що не так" } }
```

Ресурс `plants` має поля: `id`, `name`, `watering_interval_days`, `last_watered_at`.

## Маршрути

| Метод | Запит | Опис | Коди |
|---|---|---|---|
| GET | `?resource=csrf` | отримати CSRF-токен для POST-запитів | 200 |
| GET | `?resource=plants` | список усіх рослин | 200 |
| GET | `?resource=plants&id=N` | одна рослина | 200, 400, 404 |
| POST | `?resource=plants` | створити рослину | 201, 400 |
| POST | `?resource=plants&action=water&id=N` | позначити рослину политою (`last_watered_at = CURDATE()`) | 200, 400, 404 |

Кожен POST-запит має містити CSRF-токен: у заголовку `X-CSRF-Token` або в полі `csrf_token`. Токен прив'язаний до сесії, тому клієнт має зберігати cookie сесії, отриману разом із токеном. Без токена або з токеном іншої сесії API повертає 403.

Інші випадки:
- невідомий ресурс: 404
- метод, крім GET і POST, або GET з `action`: 405 і заголовок `Allow: GET, POST`
- невідома дія `action`: 400
- помилка бази даних: 500

## Параметри створення

Дані можна передати як форму (`application/x-www-form-urlencoded`) або як JSON-тіло.

| Поле | Правило |
|---|---|
| `name` | обов'язкове, не довше за 100 символів |
| `watering_interval_days` | обов'язкове, ціле число від 1 до 365 |
| `last_watered_at` | обов'язкове, дата `РРРР-ММ-ДД`, не пізніша за сьогодні |

Для `action=water` параметр `id` можна передати в адресі або в тілі запиту.

## Приклади

Список:

```
GET /api.php?resource=plants
```
```json
{
  "success": true,
  "data": [
    { "id": 1, "name": "Фікус", "watering_interval_days": 7, "last_watered_at": "2026-11-28" },
    { "id": 2, "name": "Кактус", "watering_interval_days": 14, "last_watered_at": "2026-12-01" }
  ]
}
```

Одна рослина, якої немає:

```
GET /api.php?resource=plants&id=999
```
```json
{ "success": false, "error": "Рослину не знайдено" }
```

Створення:

```
POST /api.php?resource=plants
{ "name": "Алое", "watering_interval_days": 3, "last_watered_at": "2026-12-01" }
```
```json
{ "success": true, "data": { "id": 6, "name": "Алое", "watering_interval_days": 3, "last_watered_at": "2026-12-01" } }
```

Створення з помилками (400):

```json
{
  "success": false,
  "error": "Некоректні дані",
  "errors": { "watering_interval_days": "Поле обов'язкове", "last_watered_at": "Поле обов'язкове" }
}
```

Полив:

```
POST /api.php?resource=plants&action=water&id=1
```
```json
{ "success": true, "data": { "id": 1, "name": "Фікус", "watering_interval_days": 7, "last_watered_at": "2026-12-06" } }
```

## Перевірка через curl

У PowerShell пиши `curl.exe`, а не `curl`. Спочатку отримай токен і збережи cookie у файл `jar.txt`, потім підстав токен у POST-запити замість `ТОКЕН`.

```
curl.exe -c jar.txt "http://localhost/practicum06/api.php?resource=csrf"
curl.exe -i "http://localhost/practicum06/api.php?resource=plants"
curl.exe -i "http://localhost/practicum06/api.php?resource=plants&id=999"
curl.exe -i -b jar.txt -X POST -d "name=Aloe&watering_interval_days=3&last_watered_at=2026-12-01&csrf_token=ТОКЕН" "http://localhost/practicum06/api.php?resource=plants"
curl.exe -i -b jar.txt -X POST -d "name=Aloe&csrf_token=ТОКЕН" "http://localhost/practicum06/api.php?resource=plants"
curl.exe -i -b jar.txt -H "X-CSRF-Token: ТОКЕН" -X POST "http://localhost/practicum06/api.php?resource=plants&action=water&id=1"
curl.exe -i -X POST "http://localhost/practicum06/api.php?resource=plants&action=water&id=1"
curl.exe -i -X DELETE "http://localhost/practicum06/api.php?resource=plants&id=1"
```
