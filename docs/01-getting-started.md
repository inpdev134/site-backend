# 01. Локальный запуск

Ниже описан рабочий порядок шагов и подводные камни текущей Docker-конфигурации. Все пути указаны от корня репозитория, если не оговорено иначе.

## 1. Приватные пакеты (`advensys/*`)

В `backend/composer.json` подключены приватные пакеты из Bitbucket. SSH-ключ и `known_hosts` должны существовать только в локальном окружении и не коммититься в репозиторий. Адреса источников — в `backend/composer.json` → `repositories`.

| Пакет | Роль | Namespace | Провайдер / требования |
|---|---|---|---|
| `advensys/autodb` | Справочник AutoDB: марки, модели, версии, комплектации, характеристики, цвета; миграции `autodb.*`; доступ к БД AutoDB | `AutoDB\` | `AutoDB\ServiceProvider`; PHP `>=8.1.1`, Laravel 9–12; требует `advensys/smart-storage` |
| `advensys/dto` | DTO-объекты, базовые классы и интерфейсы; используются импортом, заявками и CRM | `Advensys\Dto\` | `Advensys\Dto\ServiceProvider`; PHP `>=8.2`, Laravel 9–12 |
| `advensys/filters` | Фильтрация SQL/Eloquent-запросов (`FilterHandler`, атрибуты фильтров, защита от инъекций) | `Advensys\Filters\` | `Advensys\Filters\ServiceProvider`; PHP `^8.2`, Laravel 9–12; требует `advensys/autodb` |
| `advensys/smart-storage` | SmartStorage CDN/объектное хранилище изображений; URL вида `SMARTSTORAGE_CDN_URL/<domain>/...`; водяные знаки | `SmartStorage\` | PHP `>=8.1.1`, `ext-gmp` |

Локальные модули проекта `Advensys\Corecar\` и `Advensys\Orders\` лежат в `backend/modules/` и не являются внешними пакетами.

## 2. Переменные для `docker/docker-compose.yml`

Файл использует подстановки из окружения:

| Переменная | Назначение |
|---|---|
| `NGINX_LOCAL_PORT` | Порт локального HTTP-доступа (контейнер nginx слушает 80) |
| `DB_LOCAL_PORT` | Порт MySQL на хосте |
| `DB_ROOTPASS` | Пароль root в контейнере БД |
| `DB_NAME` | Имя создаваемой БД |
| `DB_USER` | Пользователь БД |
| `DB_PASSWORD` | Пароль пользователя БД |
| `SUBNET_IP`, `SUBNET_MASK` | Подсеть Docker-сети (например `172.20.0.0/16`) |
| `XDEBUG_REMOTE_HOST` | Адрес отладчика на хосте |
| `XDEBUG_STORM_PORT` | Порт PhpStorm (по умолчанию 9003) |
| `XDEBUG_STORM_SERVER_NAME` | Имя сервера в настройках PhpStorm |

Сервисы: `nginx` (nginx:1.24-alpine), `php` (сборка из `docker/php/Dockerfile`), `mysql` (mysql:8.0.37). Том `dbdata` хранит данные БД.

## 3. Подготовка окружения

```bash
cd docker
./prepare.dev.sh
```

Что делает скрипт:

1. Подключает `./vars.sh` (имена сервисов `php`, `mysql`, `nginx`).
2. Проверяет наличие `docker` и плагина `docker compose`.
3. Если корневой `.env` существует — переносит его в `.env.old`.
4. Копирует `docker/php/dev.env.example` в корневой `.env`.
5. Выполняет `docker compose down --remove-orphans --volumes && docker compose up --build -d` (внимание: `--volumes` **удаляет данные БД**).
6. Ждёт готовности MySQL.
7. Выполняет `composer install` внутри контейнера `php`.
8. Выполняет `php artisan migrate --seed`.

> ⚠️ Не запускайте `prepare.dev.sh` на окружении с ценными данными — том с БД удаляется.

### Важное про `.env`

`docker/php/dev.env.example` — шаблон без секретов. Перед запуском задайте локально:

- `APP_KEY` — сгенерируйте (`php artisan key:generate`);
- `APP_URL` — полный адрес сайта (домен используется для запроса к Manager и ключа кэша конфигурации);
- `MANAGER_API_TOKEN`, `IMPORT_SECRET` — служебные секреты;
- `IS_LANDING` — режим сайта.

Устаревшие имена переменных в шаблоне (`FILESYSTEM_DRIVER`, `CACHE_DRIVER`, `MAIL_DRIVER`, `QUEUE_CONNECTION=rabbitmq`) используйте только как подсказку для ручного переноса на актуальные (`FILESYSTEM_DISK`, `CACHE_STORE`, `MAIL_MAILER`, `QUEUE_CONNECTION=database|sync`). В compose нет сервисов `redis`/`rabbitmq`.

## 4. Инициализация сайта и базы

После установки зависимостей и миграций:

```bash
cd <корень проекта>
php artisan site:init
```

`site:init` повторно выполняет `migrate` и применяет `backend/modules/corecars/init.sql`: создаёт представление `cars_view` и процедуру `fill_aggregate_equipment_set()`. Процедура `fill_virtual_view()` (вызывается в миграции и при импорте) отсутствует в репозитории — её нужно завести на БД отдельно (см. [06-data-model.md](06-data-model.md)).

Обязательно задайте в корневом `.env`:

- `APP_URL` — полный адрес сайта; из него берётся домен для запроса к Manager и ключ кэша `_manager_config_<md5(APP_URL)>`;
- `MANAGER_API_TOKEN`, `IMPORT_SECRET` — служебные секреты;
- `IS_LANDING` — режим сайта.

При первом запросе (или после очистки кэша) `ConfigManagerServiceProvider` обращается к `{MANAGER_API_URL}/api/get-config`. Если менеджер недоступен или `APP_URL` не соответствует домену сайта, `info.*`, `orders.crm*`, URL фида и мета-теги не будут заданы; ошибка пишется в канал `critical`.

## 5. Проверка

```bash
# Health-check Laravel (без БД)
curl -i http://localhost:${NGINX_LOCAL_PORT}/up

# Список реально зарегистрированных роутов
php artisan route:list

# Проверка конфигурации после ответа менеджера
php artisan tinker --execute="dump(config('info'), config('orders.crm'));"
```

Если `/up` отвечает, но `/backend/init` падает — вероятнее всего проблема в ответе Manager или в подключении к БД. Типовые причины и диагностика — [08-operations.md](08-operations.md).
