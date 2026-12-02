# 06. Модель данных

База — MySQL 8.0 (`backend/config/database.php`). Часть таблиц создаётся миграциями репозитория, часть — внешними пакетами или вручную; для части legacy-объектов миграций в репозитории нет.

## Каталог автомобилей

### `cars`

Основная таблица создаётся `backend/modules/corecars/migrations/2020_09_28_140415_create_cars_table.php`, модель — `Advensys\Corecar\Models\Car`.

- `car_id` — строковый первичный ключ; в `init.sql` для `cars_view` вычисляется как `LOWER(HEX(CRC32(source_name + source_id)))`.
- `type` — enum `moulage`, `real`, `virtual`; отдельными колонками идут `hot_offer` boolean (миграция 2024-09-03), `adv_marginality` (2024-09-20); `model_name_displayed`, `brand_name_ru`, `model_name_ru` (2024-05/06).
- Справочные ключи `brand`, `model`, `generation`, `modification`, `equipment_set`, `body` хранятся в кодировке `latin1`/`latin1_bin`; `car_id` переведён в `latin1_bin` миграцией 2024-08-20; `edition` — `utf8mb4_unicode_ci` (2024-10-23).
- JSON-поля `images`, `colors`, `gallery`; технические характеристики генерируются из `AutoDB\Enums\TechDetailsTitle` (enum из приватного пакета).
- `source_name` + `source_id` — уникальный ключ, источник импорта; `source_update_date` — дата обновления в источнике (используется инкрементальным импортом).
- Цены `base_price`/`price`, пробег `run`, год `year`, VIN, цвет, владельцы и т.д.
- Индексы 2025 года: `modification`, `equipment_set`, `(model_version_key, modification, equipment_set)`, `(model_version_key, modification)`, `(model_version_key, equipment_set)`.

Связи: `reviews.car_id` ссылается на `cars.car_id` (`nullOnDelete`, `cascadeOnUpdate`), `form_data` хранит `car_id` внутри JSON `data` (в `FormDataDto` обогащается данными авто по site `car_id`), `aggregate_equipments_set` связывается через `model_version_key` + `equipment_set_key`.

### `virtual_view`

- Первоначально — представление (`backend/modules/corecars/migrations/2024_05_30_173128_create_virtual_view.php`): `ROW_NUMBER() OVER (PARTITION BY model_version_key ORDER BY price ASC)`, оставляется `rn = 1` — самая дешёвая виртуальная версия каждого `model_version_key`.
- С 2025 года (`backend/database/migrations/2025_04_10_161818_create_cars_view_table.php`) — **таблица** `CREATE TABLE virtual_view LIKE cars` с дополнительной колонкой `rn SMALLINT UNSIGNED DEFAULT 1 AFTER updated_at`; представление дропается, таблица заполняется вызовом `CALL fill_virtual_view()`.
- Модель `Advensys\Corecar\Models\VirtualView` наследует `Car`, использует trait `ViewTrait`, запрещающий `save()`/`update()`/`delete()` (только чтение).
- Используется в `App\Filters\VirtualFilters` и `CarsService::getAllBrands()`.

**Важно:** процедура `fill_virtual_view()` в репозитории отсутствует — есть только два вызова (`ImportService::saveCarsData()` и миграция 2025_04_10_161818). Её нужно создать/перенести вручную в целевой БД, иначе миграция и импорт авто завершатся ошибкой.

### `aggregate_equipments_set`

Таблица из `backend/modules/corecars/migrations/2023_12_27_133226_create_aggregate_equimpents_set_table.php`: первичный ключ `(model_version_key, equipment_set_key)`, JSON `equipment_items`. Заполняется процедурой `fill_aggregate_equipment_set()` из `backend/modules/corecars/init.sql` (вызывается в конце импорта при наличии данных). Используется в `CarsService::getFilteredData()`/`relatedVersions()` для подстановки `equipment_items` в `"detailed"`-ответах.

### `reviews`

Таблица создаётся `backend/database/migrations/2024_08_20_145000_create_reviews_table.php` (сначала `DROP TABLE IF EXISTS reviews`):

- `source_id` — первичный ключ (ID из Manager);
- `car_id` — `latin1_bin`, внешний ключ на `cars.car_id`;
- `version_id`, `car_name`, `client_name`, `image`, `image_preview`, `published_at`, `content`, `video`, `timestamps`.

`ReviewsService::update()` в транзакции удаляет все строки с `source_id > 0` и вставляет новые порциями по 10 (данные приходят из Manager); изображения копируются в `/var/www/sites/reviews/`, а `config/filesystems.php` делает симлинк `public/reviews` на этот каталог. Модель — `Advensys\Corecar\Models\Review`.

## Контент и заявки

### `meta`

