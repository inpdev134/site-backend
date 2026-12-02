# Hybrid Backend

> **О коммитах в этом репозитории**
>
> История намеренно состоит всего из двух коммитов:
>
> 1. **Первый — «с прода»** (`[UPDATE]: C прода`): код в том виде, в котором он работал на продакшене.
> 2. **Второй — презентация** (`Презентационный коммит`): тот же бэкенд после аудита и аккуратной чистки, с обновлённой документацией.

Единый бэкенд на **Laravel 11** для сети маркетинговых сайтов по продаже автомобилей. Одно приложение обслуживает **несколько доменов**: конфигурация каждого сайта (CRM, телефоны, города, набор контента) подтягивается из внешнего сервиса **Manager** по домену сайта, а каталог авто, заявки и отзывы хранятся в общей базе.

## Что делает проект

| Направление | Возможности |
|---|---|
| **Каталог авто** | Реальные авто, выставочные образцы и виртуальные версии; фильтры, поиск, похожие автомобили, счетчики свежих предложений, мета-теги страниц |
| **Импорт данных** | Загрузка складских фидов от Manager, обновление каталога, агрегатов и виртуальных представлений, отзывы, рекламные XML/YML-фиды для площадок |
| **Заявки (лиды)** | Приём заявок с сайтов, защита от дублей, экспорт в нашу CRM (ACRM) |
| **Мониторинг** | События импорта, фидов и обновлений отправляются в Manager для отслеживания состояния площадок |

## Стек и требования

- **PHP 8.4**, Laravel 11
- MySQL 8.0, Composer 2
- Docker / Docker Compose v2 для локального окружения
- Приватные пакеты `advensys/*` (AutoDB, DTO, фильтры, SmartStorage) — требуют SSH-доступа к Bitbucket
- Swagger/OpenAPI (`darkaonline/l5-swagger`) — спецификация и UI по `/api/documentation`

## Быстрый старт

```bash
# 1. SSH-доступ к приватным пакетам Bitbucket (ключ монтируется в контейнер php)
#    docker/php/id_rsa, docker/php/known_hosts

# 2. Задайте переменные окружения для docker/docker-compose.yml
#    (пример — см. раздел «Переменные окружения» ниже)

# 3. Собрать и поднять окружение, установить зависимости, выполнить миграции:
cd docker
./prepare.dev.sh

# 4. Инициализировать сайт (представления, процедуры, сиды):
cd ..
php artisan site:init

# 5. Проверить:
curl -i http://localhost:${NGINX_LOCAL_PORT}/up
php artisan route:list
```

`prepare.dev.sh` копирует `docker/php/dev.env.example` в корневой `.env`, поднимает контейнеры, выполняет `composer install` и `php artisan migrate --seed`.

Минимальные переменные для `docker/docker-compose.yml`:

```dotenv
NGINX_LOCAL_PORT=8080
DB_LOCAL_PORT=3306
DB_ROOTPASS=<root-password>
DB_NAME=<database>
DB_USER=<user>
DB_PASSWORD=<password>
SUBNET_IP=172.20.0.0
SUBNET_MASK=16
XDEBUG_REMOTE_HOST=<host-ip>
XDEBUG_STORM_PORT=9003
XDEBUG_STORM_SERVER_NAME=<phpstorm-server-name>
```

## Структура репозитория

```
.
├── artisan              # CLI-точка входа
├── public/index.php     # HTTP-точка входа, health-check /up
├── .env                 # реальные настройки сайта (не в git)
├── storage/             # логи, кэш, фиды, отзывы
├── backend/             # код приложения (Laravel)
│   ├── app/             # Application, провайдеры, контроллеры, ManagerConfigs
│   ├── bootstrap/       # загрузка приложения, список провайдеров
│   ├── config/          # конфиги Laravel и интеграций
│   ├── modules/         # corecars (каталог, импорт, фиды) + orders (заявки, CRM)
│   ├── database/        # миграции
│   └── routes/          # web.php, cars.php, роуты заказов
├── docker/              # compose, Dockerfile, prepare.dev.sh
├── phpunit.xml          # PHPUnit
└── docs/                # документация (00–09)
```

## Документация

1. [Обзор проекта и домена](docs/00-overview.md)
2. [Локальный запуск](docs/01-getting-started.md)
3. [Архитектура запроса и bootstrap](docs/02-architecture.md)
4. [Конфигурация и переменные окружения](docs/03-configuration.md)
5. [HTTP API (роуты, ответы, Swagger)](docs/04-api.md)
6. [Artisan-команды и планировщик](docs/05-cli-and-scheduling.md)
7. [Модель данных](docs/06-data-model.md)
8. [Интеграции (Manager, AutoDB, SmartStorage, CRM, фиды)](docs/07-integrations.md)
9. [Эксплуатация и диагностика](docs/08-operations.md)
10. [Известные проблемы](docs/09-known-issues.md)

## Секреты и безопасность

Реальные секреты (токены Manager/CRM, пароли БД, `APP_KEY`) хранятся **только в `.env`** и не коммитятся. Шаблоны без секретов лежат в `.env.example` и `docker/php/dev.env.example`. При ротации обновляйте значения и на стороне Manager/CRM, и очищайте кэш (`php artisan optimize:clear`). Подробности — [docs/03-configuration.md](docs/03-configuration.md) и [docs/09-known-issues.md](docs/09-known-issues.md).
