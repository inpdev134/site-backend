# 07. Интеграции

Все внешние вызовы делаются синхронно (очереди и воркеры в репозитории не описаны). Токены читаются из `.env` через `backend/config/services.php`; секреты по умолчанию пустые — при отсутствии секретов интеграции просто недоступны или отвечают отказом.

## 1. Manager API

Центральная внешняя система: отдаёт конфигурацию сайта, отзывы, фид складских остатков, мета-теги и принимает события мониторинга.

| Направление | Адрес | Кто вызывает | Параметры |
| --- | --- | --- | --- |
| Конфигурация сайта | `POST {MANAGER_API_URL}/api/get-config` | `App\ManagerConfigs\Config` (из `ConfigManagerServiceProvider::boot()`) | `config_type[]=backend_content,content,frontend_hybrid`, `token` (`MANAGER_API_TOKEN`), `domain` (хост из `APP_URL`) |
| Складской фид | `{MANAGER_API_URL}/feeds/` + `import_cars.afeeds.catalog` из конфига | `Advensys\Corecar\Services\Import\AutoResources\AFeeds` через `Orchestra\Parser` (`XMLParse`) | базовый адрес подставляется в `Config::setToConfig()` |
| Отзывы | `POST {MANAGER_API_URL}/api/get-reviews` | `Advensys\Corecar\Services\ReviewsService::update()` | `token`, `domain`, `limit=no-limit` |
| Мета-теги | часть ответа `get-config` → `backend_content.meta` | `app:set-meta-tags` | сохраняются в таблицу `meta` |
| Мониторинг | `POST {MANAGER_API_URL}/api/monitoring/<event>` | `Advensys\Corecar\Listeners\MonitoringSubscriber` | `payload`, `domain` |

Имена событий мониторинга: `start_prepare_feed`, `finish_prepare_feed`, `start_update_cars`, `finish_update_cars`, `delete_cars`, `adv_feed_generated`, `error`. Обработчик отзывов (`reviews_updated`) в классе есть, но не подписан — см. [09-known-issues.md](09-known-issues.md).

Ответ `get-config` кэшируется **бесконечно** под ключом `_manager_config_<md5(APP_URL)>`; сброс — `php artisan optimize:clear` или `POST /backend/cc`. Подстановка в `config()` описана в [03-configuration.md](03-configuration.md).

## 2. AutoDB (приватный пакет `advensys/autodb`)

Справочник марок/моделей/комплектаций и технических характеристик. Подключается через `AutoDB\ServiceProvider`, соединение задаётся `config('autodb.autodb_connection')` (значение приходит из конфига пакета).

Где используется:

- `ImportService::saveCarsData()` — SQL-шаблон `backend/modules/corecars/queries/version_data.sql`, запрос цветов `autodb.colors`, галерея `AutoDB\Models\Gallery`;
- `ReviewsService::setCarId()` — `AutoDB\Models\Version` для сопоставления отзыва с авто по `model_version_key` + `modification_key` + `equipment_set_key`;
- `InitController` — `AutoDB\Enums\TechDetailsTitle` для списка перечислений технических характеристик;
- `AdvertFeedService` — enums `ColorsEnum`, `EngineTypeEnum`, `TransmissionEnum` (подписи и цвета);
- процедура `fill_aggregate_equipment_set()` из `init.sql` читает `autodb.equipments_set_items` / `autodb.equipments_items`.

Импорт требует доступности БД AutoDB: если `version_data.sql` не вернул строку, авто пропускается с событием `UpdateCarsEvents('error')` и записью в лог `import`.

## 3. SmartStorage

Хранилище и CDN изображений, приватный пакет `advensys/smart-storage`. Базовый CDN задаётся `SMARTSTORAGE_CDN_URL` (`config/services.php` → `services.smartstorage.cdn_url`).

- `ImportService::prepareImages()` получает `SmartStorageClient::getObjectId($uuid, StorageFlag::CAR|REAL|MOULAGE)` и для каждого размера из `ImageSizesEnum` строит URL вида `{SMARTSTORAGE_CDN_URL}/<domain>/<crypt>.<ext>`.
- `Advensys\Corecar\Services\Import\WatermarkUrlBuilder` добавляет бит `CommandsEnum::WATERMARK`, если домен сайта есть в `backend/config/watermark.php` (список из ~35 доменов). Источник конфига — `config('watermark')`.
- `FilterController::getAllBrands()` строит URL логотипов брендов с флагом `LOGO`, плюс `INVERT_COLOR` при `config('info.is_dark')`.
- `AdvertFeedService` берёт готовые URL из полей `images`/`colors` авто.

