# 02. Архитектура обработки запроса

## Точки входа

### HTTP: `public/index.php`

1. `define('LARAVEL_START', microtime(true))` — используется middleware профилирования.
2. Задаются `SITE_BASE_PATH` (корень репозитория) и `BACKEND_BASE_PATH` (`<root>/backend`).
3. Проверяется файл `storage/framework/maintenance.php` (режим обслуживания).
4. Подключается `backend/vendor/autoload.php`.
5. `(require_once backend/bootstrap/app.php)->handleRequest(Request::capture())`.

### CLI: `artisan`

То же самое для консоли: задаёт те же константы (если они ещё не заданы), подключает автозагрузчик и вызывает `handleCommand(new ArgvInput())`.

### `backend/bootstrap/app.php`

Приложение создаётся через `App\Application::configure(basePath: SITE_BASE_PATH)`:

```php
->withRouting(
    web: __DIR__ . '/../routes/web.php',
    commands: __DIR__ . '/../routes/console.php',
    health: '/up',
)
```

- Подключён **только** `web.php`; `cars.php` подключается из `web.php` через `require`. Файлы `api.php`, `reviews.php`, `favorites.php`, `sitemap.php`, `channels.php` на момент аудита удалены из репозитория; в старых окружениях они всё равно не загружаются.
- `console.php` содержит только команду `inspire`; `schedule()` там нет.
- Laravel автоматически регистрирует health-роут `GET /up`.

## Кастомный `App\Application`

`backend/app/Application.php` наследует `Illuminate\Foundation\Application`:

- `__construct()` по умолчанию берёт `SITE_BASE_PATH` как `basePath`.
- `configure()` явно вызывает `useAppPath(BACKEND_BASE_PATH.'/app')`, `useBootstrapPath`, `useConfigPath`, `useDatabasePath`, `useEnvironmentPath(SITE_BASE_PATH)`, `usePublicPath(SITE_BASE_PATH.'/public')`, `useStoragePath(SITE_BASE_PATH.'/storage')`.
- `basePath('app')` дополнительно превращается в `backend/app` (для совместимости части кода).
- `getNamespace()` читает `backend/composer.json` и ищет пространство имён по `autoload.psr-4`.
- `registerBaseServiceProviders()` добавляет `App\Providers\ConfigManagerServiceProvider` **перед** стандартными `EventServiceProvider`, `LogServiceProvider`, `ContextServiceProvider`, `RoutingServiceProvider`.
- `bindPathsInContainer()` повторно задаёт `path`, `path.config`, `path.database`, `path.public`, `path.storage` и bootstrap-путь.

Практический вывод: `base_path()` указывает в корень (там `.env`, `public/`, `storage/`), `app_path()` и `config_path()` — в `backend/`.

## Middleware

В `backend/bootstrap/app.php` через `$middleware->append(...)` добавляются (в порядке выполнения):

1. `App\Http\Middleware\MacrosOverwrite` — для **не-AJAX** ответов подменяет плейсхолдеры в JSON-строке (`{CITY}`, `{BRAND_NAME}`, `{MODEL_NAME}`, `{PRICE}`, `{CREDIT_PERCENT}`, `{YEAR}`, `{RUN}`, параметры техники и т.д.) данными из `payload['data']` и `config('info.*')`. Если ответ содержит исключение или `data` пусто — middleware ничего не меняет.
2. `App\Http\Middleware\Profiling` — вне `APP_ENV=production` (**кроме** `/backend/export/crm`): для ответов HTTP 200 с JSON-объектом добавляет `profiling.response_time` (секунды с `LARAVEL_START`) и `profiling.memory` (пик, форматированный в B/KB/MB/…).
3. `App\Http\Middleware\CheckException` — только в `APP_ENV=production`: перехватывает исключения и ответы со свойством `exception`, пишет их через `report()` и возвращает `{"error": <code>}` со статусом 500.

### CSRF-исключения

`validateCsrfTokens(except: ...)`:

- `/backend/take-feed`
- `/backend/adv-feed`
- `/backend/cc`
- `/backend/get-car-id`

