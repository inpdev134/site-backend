# 08. Эксплуатация и диагностика

Раздел для разработчиков и support-инженеров: где смотреть логи, как вручную перезапускать процессы и что проверять при типовых симптомах. Все команды выполняются из корня репозитория.

## Логи

Каналы заданы в `backend/config/logging.php`, запись идёт в `storage/logs/` (корень проекта):

| Канал | Файл | Уровень | Что туда пишут |
| --- | --- | --- | --- |
| `default` / `stack` / `single` | `laravel.log` | debug | Общие сообщения Laravel |
| `critical` | `critical-YYYY-MM-DD.log` (daily, 14 дней) | critical | Ошибки загрузки конфигурации Manager, фатальные ошибки контроллеров |
| `import` | `import-YYYY-MM-DD.log` | error | Ошибки импорта, сохранения авто, отзывов |
| `events` | `events-YYYY-MM-DD.log` | error | Ошибки подписчиков событий и мониторинга |
| `orders` | `orders-YYYY-MM-DD.log` | error | Ошибки приёма заявок |
| `adv_feed` | `adv_feed-YYYY-MM-DD.log` | error | Ошибки генерации рекламных фидов |
| `site` | `site-YYYY-MM-DD.log` | error | Ошибки общих запросов сайта |
| `reviews` | `reviews-YYYY-MM-DD.log` | error | Зарезервирован для отзывов |

`App\Exceptions\Reporter::report($e, $channels)` пишет в один или несколько каналов, добавляя в контекст `context()` исключения и сам объект exception; ошибки логирования гасятся через `report($e)`.

Полезные команды:

```bash
tail -f storage/logs/import-*.log
tail -f storage/logs/events-*.log
tail -f storage/logs/critical-*.log
ps aux | grep '/artisan parse' | grep -v grep
```

## Мониторинг и события

`MonitoringSubscriber` отправляет в Manager события `start_prepare_feed`, `finish_prepare_feed`, `start_update_cars`, `finish_update_cars`, `delete_cars`, `adv_feed_generated` и `error`. При недоступности Manager исключение перехватывается и пишется в `events-YYYY-MM-DD.log` — импорт продолжается. Отзывы в мониторинг **не попадают** (обработчик есть, но не подписан).

## Основные сценарии

### 1. Импорт склада

```bash
# Запуск (обычно вызывается внешним планировщиком/sites)
curl -X POST "https://<site>/backend/take-feed" -d "secret=<IMPORT_SECRET>&mode=update"
# mode=refresh (в body, не в query) — принудительное обновление всех авто
```

`ImportController::index()` проверяет `ps aux`, не идёт ли уже импорт этого сайта, и не превышено ли 5 параллельных процессов импорта; при занятости отдаёт `409 {"error":"busy"}`. Запуск：`exec(base_path()."/artisan parse:$mode afeeds > /dev/null &")` — вывод команды в `/dev/null`, поэтому единственный источник хода импорта — логи и события мониторинга.

Внутри `parse:update afeeds` / `parse:refresh afeeds`:

1. `AFeeds::loadCarInfo()` скачивает XML, парсит его и готовит DTO (события `ParseFeedEvent`).
2. `ImportService::deleteCars()` удаляет авто, исчезнувшие из фида (`UpdateCarsEvents('delete')`).
3. `ImportService::saveCarsData()` обновляет/создаёт авто, вызывает `fill_aggregate_equipment_set()` и `fill_virtual_view()`, обновляет отзывы (`UpdateCarsEvents('start'/'updated'/'aggregate_eq'/'success'/'error')`).
4. `CacheClearSubscriber` на `start`/`success`/`delete` вызывает `optimize:clear`.

Если импорт «завис»: проверьте `ps aux`, лог `import-YYYY-MM-DD.log`, доступность Manager и БД AutoDB, наличие процедур `fill_virtual_view()` / `fill_aggregate_equipment_set()`.

### 2. Отзывы

```bash
php artisan app:update-reviews
```

`ReviewsService::update()` в транзакции удаляет все отзывы с `source_id > 0` и вставляет новые порциями по 10. При любой ошибке — `rollBack`, запись в `import-YYYY-MM-DD.log` и событие `ReviewsUpdateEvent('error')` (без подписчика). Изображения копируются в `/var/www/sites/reviews/`. Для лендинга отзывы без привязки к авто отбрасываются.

