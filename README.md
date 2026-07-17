# Учебный маркетплейс для практики хранилищ

Контейнеризированный PHP API для практики проектирования схемы MySQL,
оптимизации SQL-запросов, хранения событий в MongoDB, кеширования, очередей и
rate limit в Redis, а также поиска товаров через Elasticsearch.

На хосте не нужны PHP или Composer. Все запускается через Docker Compose.

## Запуск

```bash
bin/start --build
docker compose exec app php bin/console migrate
docker compose exec app php bin/console seed
docker compose exec app php bin/console search:reindex-products
```

`bin/start` берет `APP_PORT` из `.env`. Если порт занят другим процессом,
скрипт выбирает следующий свободный порт и сохраняет его обратно в `.env`.

Для команд ниже можно загрузить текущий порт так:

```bash
APP_PORT=$(awk -F= '$1 == "APP_PORT" {print $2}' .env)
```

Базовый URL API:

```text
http://localhost:$APP_PORT
```

Frontend для учебной работы:

```text
http://localhost:$APP_PORT/
```

В интерфейсе есть разделы для каталога MySQL, поиска Elasticsearch,
Redis-корзины, MySQL-заказа, SQL-отчетов и MongoDB-активности.

## Полезные эндпоинты

```bash
curl http://localhost:$APP_PORT/health
curl "http://localhost:$APP_PORT/api/products?category=Keyboards&min_price=50"
curl "http://localhost:$APP_PORT/api/search?q=mechanical&sort=price_asc"
curl http://localhost:$APP_PORT/api/search/doc/1
curl http://localhost:$APP_PORT/api/admin/reports/sales
curl http://localhost:$APP_PORT/api/admin/reports/top-products
```

Создать заказ на основе тестовых данных:

```bash
curl -X POST http://localhost:$APP_PORT/api/cart/items \
  -H 'Content-Type: application/json' \
  -d '{"cart_id":"guest-1","product_id":1,"quantity":2}'

curl -X POST http://localhost:$APP_PORT/api/orders \
  -H 'Content-Type: application/json' \
  -d '{"user_id":1,"cart_id":"guest-1"}'
```

## Что здесь изучать

- MySQL: изучить `database/schema.sql`, запускать `EXPLAIN` для списков товаров
  и отчетов, добавлять/удалять индексы и сравнивать планы запросов.
- Redis: смотреть ключи вроде `cache:popular_products`, `cart:guest-1` и
  `lock:product:{id}`.
- MongoDB: смотреть коллекции `marketplace.activity_events` и
  `marketplace.audit_logs`.
- Elasticsearch: изучить индекс `products` и сравнить поведение `/api/products`
  с `/api/search`.

## CLI-команды

```bash
php bin/console migrate
php bin/console seed
php bin/console cache:warm-catalog
php bin/console search:reindex-products
php bin/console reports:recalculate-product-stats
```

Команды нужно запускать внутри контейнера `app`:

```bash
docker compose exec app php bin/console migrate
```
