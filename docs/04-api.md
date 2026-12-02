# 04. HTTP API

## Swagger UI (l5-swagger)

Пакет `darkaonline/l5-swagger` установлен в vendor и подключён через `backend/config/l5-swagger.php` (аннотации сканируются в контроллерах/DTO/Enums, где уже есть OpenAPI-атрибуты; сервисные классы исключены, чтобы генерация не падала на неполном vendor).

```bash
php artisan l5-swagger:generate        # сгенерировать storage/api-docs/api-docs.json
```

UI по умолчанию доступен по маршруту `/api/documentation` (если пакет зарегистрирован). Для актуализации на каждом запросе в dev: `L5_SWAGGER_GENERATE_ALWAYS=true`. Хост в спецификации: `L5_SWAGGER_CONST_HOST` (по умолчанию `APP_URL`).

> Существующие аннотации частично расходятся с реальными роутами/параметрами — см. раздел «Состояние OpenAPI-аннотаций» ниже.

## Что реально зарегистрировано

`backend/bootstrap/app.php` подключает только `backend/routes/web.php` и `backend/routes/console.php`, плюс health-роут `/up`. `web.php` включает `backend/routes/cars.php`; `backend/modules/orders/src/routes.php` загружается в `Advensys\Orders\ServiceProvider::boot()`. Файлы `backend/routes/api.php`, `reviews.php`, `favorites.php`, `sitemap.php`, `channels.php` на момент аудита **удалены**; в старых окружениях они не подключены и роутов не дают.

Все прикладные роуты находятся под префиксом `backend/` (кроме `/up`, `/api/documentation`, l5-swagger-маршрутов и fallback).

| Метод | URI | Контроллер / действие | Имя | Авторизация / middleware |
| --- | --- | --- | --- | --- |
| GET | `/up` | встроенный health-check Laravel | — | нет |
| POST | `/backend/get-car-id` | `App\Http\Controllers\CarsController::getCarIdFromFrontendLink` | `get-car-id` | CSRF-исключение; `secret` (`IMPORT_SECRET`) |
| POST | `/backend/take-feed` | `Advensys\Corecar\Controllers\ImportController::index` | `take-feed` | CSRF-исключение; `secret`; `mode=update\|refresh` |
| POST | `/backend/adv-feed` | `ImportController::advFeed` | `adv-feed` | CSRF-исключение; `secret` |
| POST | `/backend/cc` | `ImportController::clearCache` | `clear-cache` | CSRF-исключение; `secret`; вызывает `optimize:clear` |
| GET | `/backend/init` | `App\Http\Controllers\InitController::index` | `init` | нет |
| GET | `/backend/counters` | `InitController::getCounters` | `counters` | нет (заглушка: метрика = 0) |
| GET | `/backend/reviews` | `App\Http\Controllers\ReviewsController::index` | `reviews` | нет |
| GET | `/backend/reviews/{car_id}` | `ReviewsController::reviewsByCarId` | `reviews-by-car-id` | нет |
| GET | `/backend/meta` | Closure → `App\Response\Meta::get()` | — | нет |
| GET | `/backend/count-fresh-by-car-id/{car_id}` | `CarsController::countFreshByCarId` | `car.count-fresh-by-car-id` | нет |
| GET | `/backend/related/{related_car_type}/{car_id}` | `CarsController::relatedCars` | `car.related_cars` | нет; типы `used`, `virtual`, `model-version` |
| GET | `/backend/new-cars/model-version/{model_version_key}` | `CarsController::modelVersionForVirtual` | `car.model_version` | нет |
| GET | `/backend/filter` | `App\Http\Controllers\FilterController::result` | `car.filter` | нет |
| GET | `/backend/brands` | `FilterController::getAllBrands` | `car.all_brands` | нет |
| GET | `/backend/filter-option` | `FilterController::list` | `car.list-for-filter` | нет |
| GET | `/backend/{car_type}/filter` | `FilterController::result` | `car.filter-route-param` | нет |
| GET | `/backend/{car_type}/brands` | `FilterController::getAllBrands` | `car.all_brands-route-param` | нет |
| GET | `/backend/{car_type}/filter-option` | `FilterController::list` | `car.list-for-filter-route-param` | нет |
| GET | `/backend/{car_type}/car-page/{id}` | `CarsController::index` | `car.car_page` | нет |
| POST | `/backend/send/order` | `Advensys\Orders\Http\Controllers\OrderController::__invoke` | `web.order` | Отключено шифрование cookie (`withoutMiddleware(EncryptCookies::class)`), CSRF-проверка сохраняется; валидация `name`, `phone` |
| GET **или** POST | `/backend/export/crm` | `Advensys\Orders\Http\Controllers\CrmController::export` | `crm` | Секрет CRM в параметре (`secret` / `token`), `from` / `last_request_date`; метод зависит от провайдера |
| ANY | fallback | `abort(404)` | — | JSON-404 |

Итог в текущей версии: **21 прикладной роут + `/up` + fallback + 4 l5-swagger-маршрута = 27**. Точный список для конкретного окружения: `php artisan route:list` (метод `/backend/export/crm` зависит от `orders.crm`, который приходит из Manager).

## Формат ответа

Большинство GET-ответов каталога формируется в `App\Http\Controllers\Controller::extractData()`:

```json
{
  "data": [ ... ],
  "countAll": 123,
  "skip": 0,
  "limit": 8,
  "meta": { "h1": "...", "title": "...", "description": "..." }
}
```