Эти служебные роуты дополнительно защищены секретом `secret` (общая проверка `ImportController::checkSecret()` на основе `config('services.import.secret')` / `IMPORT_SECRET`). Остальные POST-роуты (в том числе `/backend/send/order`) CSRF-проверку проходят.

### Обработка исключений и 404

`withExceptions(...)` задаёт рендер для любого `Throwable`:

- `NotFoundHttpException` → 404, остальные → 500;
- в `APP_ENV=production` сообщение заменяется на `Server Error`, файл/строка добавляются только при `app.debug`;
- 5xx дополнительно логируются через `report()`.

`backend/routes/web.php` завершается:

```php
Route::fallback(function () { abort(404); });
```

Любой несовпавший URI превращается в JSON-404 от обработчика исключений, а не в HTML-страницу Laravel.

## Динамическая конфигурация при boot

`App\Providers\ConfigManagerServiceProvider::boot()` вызывает `(new Config())->setToConfig()` в `try/catch`; при ошибке — `Reporter::report($e, 'critical')`.

`App\ManagerConfigs\Config`:

1. Берёт `md5(config('app.url'))` как часть ключа кэша.
2. `Cache::rememberForever('_manager_config_' . $md5, ...)`: если кэша нет, `Cache::forget('_meta_')` и POST на `{MANAGER_API_URL}/api/get-config` с полями `config_type[]=backend_content|content|frontend_hybrid`, `token` (`config('services.manager.token')`), `domain` (хост из `APP_URL`); тело ответа сохраняется в кэш строкой.
3. `json_decode()` результата и подстановка значений в `config()` (`info.*`, `orders.crm*`, `import_cars.afeeds.*` — таблица в [03-configuration.md](03-configuration.md)).
4. `orders.crm` приводится к enum `Advensys\Orders\Enums\Crm`.
5. Если `_meta_` отсутствует — через `shell_exec(SITE_BASE_PATH.'/artisan app:set-meta-tags > /dev/null 2>&1 &')` фоново запускается команда, после чего в кэш пишется `_meta_ = true`.

Следствия для разработки и поддержки:

- смена `APP_URL` меняет ключ кэша и домен запроса — конфигурация другого сайта не «протечёт», но появится новый набор ключей;
- изменение данных на стороне Manager не видно до `php artisan optimize:clear` (или `POST /backend/cc` с секретом);
- без доступного менеджера и/или правильного `APP_URL` приложение поднимается, но без `info.*`, CRM и адресов фидов;
- выполнение `shell_exec` обязательно (в том числе для фоновой установки мета-тегов).

## Ключи кэша

| Ключ | Где создаётся | Срок | Что хранит |
| --- | --- | --- | --- |
| `_manager_config_<md5(app.url)>` | `app/ManagerConfigs/Config.php` | forever | Сырой ответ Manager API |
| `_meta_` | `Config.php` / `app/Console/Commands/SetMetaTags.php` | forever | Флаг выполненной установки мета-тегов |
| `_meta_tags` | `app/Response/MetaHelper.php` (только `APP_ENV=production`) | forever | Коллекция всех записей `meta` |
| `md5(json_encode($filterData))` | `app/Http/Controllers/FilterController.php` (`list()`) | forever | Данные для фильтров (`FilterService::getListDataForFilters`) |
| `<carType>` (например `new`, `used`) | `FilterController::getAllBrands()` | forever | Список брендов с логотипами |
| `list-for-filter-<car_type>` | Закомментировано в `FilterController::list()` | — | Более старый вариант ключа, сейчас не используется |

Очистка: `php artisan optimize:clear` или `POST /backend/cc`. Обратите внимание, что после очистки `_manager_config_*` при следующем запросе снова будет сброшен `_meta_` и запущена фоновая задача мета-тегов.

## Событийная шина

См. таблицу событий и подписчиков в [00-overview.md](00-overview.md). События синхронные (queue/worker в проекте не используется), обработчики находятся в `backend/modules/corecars/src/Listeners/`.
