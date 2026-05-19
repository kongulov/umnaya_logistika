# Notification Service

Микросервис массовой рассылки SMS/Email с приоритезацией, идемпотентностью, RabbitMQ и интеграционными тестами.

## Стек

- PHP 8.4, Laravel 13
- PostgreSQL
- RabbitMQ (персистентные очереди `notifications.critical` и `notifications.marketing`)
- Redis (идемпотентность)

## Быстрый старт (Docker)

```bash
docker compose up --build
```

Миграции выполняет только контейнер `app` (флаг `RUN_MIGRATIONS`), `worker` стартует после него.

### Ошибка миграций (`migrations_id_seq already exists`)

Обычно из‑за одновременного запуска миграций или прерванного первого старта. Сбросьте том PostgreSQL и поднимите заново:

```bash
docker compose down -v
docker compose up --build
```

Сервисы:

| Сервис | URL / порт |
|--------|------------|
| API | http://localhost:8080 |
| RabbitMQ Management | http://localhost:15672 (guest/guest) |
| PostgreSQL | localhost:5432 |

После старта:

- API: http://localhost:8080/api/v1
- OpenAPI: http://localhost:8080/docs/openapi.yaml
- Postman: `docs/postman_collection.json`

## Локальная разработка (Herd / `artisan serve` + Docker для инфраструктуры)

Поднимите только БД, Redis и RabbitMQ:

```bash
docker compose up -d postgres redis rabbitmq
```

В `.env` для запуска **на хосте** используйте `127.0.0.1` и порты из compose:

| Переменная | Значение |
|------------|----------|
| `DB_HOST` | `127.0.0.1` |
| `DB_DATABASE` | `notifications` |
| `DB_USERNAME` | `notifications` |
| `DB_PASSWORD` | `secret` |
| `REDIS_HOST` | `127.0.0.1` |
| `RABBITMQ_HOST` | `127.0.0.1` |

```bash
cp .env.example .env
php artisan key:generate
composer install
php artisan migrate
php artisan serve
# в другом терминале:
php artisan notifications:consume
```

`SESSION_DRIVER=array` — сессии в БД не нужны (API-микросервис).

### Ошибка `Connection refused` на `127.0.0.1:5432`

1. Запущен ли Postgres: `docker compose ps` (сервис `postgres` должен быть `Up`).
2. Совпадают ли `DB_*` в `.env` с `docker-compose.yml` (не `umnaya_logistika`, а `notifications`).
3. После смены `.env`: `php artisan config:clear`.

## API

### Массовая рассылка

`POST /api/v1/notifications/bulk`

Заголовок: `X-Idempotency-Key` (обязателен)

```json
{
  "channel": "sms",
  "message": "Your access code is 1234",
  "priority": "transactional",
  "recipient_ids": ["user-1", "user-2"]
}
```

- `channel`: `sms` | `email`
- `priority`: `transactional` | `marketing`

**Приоритет:** `transactional` обрабатывается синхронно (вне маркетинговой очереди) и публикуется в критическую очередь RabbitMQ для retry. `marketing` только через очередь `notifications.marketing`.

### История подписчика

`GET /api/v1/subscribers/{subscriberId}/notifications`

Статусы: `queued`, `sent`, `delivered`, `discarded`.

## Архитектура

- **Контроллеры** — валидация HTTP
- **Services** — бизнес-логика (dispatch, delivery, idempotency)
- **Infrastructure** — RabbitMQ, Redis, SMS/Email gateways (mock-провайдеры)
- **Exactly-once (бизнес-уровень):** уникальный ключ `(idempotency_key, subscriber_id)` + проверка терминальных статусов перед отправкой
- **At-least-once:** персистентные сообщения RabbitMQ + retry с `attempt_number`
- **Идемпотентность API:** Redis + заголовок `X-Idempotency-Key`

## Тесты

```bash
php artisan test
```

Интеграционные тесты покрывают цепочку: API → очередь (recording publisher) → gateway → статус в БД.

## Переменные окружения

| Переменная | Описание |
|------------|----------|
| `NOTIFICATION_QUEUE_PUBLISHER` | `rabbitmq` (prod) или `sync` (локально без брокера) |
| `IDEMPOTENCY_STORE` | `redis` или `array` |
| `NOTIFICATION_MAX_DELIVERY_ATTEMPTS` | Лимит retry (по умолчанию 5) |

## Демо-сценарии провайдеров

- `invalid-sms:*` / `invalid-email:*` — permanent failure → `discarded`
- `temp-fail-sms:*` / `temp-fail-email:*` — temporary failure → retry
