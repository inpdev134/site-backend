# 09. Известные проблемы и техдолг

Состояние описано **на момент аудита**. Часть перечисленного уже исправлялась параллельно с написанием документации: в рабочем дереве видны удалённые route-файлы, отладочные команды и дубли моделей. Поэтому перед доработкой всегда сверяйтесь с текущим `git status` и `php artisan route:list`; в старых окружениях часть перечисленного всё ещё актуальна.

## Критичные / влияют на запуск

| Проблема | Где | Что делать |
| --- | --- | --- |
| Рассинхрон версий PHP: `backend/composer.json` требует `^8.4`, `docker/php/Dockerfile` обновлён до `php:8.4-fpm-alpine`, но `backend/composer.lock` → `platform.php = ^8.2` и устаревший `content-hash` | `backend/composer.json`, `backend/composer.lock:8402`, `docker/php/Dockerfile:1` | Перегенерировать lock (`composer update --lock`) в окружении с доступом к приватным репозиториям Bitbucket и пересобрать образ |
| `backend/composer.lock` не пересобран после смены требования PHP: `content-hash` и `platform.php` не соответствуют `composer.json` | `backend/composer.lock` | То же; без этого `composer install` предупредит о расхождении или откажется ставить зависимости |
| Процедура `fill_virtual_view()` вызывается из миграции и импорта, но её нет ни в `init.sql`, ни в другой части репозитория | `backend/database/migrations/2025_04_10_161818_create_cars_view_table.php:21`, `backend/modules/corecars/src/Services/Import/ImportService.php:122`, `backend/modules/corecars/init.sql` | Добавить SQL процедуры в репозиторий (лучше — отдельной миграцией) и проверить её наличие на БД |
| `down()` миграции `virtual_view` дропает `cars_view` вместо `virtual_view` | `backend/database/migrations/2025_04_10_161818_create_cars_view_table.php` | Исправить на `Schema::dropIfExists('virtual_view')`; до исправления не делать rollback этой миграции без бэкапа |
| Секреты попали в историю git: токен Manager, `IMPORT_SECRET`, `APP_KEY` в `docker/php/dev.env`; текущие версии переведены на env, `docker/php/dev.env` заменён шаблоном `docker/php/dev.env.example`, но внешние секреты ещё не ротированы | история `backend/app/ManagerConfigs/Config.php`, `backend/modules/corecars/src/Controllers/ImportController.php`, `docker/php/dev.env` | Ротировать на стороне Manager/сайтов, сгенерировать новый `APP_KEY`, хранить значения только в `.env`/секретах окружения. Удаление из текущего файла историю не отменяет |


## Конфигурация и инфраструктура

