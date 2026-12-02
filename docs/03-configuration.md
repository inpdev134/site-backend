# 03. Конфигурация

Файл окружения работает через `useEnvironmentPath(SITE_BASE_PATH)` в `backend/app/Application.php`: настоящий `.env` лежит в **корне** репозитория, а не в `backend/`. Конфиги находятся в `backend/config/`, конфиг модуля заказов объединяется через `Advensys\Orders\ServiceProvider::configs()` (`backend/modules/orders/config/orders.php`).

## Переменные окружения

### Стандартные Laravel-переменные, используемые проектом

| Переменная | Где читается | Комментарий |
| --- | --- | --- |
| `APP_NAME` | `config/app.php`, `config/cache.php` | Имя приложения; участвует в префиксе кэша по умолчанию |
| `APP_ENV` | `config/app.php` | `local`, `production`, `testing`; влияет на профилирование и CheckException. Продакшен — `APP_ENV=production`, не `prod` |
| `APP_KEY` | `config/app.php` | Ключ шифрования; в `docker/php/dev.env.example` пустой, сгенерировать новый для каждого окружения (`php artisan key:generate`). Старые значения, если были в git, ротировать |
| `APP_PREVIOUS_KEYS` | `config/app.php` → `app.previous_keys` | Список через запятую для ротации ключа |
| `APP_DEBUG` | `config/app.php` | Управляет детализацией JSON-ошибок |
| `APP_URL` | `config/app.php`, `Config.php`, `Car::getFrontendLink()` | **Ключевая**: хост для запроса к Manager, ключ кэша, ссылки в фидах/CRM |
| `APP_TIMEZONE` | `config/app.php` | По умолчанию `Europe/Moscow` |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE` | `config/app.php` | Локализация |
| `APP_MAINTENANCE_DRIVER`, `APP_MAINTENANCE_STORE` | `config/app.php` | Режим обслуживания |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | `config/logging.php` | Каналы см. ниже |
| `DB_CONNECTION` | `config/database.php` | По умолчанию `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `config/database.php` | Подключение; для Docker значения из `docker/docker-compose.yml` |
| `DB_URL` | `config/database.php` | Альтернатива в виде DSN |
| `DB_CACHE_CONNECTION`, `DB_CACHE_TABLE`, `DB_QUEUE_CONNECTION`, `DB_QUEUE_TABLE` | `config/cache.php`, `config/queue.php` | Разделение таблиц кэша/очереди |
| `CACHE_STORE` | `config/cache.php` | Laravel 11; по умолчанию `file` |
| `CACHE_PREFIX` | `config/cache.php` | Префикс ключей |
| `QUEUE_CONNECTION` | `config/queue.php` | По умолчанию `database`; в `docker/php/dev.env.example` стоит несуществующий `rabbitmq`, нужно заменить на `database` или `sync` |
| `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_DOMAIN` и др. | `config/session.php` | Сессии |
| `FILESYSTEM_DISK` | `config/filesystems.php` | Диски `local`, `public`, `feeds`, `s3`; по умолчанию `public`, `.env.example` задаёт `local` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_*` | `config/mail.php` | Почта; в `docker/php/dev.env.example` используются устаревшие `MAIL_DRIVER` и `MAIL_FROM_EMAIL`, нужно `MAIL_MAILER` и `MAIL_FROM_ADDRESS` |
| `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `REDIS_CLIENT` | `config/database.php` | Используются только если выбран соответствующий драйвер |
| `AWS_*`, `MEMCACHED_*`, `PAPERTRAIL_*`, `LOG_SLACK_WEBHOOK_URL` | `config/*.php` | Опциональные сервисы |

Обратите внимание: `docker/php/dev.env.example` использует старые имена `FILESYSTEM_DRIVER`, `CACHE_DRIVER`, `MAIL_DRIVER`, `MAIL_FROM_EMAIL`; в Laravel 11 корректны `FILESYSTEM_DISK`, `CACHE_STORE`, `MAIL_MAILER`, `MAIL_FROM_ADDRESS`.

### Проектные переменные

