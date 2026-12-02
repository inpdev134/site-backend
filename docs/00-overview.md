# 00. Обзор проекта

## Что это

**Hybrid Backend** — общий бэкенд для сети маркетинговых сайтов по продаже автомобилей. Одно приложение обслуживает **несколько доменов**: контент, CRM, телефоны, города и параметры каждого сайта приходят из внешнего сервиса **Manager API** по домену сайта (`APP_URL`), а каталог авто, заявки и отзывы хранятся в общей базе.

## Кому полезен этот репозиторий

- **Разработчикам и 팀-лидам** — пример гибкой многодоменной Laravel-архитектуры с динамической конфигурацией, импортом фидов, экспортом лидов в CRM и генерацией рекламных XML/YML-фидов.
- **Заказчикам и заинтересованным сторонам** — понимание того, как устроен бэкенд автосалонов: от приёма заявок с сайта до отправки лида в CRM, включая импорт авто из Manager и рекламные фиды для площадок.

## Основные сущности и процессы

| Область | Что входит |
|---|---|
| **Автомобили** | Реальные авто (`real`), выставочные образцы (`moulage`) и виртуальные версии (`virtual`); псевдотипы каталога: `new`, `used`, `fresh`, `hot_offer`, `all` |
| **Импорт** | Складской фид от Manager (`afeeds`), обновление `cars`, `aggregate_equipments_set`, `virtual_view`, отзывы и рекламные фиды |
| **Заявки (лиды)** | Приём с сайтов, защита от дублей, экспорт в нашу CRM (ACRM) |
| **Отзывы и контент** | `reviews`, мета-теги страниц (`meta`) как контентный слой сайтов |
| **Рекламные фиды** | XML/YML для площадок (Яндекс, VK и аналоги); мониторинг процессов через Manager API |

## Архитектура в двух словах

Гибридная раскладка: Laravel 11 инициализируется из корня репозитория, но код, конфиги, миграции и роуты живут в `backend/`.

```
.
├── artisan              # CLI-точка входа (задаёт SITE_BASE_PATH / BACKEND_BASE_PATH)
├── public/index.php     # HTTP-точка входа, health-check /up
├── .env                 # настройки конкретного сайта (не в git)
├── storage/             # логи, кэш, фиды, отзывы
├── backend/
│   ├── app/             # Application, проваридеры, контроллеры, ManagerConfigs
│   ├── bootstrap/       # загрузка приложения, список провайдеров
│   ├── config/          # конфиги Laravel и интеграций
│   ├── modules/         # corecars (каталог, импорт, фиды) + orders (заявки, CRM)
│   ├── database/        # миграции
│   └── routes/          # web.php, cars.php, роуты заказов
├── docker/              # compose, Dockerfile, prepare.dev.sh
├── phpunit.xml          # PHPUnit
└── docs/                # документация 00–09
```

`App\Application` переназначает пути приложения: `base_path()` — корень репозитория (там `.env`, `public/`, `storage/`), `app_path()` / `config_path()` — `backend/`.

## Активные провайдеры

| Провайдер | Роль |
|---|---|
| `AutoDB\ServiceProvider` | Справочник AutoDB (марки, модели, комплектации, характеристики) |
| `Advensys\Filters\ServiceProvider` | Фильтры каталога (приватный пакет `advensys/filters`) |
| `Advensys\Corecar\ServiceProvider` | Сервисы каталога, миграции, команды импорта (`parse:*`, `site:init`) |
| `Advensys\Corecar\EventServiceProvider` | Подписчики событий каталога |
| `Advensys\Orders\ServiceProvider` | Конфиг заказов, миграции, роуты, CRM-провайдер |
| `Orchestra\Parser\XmlServiceProvider` | Парсинг XML-фидов |
| `L5Swagger\L5SwaggerServiceProvider` | Swagger UI `/api/documentation` и генерация OpenAPI |
| `App\Providers\AppServiceProvider` | Обработка `car_type`, формат телефона, `MetaHelper` |

`App\Providers\ConfigManagerServiceProvider` регистрируется отдельно — на этапе `boot()` загружает конфигурацию сайта из Manager API.

## События

События синхронные (очередей и воркеров в репозитории нет). Подписки в `backend/modules/corecars/src/EventServiceProvider.php`:

| Событие | Подписчики |
|---|---|
| `ParseFeedEvent` | `ConsoleEventSubscriber` (прогресс), `MonitoringSubscriber` (в Manager) |
| `UpdateCarsEvents` | `ConsoleEventSubscriber`, `MonitoringSubscriber`, `CacheClearSubscriber` (`optimize:clear`) |
| `AdvFeedEvents` | `MonitoringSubscriber` |
| `ReviewsUpdateEvent` | обработчик есть, но не подписан (см. [09-known-issues.md](09-known-issues.md)) |

## Где что читать дальше

- [01-getting-started.md](01-getting-started.md) — локальный запуск
- [02-architecture.md](02-architecture.md) — архитектура запроса и bootstrap
- [03-configuration.md](03-configuration.md) — конфигурация и переменные окружения
- [04-api.md](04-api.md) — HTTP API, роуты, ответы, Swagger
- [07-integrations.md](07-integrations.md) — интеграции: Manager, AutoDB, SmartStorage, CRM, фиды
- [09-known-issues.md](09-known-issues.md) — известные проблемы и техдолг