`backend/database/migrations/2023_04_18_175211_create_meta_table.php`: `page` (PK), `mask` (unique), `title`, `description`, `h1`. Записи приходят из Manager и сохраняются командой `app:set-meta-tags`. `App\Response\MetaHelper` ищет подходящую страницу по `mask` (шаблоны `{BRAND}`, `{MODEL}`, `{MODEL_VERSION_KEY}`, `{CAR_USED_ID}`, `{YEAR}`), в `APP_ENV=production` кэширует всю таблицу под `_meta_tags`.

### `clients` и `form_data`

`backend/modules/orders/migrations/2020_09_28_143529_create_clients_table.php` + `2024_03_29_144814_change_clients_table.php`:

- `clients`: `id`, `ym_client_id` (было `ym_id`), `referer`, `entry_point`, `ip`, `timestamps`; поле `cookie_token` удалено миграцией 2024-03-29.
- Модель `Advensys\Orders\Models\ClientInfo` работает с таблицей `clients`; `firstOrCreate` идёт по `ym_client_id`.

`form_data` (`2020_09_28_144814_create_form_data_table.php`), модель `Advensys\Orders\Models\FormData`:

- `id`, `client_id` (FK → `clients.id`, `cascadeOnDelete`), `name`, `phone`, `data` (MySQL `JSON` с полями `FormDataDto`; в миграции `jsonb()`, в MySQL 8 это `JSON`), `order_type`, `form_type`, `status` (`received`/`exported`), `timestamps`, `softDeletes`.
- Для каждого поля `FormDataDto` создаётся **виртуальная (generated) колонка** `virtual_<field>`: `data->>"$.<field>"`, а для boolean — `IF(data->>"$.<field>" = 'true', TRUE, FALSE)`. Это даёт `FormData::$virtual_referer`, `$virtual_entry_point`, `$virtual_price`, `$virtual_car_id` и т.д.; новые поля DTO требуют новой миграции.
- cast'ы: `data`/`page_route_params` → `array`, `order_type`/`form_type` → enums из `config('orders.*')`, `utm` → `Advensys\Orders\Casts\UtmCast` (устаревший casting, помечен TODO).
- CRM-провайдеры выбирают строки по `created_at >= from` и выставляют `status='exported'` после успешной выдачи; `OrderService::checkCanSendGoal()` смотрит дубли за 7 дней.

## Общие таблицы Laravel

Создаются миграциями `backend/database/migrations/0001_01_01_*`:

- `users`, `password_reset_tokens`, `sessions` (модель `App\Models\User`; дубль `Advensys\Corecar\Models\User` удалён в ходе аудита);
- `cache`, `cache_locks`;
- `jobs`, `job_batches`, `failed_jobs` (очередь и воркер в проекте не эксплуатируются).

## Legacy-объекты

Эти объекты встречаются в коде/истории, но их нет среди активных миграций репозитория:

| Объект | Где встречается | Статус |
| --- | --- | --- |
| `cars_view` | `backend/modules/corecars/init.sql`, `Redirect`-подобный старый код | Представление из `init.sql`, текущим кодом не используется; миграция 2025-04-10 дропает `virtual_view`, но в `down()` дропает `cars_view` (ошибка) |
| `filter_aggregate` | `Advensys\Corecar\Models\FilterAggregateView` | Устаревшая view-модель с `ViewTrait` |
| `filter_list` | `Advensys\Corecar\Models\FilterListData` | Устаревшая view-модель, сейчас данные считаются через `FilterService` |
| `cars_redirect` | `Advensys\Corecar\Models\Redirect` | Модель для старых редиректов, миграции нет |
| `reviews_images_comparison` | Миграции 2024-06-19 (создание) и 2024-08-20 (удаление), модель `App\Models\ReviewImagesComprasion` | Таблица удалена; модель удалена в ходе аудита |

## SQL-файлы и процедуры

`backend/modules/corecars/init.sql` применяется `php artisan site:init`:

- `DROP VIEW IF EXISTS cars_view; CREATE VIEW cars_view AS ...` — старый aggregates-запрос с JOIN-ами на `autodb.*` и `cars_used`;
- `DROP PROCEDURE IF EXISTS fill_aggregate_equipment_set; CREATE PROCEDURE fill_aggregate_equipment_set() ...` — пересобирает `aggregate_equipments_set` из `autodb.equipments_set_items` / `autodb.equipments_items`.

Процедура `fill_virtual_view()` вызывается из кода, но в `init.sql` и во всём репозитории её definition отсутствует — см. выше.

Дополнительные SQL-шаблоны (не procedures, а файлы с плейсхолдерами) лежат в `backend/modules/corecars/queries/`: `version_data.sql`, `RelatedUsed/related_used.sql`, `RelatedModelVersion/related_model_version.sql`, `RelatedByVirtual/*.sql`. Их читает `CarsService` и `ImportService`, подставляя `{CAR_ID}`, `{MODEL_VERSION_KEY}`, `{RUN}`, `{YEAR}` и т.д. вручную.