### 3. Мета-теги и кэш

```bash
php artisan app:set-meta-tags
php artisan optimize:clear
curl -X POST "https://<site>/backend/cc?secret=<IMPORT_SECRET>"
```

После изменения конфигурации на стороне Manager нужно сбросить `_manager_config_*`: кэш бесконечный. Сброс `_meta_` на следующем запросе приведёт к фоновому перезапуску `app:set-meta-tags`, а сброс `_meta_tags` — к повторной загрузке всех масок из БД. Вне `APP_ENV=production` `_meta_tags` не используется.

### 4. CRM-выгрузка

```bash
php artisan app:generate-crm-link --from="2025-01-01"
```

Ссылка содержит секрет в строке запроса — не публикуйте её в логах и тикетах без необходимости. Метод (`GET`/`POST`) и имена параметров зависят от провайдера CRM (таблица в [07-integrations.md](07-integrations.md)). Повторная выдача с той же датой вернёт те же заявки: провайдеры фильтруют только по `created_at`, а не по `status`. Передавайте дату последней успешной выгрузки (`from` / `last_request_date`), иначе CRM получит дубли.

### 5. Health-check и ошибки

- `GET /up` — встроенный health Laravel, не проверяет БД и Manager.
- Все остальные несовпавшие URI попадают в `Route::fallback()` → `abort(404)` и превращаются в JSON `{"message": ...}` со статусом 404.
- В `APP_ENV=production` `CheckException` возвращает `{"error": <code>}` со статусом 500; детали (`file`, `line`) добавляются только при `APP_DEBUG=true`.

## Типовые проблемы

| Симптом | Что проверить |
| --- | --- |
| `/backend/init` отдаёт пустые `info`/`crm` | `APP_URL`, доступность Manager API (`MANAGER_API_URL`), `MANAGER_API_TOKEN`, `storage/logs/critical-*.log`, ключ `_manager_config_<md5>` |
| `{"error":"busy"}` на `/backend/take-feed` | `ps aux | grep '/artisan parse'`, число параллельных процессов ≥ 5, застрявший импорт |
| Импорт падает на процедуре | `SHOW PROCEDURE STATUS LIKE 'fill%'` в БД; процедуры `fill_virtual_view()` нет в репозитории |
| Маски/подстановки остаются в ответе (`{CITY}` и т.п.) | `config('info.*')`, Response `MacrosOverwrite` применяется только к не-AJAX-запросам, кэш `_meta_tags` |
| Заявка не принимается (400) | обязательность `name` и `phone` (min 18 символов), лимит 2 заявки в день с клиента/телефона в `APP_ENV=production`, лог `orders-YYYY-MM-DD.log` |
| Заявка не уходит в CRM | `orders.crm`, `orders.crm_secret`, METHOD провайдера, `status` в `form_data`, дата `from` |
| Фиды не обновляются | команды `makefeed:vk` / `makefeed:yandex`, диск `feeds`, симлинк `public/feeds`, лог `adv_feed` |
| Отзывы не видны на сайте | привязка `car_id` в `ReviewsService::setCarId()`, симлинк `public/reviews`, режим `IS_LANDING` |
| Тесты/линтер не запускаются | `backend/vendor` должен быть установлен; конфиг PHPUnit и пути см. [09-known-issues.md](09-known-issues.md) |

## Резервные копии и миграции

- Перед миграцией `2025_04_10_161818_create_cars_view_table.php` (`DROP VIEW virtual_view` → `CREATE TABLE virtual_view LIKE cars`) сделайте бэкап: откат (`down()`) дропает не ту таблицу — см. [09-known-issues.md](09-known-issues.md).
- `docker/prepare.dev.sh` при запуске выполняет `docker compose down --volumes`, то есть **удаляет том с данными MySQL**. Не используйте его на окружении с ценными данными.
- `site:init` повторно применяет `init.sql` (`DROP VIEW IF EXISTS cars_view`, пересоздание `fill_aggregate_equipment_set()`) — это безопасно для процедуры, но удаляет представление `cars_view`, если оно используется внешними системами.