Диск `feeds` (`backend/config/filesystems.php`) указывает в `storage/app/public`; симлинки: `public/feeds` → `storage/app/public/feeds`, `public/reviews` → `/var/www/sites/reviews/`. Права на эти каталоги должны быть у PHP-FPM пользователя.

## 4. CRM (экспорт заявок)

Провайдер выбирается из `config('orders.crm')` (enum `Advensys\Orders\Enums\Crm`, приходит из Manager), реализация — `CrmProviderInterface`.

| Значение `crm_name` | Класс | METHOD | Секрет | Дата | Формат полей |
| --- | --- | --- | --- | --- | --- |
| `acrm:v1` | `AcrmV1` | GET | `secret` | `from` | тип заявки, дата, IP, телефон, referer, entry_point, цена, `ym_client_id`, `site_car_id`, `car_id`, ссылка на авто, UTM, `page_route` |

Секрет сверяется с `config('orders.crm_secret')` простым `!==` в конструкторе провайдера (`hash_equals()` там нет). После успешной выдачи выбранные заявки получают `status='exported'`. Ссылку с уже подставленными секретом и датой выдаёт `php artisan app:generate-crm-link --from="2025-01-01"`.

## 6. Рекламные фиды

`POST /backend/adv-feed` (секрет `IMPORT_SECRET`) принимает `car_ids`, `feed_name`, `all_versions`, `images` и вызывает `AdvertFeedService`; хост фида берётся из реального HTTP-запроса (`$request->getHost()`), отдельный `host`-параметр не читается:

- `generateFeed()` — XML формата `<data><cars><car>…</car></cars></data>` в `storage/app/public/feeds/feeds/<feed_name>.xml`; при успехе рассылает `AdvFeedEvents('success')` с URL и количеством авто, при ошибке — `AdvFeedEvents('error')`, лог `adv_feed` и HTTP 500.
- `generateYmlFeed()` — YML (`yml_catalog`, категория 90418) в `storage/app/public/feeds/feeds/<feed_name>.yml.xml`; событий не рассылает.
- Для домена `vaz-21.ru` действует отдельное правило скидок: максимум 39% от `base_price`, остаток делится на три канала (`credit_discount`, `insurance_discount`, `tradein_discount`).
- Для виртуальных авто вместо галереи берётся картинка из `images[source_id]` (пришла из Manager) или первый цвет; `vin`/`run`/год не выводятся.

Готовые XML-фиды для площадок создаются командами `makefeed:vk` и `makefeed:yandex` (только авто с 17-символьным VIN, изображения через SmartStorage). Проверить доступность URL внутри фида можно командой `app:check-feed-urls --filename=<file>`.

## 7. Мета-теги и подстановки

- `app:set-meta-tags` читает `backend_content.meta` из ответа Manager и делает update/insert в таблицу `meta`, затем пишет кэш `_meta_`.
- `App\Response\MetaHelper` (singleton, фасад `Meta`) ищет маску по URL из query-параметра `meta`: сначала точное совпадение, затем регулярки с плейсхолдерами `{BRAND}`, `{MODEL}`, `{MODEL_VERSION_KEY}`, `{CAR_USED_ID}`, `{YEAR}`. В `APP_ENV=production` список масок кэшируется в `_meta_tags`.
- `App\Http\Middleware\MacrosOverwrite` для не-AJAX-запросов подставляет текстовые макросы в уже сформированный JSON (`{CITY}`, `{CITY_ROD}`, `{COMPANY_NAME}`, `{BRAND_NAME}`, `{MODEL_NAME}`, `{PRICE}`, `{CREDIT_PERCENT}`, `{YEAR}`, `{RUN}`, `{DISPLACEMENT}`, `{POWER}`, `{TRANSMISSION}` и др.). Если `config('info.*')` не загружен, в ответе останутся пустые подстановки.