- `skip` и `limit` читаются из query; `limit` по умолчанию 8, `offset = limit * skip`.
- `meta` — результат `Meta::get()` (`MetaHelper` ищет страницу по параметру `meta` и маске из таблицы `meta`); если параметр не передан — `null`.
- `/backend/filter-option` (`FilterController::list`) отдаёт только `{"data": {...}}`, где внутри `models`, `generations`, `engine_type`, `transmission`, `drive`, `aggregate_values`.
- `/backend/reviews/{car_id}` отдаёт `data`, `countAll`, `skip`, `limit` (без `meta`).
- `/backend/send/order` отдаёт `{"data": {"order_id": ..., "can_send_goal": true}}`; ошибки валидации/дублей — `{"error": ...}` со статусом 400; прочие ошибки пишутся в канал `orders` и тоже возвращают 400.
- `/backend/export/crm` отдаёт массив заявок (`getExportData()` провайдера); после успешной выдачи статус заявок меняется на `exported`.
- Служебные `/backend/take-feed`, `/backend/adv-feed`, `/backend/cc` при успехе возвращают пустой JSON; при занятом импорте — `{"error":"busy"}` со статусом 409.
- Вне `APP_ENV=production` `Profiling` добавляет ключ `profiling` (`response_time`, `memory`) только в ответы HTTP 200, у которых тело является JSON-объектом, кроме `/backend/export/crm`. В продакшене профилирование отключено.

`MacrosOverwrite` для не-AJAX-запросов подставляет в уже сформированный JSON текстовые макросы (`{CITY}`, `{BRAND_NAME}`, `{MODEL_NAME}`, `{PRICE}` и др.), поэтому работа API зависит от `config('info.*')`, полученного от Manager.

## Псевдотипы `car_type`

`AppServiceProvider::register()` при разрешении контроллера `App\Http\Controllers\Controller` определяет `car_type` из параметра роута или query и подбирает `FilterHandler`:

| Значение | Фильтр | Модель |
| --- | --- | --- |
| `new` | `virtual` (кроме роута `car.car_page`) | `App\Filters\VirtualFilters` → `virtual_view` |
| `used` | `not_virtual` | `App\Filters\CarFilters` → `cars` |
| `fresh` | на деле `hot_offer`: значение заменяется до `match`, ветка `fresh` недостижима | `CarFilters` |
| `hot_offer` | `hot_offer` | `CarFilters` |
| `all` | без дополнительного фильтра | `CarFilters` |
| `new` + `car.car_page` | `virtual` | `CarFilters` |

Суффикс `-cars` (например `used-cars`) отрезается. Неизвестное значение → исключение. Временный маппинг `fresh → hot_offer` находится в `backend/app/Filters/CarTypeFilterResolver.php` (с комментарием «Временное правило»); `AppServiceProvider` только вызывает этот resolver. Если `car_type` не передан, используется `CarFilters` без предустановленных фильтров. Параметр `detailed=1` включает расширенные данные (в том числе `equipment_items`) и удаляется из query.

## Секрет служебных роутов

`ImportController::checkSecret()` (`backend/modules/corecars/src/Controllers/ImportController.php`) сравнивает `secret` из запроса с `config('services.import.secret')` через `hash_equals()`. Пустое значение конфига или расхождение → `abort(403)`. Проверка используется в `/backend/take-feed`, `/backend/adv-feed`, `/backend/cc` и `/backend/get-car-id`. Ранее в коде был константный секрет `IMPORT_SECRET`; он подлежит ротации (см. [03-configuration.md](03-configuration.md)).

## Динамический метод `/backend/export/crm`

В `backend/modules/orders/src/routes.php` метод роута вычисляется во время загрузки роутов:

```php
$crmProviderClass = config('orders.crm')?->providerClass();  // enum приходит из Manager
$crmProviderClass ??= AcrmV1::class;
$method = $crmProviderClass::METHOD;
Route::$method('export/crm', [CrmController::class, 'export'])->name('crm');
```

| Провайдер | `METHOD` | Параметр секрета | Параметр даты |
| --- | --- | --- | --- |
| `AcrmV1` | GET | `secret` | `from` |
| `Crm::ACRM_V2` | GET (fallback `AcrmV1`) | `secret` | `from` |

Секрет сверяется с `config('orders.crm_secret')` в конструкторе провайдера. Для генерации готовой ссылки используйте `php artisan app:generate-crm-link --from="2025-01-01"`.

## OpenAPI: осторожно, описание устарело

В коде встречаются аннотации двух стилей одновременно: docblock `@OA\*` (`backend/app/Http/Controllers/Controller.php`, `FilterController.php`) и PHP-атрибуты `#[OA\...]` (`OrderController.php`, `FormDataDto.php`, `UtmDTO.php`, `CarTypeEnum.php`). Пути в аннотациях не совпадают с реальными:

| В аннотации | Реальный роут |
| --- | --- |
| `@OA\Get(path: "/filter-data")` | `/backend/filter`, `/backend/{car_type}/filter` (контроллер `FilterController::result`) |
| `@OA\Get(path: "/list-for-filter")` | `/backend/filter-option`, `/backend/{car_type}/filter-option` |
| `@OA\Get(path: "/filter/get-all-brands")` | `/backend/brands`, `/backend/{car_type}/brands` |
| `@OA\Get(path: "/init")` | `/backend/init` |
| `@OA\Post(path: "/order")` | `/backend/send/order` |

Воспроизводимая команда генерации (если нужно проверить описание, а не реальные роуты):

```bash
php artisan l5-swagger:generate
```

Результат пишется в `storage/api-docs/api-docs.json`. Аннотации устарели, поэтому сгенерированный результат не следует использовать как источник истины без сверки с `php artisan route:list`.
