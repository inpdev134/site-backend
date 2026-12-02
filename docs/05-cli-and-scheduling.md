# 05. Artisan-команды и планировщик

## Как команды регистрируются

- Команды из `backend/app/Console/Commands/` подхватываются стандартным механизмом Laravel (`withCommands()` в `Application::configure()`).
- `backend/routes/console.php` содержит только `inspire` (через `Artisan::command`).
- Команды модуля регистрируются в `Advensys\Corecar\ServiceProvider::boot()` только при `app()->runningInConsole()`: `parse:update`, `parse:refresh`, `site:init`.
- `App\Providers\ConfigManagerServiceProvider` дополнительно запускает `app:set-meta-tags` фоново через `shell_exec`, а `ImportController` — `parse:update afeeds` через `exec`.

Полный список для текущего кода можно получить командой `php artisan list` из корня проекта.

## Команды приложения (`backend/app/Console/Commands/`)

| Signature | Назначение |
| --- | --- |
| `app:check-feed-urls {--filename=}` | Читает XML из `public/feeds/<filename>` через `Orchestra\Parser\Xml\Facade`, для каждой `<url>` делает HEAD-запрос cURL (таймаут 10 c) и печатает HTTP-код; ошибки (не 200) выводятся как `error`. |
| `app:entry-point-car-id` | Собирает `storage/orders_car_ids.json` по заявкам: сопоставляет `virtual_car_id` из `form_data` с `car_id`, найденным по entry point ( XPath/meta-тег `car-id` или XOR с `crc32(domain)`), добавляет `yclid`. |
| `app:generate-crm-link {--from=}` | Формирует готовую ссылку на `/backend/export/crm` с секретом CRM и датой `--from` (начало дня), используя `info.backend_url`, `route('crm')` и константы провайдера CRM. |
| `makefeed:vk` | Генерирует VK XML-фид из авто с VIN длиной 17, файл `storage/app/public/feeds/feeds/vk_all_<hash>.xml`; изображения — через SmartStorage; VIN частично маскируется. |
| `makefeed:yandex` | Генерирует Яндекс XML-фид из авто с VIN длиной 17, файл `storage/app/public/feeds/feeds/yandex_all_<hash>.xml`; изображения через SmartStorage, VIN частично маскируется. |
| `app:set-meta-tags` | Получает `backend_content.meta` из `Config`, для каждой страницы делает update/insert в таблицу `meta` и пишет кэш `_meta_ = true`. Запускается фоново из `Config::setToConfig()`, если `_meta_` отсутствует. |
| `app:update-reviews` | Вызывает `ReviewsService::update()` (загрузка отзывов из Manager, перезапись таблицы `reviews`). |

Исторически в этом каталоге существовали команды `app:test` (`backend/app/Console/Commands/Test.php`) с отладочным кодом и захардкоженным токеном и команда ретро-отправки заявок. На момент аудита оба файла удалены; в старом окружении это устаревшие команды (см. [09-known-issues.md](09-known-issues.md)).

## Команды модуля `corecars` (`backend/modules/corecars/src/ConsoleCommands/`)

| Signature | Назначение |
| --- | --- |
| `parse:update {resourceName}` | Импорт изменённых авто: загружает ресурс (`afeeds`, `newcars`), удаляет отсутствующие в фиде авто, сохраняет новые/изменённые, вызывает процедуры и обновляет отзывы. Значение `resourceName` — ключ контейнера из `AutoResourcesServiceProvider`. |
| `parse:refresh {resourceName}` | То же, но с принудительным обновлением всех авто (`ParseForcedUpdate` вызывает `parent::handle(true)`). |
| `site:init` | `migrate` + выполнение `backend/modules/corecars/init.sql` (представление `cars_view`, процедура `fill_aggregate_equipment_set`). |

Пример ручного импорта:

```bash
php artisan parse:update afeeds
php artisan parse:refresh afeeds
```

## Прочие команды

| Signature | Источник | Назначение |
| --- | --- | --- |
| `inspire` | `backend/routes/console.php` | Случайная цитата (шаблон Laravel) |
| `optimize:clear`, `migrate`, `key:generate`, `route:list`, `make:test` и др. | Laravel | Стандартные команды фреймворка; `php artisan test` в этом проекте не определён, используйте `php backend/vendor/bin/phpunit --configuration phpunit.xml` |

## Планировщик и фоновые задачи

**Scheduler не реализован.** В `backend/routes/console.php` нет `Schedule::...`, cron-задача `schedule:run` в репозитории не описана. Не следует ожидать автоматического импорта по расписанию.

Как задачи запускаются на самом деле:

1. **Импорт авто** — HTTP-триггер: `POST /backend/take-feed` с `secret` и `mode=update|refresh`; `ImportController::index()` проверяет через `ps aux`, нет ли уже импорта для этого сайта и не больше ли 5 процессов импорта всего, затем `exec(base_path()."/artisan parse:$mode afeeds > /dev/null &")`. Ответ возвращается сразу с пустым JSON (статус 200), дальнейший ход виден в логах и мониторинге.
2. **Мета-теги** — фоново из `Config::setToConfig()`: `shell_exec(SITE_BASE_PATH.'/artisan app:set-meta-tags > /dev/null 2>&1 &')`, если в кэше нет `_meta_`.
3. **Очереди и воркеры не используются.** `config/queue.php` и таблицы `jobs`/`failed_jobs` созданы шаблоном Laravel, но `queue:work`/`queue:listen` в инфраструктуре не описаны; все события обрабатываются синхронно.

Для диагностики фоновых процессов импорта используйте `ps aux | grep '/artisan parse'` на хосте/в контейнере, логи `storage/logs/import.log`, `events.log` и события мониторинга (подробнее — [08-operations.md](08-operations.md)).
