# Ping-Pong Monitor

Внутрішня система моніторингу сервісів на базі Laravel 12 + Livewire 4. Перевіряє доступність HTTP-ендпоінтів, баз даних, черг і TCP-портів у розрізі середовищ **dev / stage / prod**. При падінні або відновленні надсилає сповіщення через Email, Slack, Telegram, Teams, Discord або Webhook.

---

## Стек

| Компонент | Версія |
|-----------|--------|
| PHP | ^8.2 |
| Laravel | ^12.0 |
| Livewire | ^4.0 |
| Flux UI | ^2.9 |
| SQLite / MySQL | — |

---

## Швидкий старт

```bash
composer install && npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite   # якщо SQLite
php artisan migrate
php artisan db:seed --class=MonitorSeeder

composer run dev
```

Відкрити у браузері: [http://localhost:8000](http://localhost:8000)

---

## Структура даних

```
ServiceGroup
  └── Service
        └── ServiceCheck  ──── Environment (dev / stage / prod)
              ├── CheckResult  (зберігається останні 500)
              └── Incident     (інцидент = перехід у down + відновлення)
```

---

## Типи перевірок

| Тип | Що перевіряє | Порт за замовч. |
|-----|-------------|-----------------|
| `http` | HTTP/HTTPS endpoint, статус-код, body, SSL | 80 / 443 |
| `tcp` | TCP-підключення до порту | будь-який |
| `mysql` | `SELECT 1` через PDO | 3306 |
| `postgres` | `SELECT version()` через PDO | 5432 |
| `redis` | `PING` через phpredis або TCP | 6379 |
| `elasticsearch` | `/_cluster/health` (green / yellow / red) | 9200 |
| `memcache` | команда `stats` | 11211 |
| `minio` | `/minio/health/live` (+ `/ready`) | 9000 |
| `meilisearch` | `/health` → `{"status":"available"}` | 7700 |
| `sphinx` | SphinxQL `SHOW STATUS` або TCP binary | 9306 / 9312 |
| `rabbitmq` | Management API aliveness або AMQP TCP | 15672 / 5672 |
| `smtp` | SMTP EHLO (STARTTLS або Implicit TLS) | 25 / 465 |

---

## Сторінки

| URL | Опис |
|-----|------|
| `/` | Landing page |
| `/dashboard` | Дашборд з усіма групами. Оновлюється кожні 30 с. Фільтр по середовищах. |
| `/monitor/services` | CRUD груп / сервісів / перевірок |
| `/monitor/notifications` | Управління каналами сповіщень |

---

## Команди

```bash
# Запустити всі перевірки через чергу (штатний режим)
php artisan monitor:check

# Синхронно з виводом у термінал (для відлагодження)
php artisan monitor:check --sync

# Перевірити конкретний check за ID
php artisan monitor:check --id=5 --sync
```

---

## Планувальник

Перевірки запускаються автоматично **кожну хвилину** через Laravel Scheduler. Один cron-запис:

```bash
* * * * * cd /var/www/ping-pong && php artisan schedule:run >> /dev/null 2>&1
```

Queue worker (потрібен окремий процес):

```bash
php artisan queue:work --tries=1 --timeout=30
```

> Для розробки можна переключити `QUEUE_CONNECTION=sync` в `.env` — тоді джоби виконуються синхронно без воркера.

---

## Канали сповіщень

| Канал | Обов'язкові поля `config` |
|-------|--------------------------|
| Email | `to` |
| Slack | `webhook_url` |
| Telegram | `bot_token`, `chat_id` |
| Microsoft Teams | `webhook_url` |
| Discord | `webhook_url` |
| Webhook | `webhook_url` |

Для кожного каналу можна незалежно увімкнути/вимкнути сповіщення про **падіння** та **відновлення**.

---

## Uptime-бари

Кожен чек на дашборді показує мініатюрний uptime-bar за останні 24 год (96 барів × 15 хв). Клік на чек відкриває деталі з перемикачем режимів:

| Кнопка | Барів | Крок |
|--------|-------|------|
| **10m** | 20 | 30 сек |
| **24h** | 96 | 15 хв |
| **7d** | 28 | 6 год |
| **30d** | 60 | 12 год |
| **90d** | 90 | 1 день |

---

## Налаштування `.env` для Email

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=you@gmail.com
MAIL_PASSWORD=app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=you@gmail.com
MAIL_FROM_NAME="Ping-Pong Monitor"
```

---

## Структура файлів

```
app/
├── Console/Commands/CheckServicesCommand.php
├── Jobs/RunServiceCheckJob.php
├── Livewire/
│   ├── Dashboard.php
│   ├── QueueStatus.php
│   ├── Monitor/
│   │   ├── ServiceDetail.php
│   │   └── UptimeBars.php
│   └── Admin/
│       ├── ServiceManager.php
│       └── NotificationManager.php
├── Models/
│   ├── Environment.php
│   ├── ServiceGroup.php
│   ├── Service.php
│   ├── ServiceCheck.php        # getBars() — uptime calculation
│   ├── CheckResult.php
│   ├── Incident.php
│   └── NotificationChannel.php
├── Notifications/
│   ├── ServiceDownNotification.php
│   └── ServiceRecoveredNotification.php
└── Services/Monitor/
    ├── CheckerFactory.php
    ├── CheckResultDTO.php
    ├── MonitorService.php
    └── Checkers/
        ├── HttpChecker.php
        ├── TcpChecker.php
        ├── MysqlChecker.php
        ├── PostgresChecker.php
        ├── RedisChecker.php
        ├── ElasticsearchChecker.php
        ├── MemcacheChecker.php
        ├── MinioChecker.php
        ├── MeilisearchChecker.php
        ├── SphinxChecker.php
        ├── RabbitMqChecker.php
        └── SmtpChecker.php

resources/views/
├── welcome.blade.php
├── livewire/
│   ├── dashboard.blade.php
│   ├── queue-status.blade.php
│   ├── admin/
│   │   ├── service-manager.blade.php
│   │   └── notification-manager.blade.php
│   └── monitor/
│       ├── service-detail.blade.php
│       └── uptime-bars.blade.php
└── components/
    ├── monitor/
    │   ├── dashboard-header.blade.php
    │   ├── env-filter.blade.php
    │   ├── service-group.blade.php
    │   ├── service-row.blade.php
    │   ├── check-card.blade.php
    │   ├── incidents.blade.php
    │   ├── check-type-icon.blade.php
    │   ├── status-dot.blade.php
    │   └── status-badge.blade.php
    └── admin/
        ├── group-block.blade.php
        ├── service-row.blade.php
        ├── check-row.blade.php
        ├── modal-group.blade.php
        ├── modal-service.blade.php
        ├── modal-check.blade.php
        ├── modal-channel.blade.php
        ├── check-config.blade.php
        ├── check-test.blade.php
        ├── channel-row.blade.php
        └── channel-config.blade.php
```

---

## Розширення

### Додати новий тип перевірки

1. Створити `app/Services/Monitor/Checkers/MyChecker.php` з методом `check(ServiceCheck $check): CheckResultDTO`
2. Зареєструвати в `CheckerFactory::make()` та `CheckerFactory::types()`
3. Додати конфіг-поля у `resources/views/components/admin/check-config.blade.php`
4. Додати іконку у `resources/views/components/monitor/check-type-icon.blade.php`

### Додати новий канал сповіщень

1. Додати тип до `NotificationChannel::typeLabel()` та `typeIcon()`
2. Обробити в `MonitorService::sendToChannel()`
3. Додати конфіг-поля у `resources/views/components/admin/channel-config.blade.php`