| Переменная | Потребитель | Назначение |
| --- | --- | --- |
| `IS_LANDING` | `config/app.php` → `app.is_landing`; `Config.php`, `Car::landingLink()`, `ReviewsService::setCarId()` | Режим лендинга: выбирается `content.landing` вместо `content`, меняются ссылки на авто и правило показа отзывов без `car_id` |
| `FIX_ALL_VERSIONS_LINK` | `config/app.php` → `app.fix_all_versions_link` | Флаг ссылок на все версии (проектное имя, используется в конфиге) |
| `SMARTSTORAGE_CDN_URL` | `config/services.php` → `services.smartstorage.cdn_url` | Базовый URL SmartStorage CDN (по умолчанию `https://scdn.adsys.me`) |
| `L5_SWAGGER_GENERATE_ALWAYS`, `L5_SWAGGER_CONST_HOST` | `config/l5-swagger.php` | Генерация OpenAPI на лету (dev) и host в спецификации |
| `MANAGER_API_URL` | `config/services.php` → `services.manager.url`; `Config.php`, `ReviewsService.php`, `MonitoringSubscriber` | Базовый URL Manager API (задаётся через `MANAGER_API_URL`) |
| `MANAGER_API_TOKEN` | `config/services.php` → `services.manager.token`; `Config.php`, `ReviewsService.php` | Токен Manager API |
| `IMPORT_SECRET` | `config/services.php` → `services.import.secret`; `ImportController::checkSecret()` | Общий секрет служебных роутов `/backend/take-feed`, `/backend/adv-feed`, `/backend/cc`, `/backend/get-car-id` |
| `AUTH_GUARD`, `AUTH_MODEL`, `AUTH_PASSWORD_BROKER` | `config/auth.php` | Стандартная аутентификация; guard `api` **не определён** |
| `MANAGER_API_TOKEN` в связке с `APP_URL` | `Config.php`, `MonitoringSubscriber` | Идентификация сайта при запросах конфигурации и мониторинга |

Переменные Docker Compose (`NGINX_LOCAL_PORT`, `DB_LOCAL_PORT`, `DB_ROOTPASS`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `SUBNET_IP`, `SUBNET_MASK`, `XDEBUG_*`) описаны в [01-getting-started.md](01-getting-started.md).

## Динамические config-ключи из Manager

Источник — `backend/app/ManagerConfigs/Config.php`, вызывается в `ConfigManagerServiceProvider::boot()`. Все значения кэшируются под `_manager_config_<md5(app.url)>`.

| Ключ `config()` | Источник в ответе Manager | Комментарий |
| --- | --- | --- |
| `info.domain` | Хост `config('app.url')` | Используется в ссылках, кэшах, мониторинге |
| `info.backend_url` | `content.ENV.API_URL` либо `content.landing.ENV.API_URL` для лендинга | Базовый URL бэкенда для CRM-ссылок |
| `info.company.name` | `content.vars.siteName` / `content.landing.vars.site_name` | Название компании |
| `info.company.city_rod`, `info.company.city_pred` | `backend_content.cities.rod/pred` | Подстановки в `{CITY}` / `{CITY_ROD}` |
| `info.credit_rate` | `content.vars.credit.percent` / `landing.vars.credit.percent` | Процент кредита в `{CREDIT_PERCENT}` |
| `info.company.tel-call` | `content.vars.contact.phone` / `landing.vars.contact.phone`, fallback `79111111111` | Далее `AppServiceProvider::phoneFormat()` делает `info.company.tel` |
| `info.fresh_run`, `info.fresh_year` | `backend_content.fresh_run/fresh_year` | Критерии «свежего» авто |
| `info.is_dark` | `frontend_hybrid.THEME.IS_DARK_THEME` | Инверсия логотипов брендов |
| `info.marginality_default` | `backend_content.marginality_default` | Маржинальность по умолчанию |
| `orders.crm_secret` | `backend_content.crm_secret` | Секрет для проверки запросов CRM |
| `orders.crm` | `backend_content.crm_name`, затем `Crm::from(...)` | Enum провайдера CRM |
| `import_cars.afeeds.base_import_url` | `rtrim(config('services.manager.url'), '/') . '/feeds/'` | Префикс URL фида (базовый URL берётся из `MANAGER_API_URL`) |
| `import_cars.afeeds.catalog` | `backend_content.storage_file_path` | Имя каталога/файла фида |
| `import_cars.afeeds.parser` | `Advensys\Corecar\Services\Import\ParseMethods\XMLParse::class` | Класс парсера |

Конфиг `orders.crm` и `orders.crm_secret` перезаписывается дважды (массив `$configData`, затем отдельный `config([...])` после приведения к enum) — это ожидаемое поведение текущего кода.

## Секреты: что ротировать

- **Исторические захардкоженные значения**: токен Manager в `backend/app/ManagerConfigs/Config.php` и `backend/app/Console/Commands/Test.php`, секрет импорта `ImportController::IMPORT_SECRET`, токен в `ReviewsService.php`. На момент аудита часть файлов уже переведена на `MANAGER_API_TOKEN` / `IMPORT_SECRET`, а `Test.php` удалён; однако секреты остаются в истории git и подлежат ротации на стороне Manager и всех сайтов.
- `docker/php/dev.env.example` — шаблон без секретов; `APP_KEY` пустой, сгенерируйте новый для каждого окружения.
- `orders.crm_secret` (приходит из Manager) — секрет, не должен попадать в логи и ответы API.
- `IMPORT_SECRET` проверяется через `hash_equals()` в `ImportController::checkSecret()`; пустое значение конфига всегда означает отказ в доступе.

Ротация: изменить значение в `.env` (и на стороне внешней системы), затем `php artisan optimize:clear`, чтобы сбросить `_manager_config_*`, `_meta_`, `_meta_tags` и кэш фильтров. Дополнительный контекст — [09-known-issues.md](09-known-issues.md).