| Проблема | Где | Комментарий |
| --- | --- | --- |
| `docker/php/dev.env.example` — шаблон без секретов; `APP_KEY` нужно сгенерировать; устаревшие имена: `FILESYSTEM_DRIVER`, `CACHE_DRIVER=redis`, `MAIL_DRIVER`, `MAIL_FROM_EMAIL`, `QUEUE_CONNECTION=rabbitmq`; сервисов redis/rabbitmq в compose нет | `docker/php/dev.env.example`, `config/cache.php`, `config/queue.php`, `config/mail.php` | Использовать `FILESYSTEM_DISK`, `CACHE_STORE`, `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `QUEUE_CONNECTION=database|sync` и свои секреты |
| `.env.example` — шаблон с проектными дополнениями: `DB_CONNECTION=sqlite`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, стандартные AWS/почтовые переменные; реальные значения Docker и Manager в нём отсутствуют | `.env.example` | Используйте как справочник по именам ключей, не как готовый `.env` |
| Текущий `backend/vendor` может иметь pre-existing drift: `composer` autoload ссылается на отсутствующий `/core/FrontendHelpers/helpers.php`, лишние локальные `advensys/framework-*`, установленный Laravel отличается от lock; `php artisan route:list` в этом рабочем дереве может упасть до загрузки приложения | `backend/vendor/composer/`, `backend/vendor/advensys/`, `backend/composer.lock` | Не править vendor вручную; `composer install`/`composer dump-autoload` в чистом окружении с доступом к приватным пакетам, `backend/vendor` обязателен; проверки в изолированной копии требуют очистки stale autoload |
| `prepare.dev.sh` выполняет `docker compose down --volumes` и тем самым удаляет том с данными MySQL | `docker/prepare.dev.sh` | Не запускать на окружении с ценными данными; для обычного перезапуска используйте `docker compose up -d` |
| nginx настроен на `server_name 127.0.0.1 localhost` и `resolver 8.8.8.8` — локальная мультидоменность не обеспечена | `docker/nginx/conf.d/default.conf` | Для проверки нескольких `APP_URL` нужны отдельные host/virtual host'ы |
| `Config.php` запускает `shell_exec`, `ImportController` — `exec`, `AFeeds` / `ImportController` используют `ps aux` для блокировки | `backend/app/ManagerConfigs/Config.php`, `backend/modules/corecars/src/Controllers/ImportController.php` | Требуется доступ к shell и согласованные имена процессов; при `disable_functions` функциональность недоступна |
| Нет `schedule:run`, воркеров очереди и описания cron; `config/queue.php` и таблицы jobs есть только от шаблона Laravel | `backend/routes/console.php`, `backend/config/queue.php` | Задачи запускаются HTTP-триггерами и фоновыми `exec`/`shell_exec`, см. [05-cli-and-scheduling.md](05-cli-and-scheduling.md) |

## Код и данные

| Проблема | Где | Комментарий |
| --- | --- | --- |
| `MonitoringSubscriber::handleReviewsUpdateEvents()` написан, но не зарегистрирован в `subscribe()` — события `ReviewsUpdateEvent` не уходят в мониторинг | `backend/modules/corecars/src/Listeners/MonitoringSubscriber.php` | Добавить `$events->listen(ReviewsUpdateEvent::class, ...)` |
| В `CarTypeFilterResolver` псевдотип `fresh` заменяется на `hot_offer` **до** `match`, поэтому ветка `'fresh'` недостижима; в коде есть `TODO` | `backend/app/Filters/CarTypeFilterResolver.php` | Либо убрать временный маппинг, либо убрать мёртвую ветку |
| CSRF-проверка служебных роутов отключена, защита — общий `secret` в параметрах запроса; CRM-ссылка тоже содержит секрет в URL | `backend/bootstrap/app.php`, `backend/modules/orders/src/routes.php`, `app:generate-crm-link` | Секреты попадают в логи/историю браузера; используйте POST/заголовки и короткоживущие токены |
| Сравнение CRM-секрета — `!==`, а не `hash_equals()` | `AcrmV1` | Не критично для текущего формата, но лучше заменить на сравнение за константное время |
| В `APP_ENV=production` действуют лимиты «не более 2 заявок в день» с клиента и телефона, IP тестового стенда захардкожен (`45.91.67.138`) | `backend/modules/orders/src/Services/Orders/OrderService.php` | Лимит и исключение нужно сделать конфигурируемыми |
| `SendOrderRequest` дублирует валидацию, но контроллер её не использует; в `messages()` ключ `phone.min:18` вместо `phone.min` | `backend/modules/orders/src/Http/Requests/SendOrderRequest.php`, `OrderController.php` | Удалить дубль или перейти на FormRequest |
| CRM-провайдеры не фильтруют заявки по `status='exported'` — при повторной выгрузке с той же датой CRM получит дубли | `AcrmV1.php` | Передавать дату последней успешной выгрузки или добавить фильтр по статусу |
| `down()` миграции `aggregate_equipments_set` дропает table `aggregate_equimpents_set` (опечатка в имени) | `backend/modules/corecars/migrations/2023_12_27_133226_create_aggregate_equimpents_set_table.php` | Исправить имя в `down()`, иначе rollback не удалит созданную table |
| `UtmCast` ожидает поля `utm_source`, `utm_medium`, `campaign` в JSON; несоответствие структуры приведёт к ошибке чтения заявки | `backend/modules/orders/src/Casts/UtmCast.php` | Проверить формат данных; в коде есть TODO по касту |
| `ReviewsService::prepareReview()` при ошибке загрузки изображения **исключает** отзыв из вставки (`return []`), а не подставляет заглушку | `backend/modules/corecars/src/Services/ReviewsService.php` | При недоступности исходных картинок отзывы теряются при каждом обновлении |
| Жёстко заданный путь `/var/www/sites/reviews/` для картинок отзывов | `backend/modules/corecars/src/Services/ReviewsService.php`, `backend/config/filesystems.php` | В другом окружении путь и симлинк нужно создавать вручную |
| `AdvertFeedService::generateYmlFeed()` не рассылает `AdvFeedEvents` и не пишет в `adv_feed`, в отличие от `generateFeed()` | `backend/modules/corecars/src/Services/AdvertFeedService.php` | Привести поведение к единому формату |
| `Config` кэширует ответ менеджера навсегда; изменение цен/CRM на стороне Manager не видно без `optimize:clear`, а сброс кэша вызывает фоновую перегенерацию мета-тегов | `backend/app/ManagerConfigs/Config.php` | Запланировать инвалидацию по вебхуку или TTL |
| `MetaHelper` собирает регулярное выражение из `page` и `mask` таблицы `meta` без экранирования имён групп; в `APP_ENV=production` результат кэшируется forever | `backend/app/Response/MetaHelper.php` | Ограничить формат `page` и сбрасывать `_meta_tags` после изменений |

## Исторический техдолг (часть уже убрана в ходе аудита)

Эти файлы/роуты встречаются в старых ветках и окружениях; в текущем рабочем дереве часть удалена (помечено «удалено»). Документация выше описывает текущее состояние.

| Объект | Статус на момент аудита |
| --- | --- |
| `backend/routes/api.php` с роутом `auth:api` (guard `api` не определён в `config/auth.php`) | удалён; файл никогда не подключался в `bootstrap/app.php` |
| `backend/routes/reviews.php`, `favorites.php`, `sitemap.php`, `channels.php` | удалены; ранее не подключались |
| `app:test` (`backend/app/Console/Commands/Test.php`) с отладочным кодом и захардкоженным токеном | удалён |
| команда ретро-отправки заявок | удалён |
| `App\Response\MetaMiddleware`, `App\Traits\SetFilterTrait`, `App\Models\ReviewImagesComprasion`, `Advensys\Corecar\Models\User`, `Advensys\Corecar\Exceptions\Handler` | удалены; в старых окружениях могут встречаться ссылки на них |
| Дублирующие SQL-шаблоны и модели `FilterAggregateView`, `FilterListData`, `Redirect` | модели остались в `backend/modules/corecars/src/Models/`, активно не используются |
| OpenAPI-аннотации с путями `/filter-data`, `/list-for-filter`, `/filter/get-all-brands`, `/order`, `/init` и смешанными стилями `@OA\...` / `#[OA\...]` | актуально: пути не совпадают с реальными роутами, см. [04-api.md](04-api.md) |
| Тесты — только стандартные `ExampleTest` из шаблона Laravel, доменная логика не покрыта | актуально: `backend/tests/` |
| `phpunit.xml` указывал на `vendor/autoload.php`, `tests/*` и `app` в корне; `php artisan test` не определён | исправлено параллельно: bootstrap `backend/tests/bootstrap.php`, тесты `backend/tests/*`, покрытие `backend/app`; запуск через `php backend/vendor/bin/phpunit --configuration phpunit.xml` |

## Что проверить перед релизом

1. `php artisan route:list` — реальный набор роутов и METHOD для `/backend/export/crm`.
2. `php artisan about` / `php artisan config:show` — подставилась ли конфигурация Manager.
3. Наличие процедур `fill_virtual_view()`, `fill_aggregate_equipment_set()` в целевой БД.
4. Ротация всех секретов, попавших в историю git, и отсутствие `.env` в репозитории.
5. Единая версия PHP в `composer.json`, `composer.lock` и Docker-образе.
6. Отсутствие `"error":"busy"` и зависших процессов `artisan parse` перед запуском импорта.
