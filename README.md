# Izumrud — сайт семейной дачи в Акташе

Лендинг с бронированием на трёх языках: **UZ** (основной), **RU** и **EN**. Это одно приложение на Laravel: бэкенд, фронтенд (Blade + Alpine.js + Tailwind) и PostgreSQL.

- Публичные страницы: `/uz`, `/ru`, `/en` (+ `/{lang}/rules`, `/{lang}/privacy`).
- `/`: автоматический выбор языка по стране посетителя.
- Админка: `/admin` (заявки, отзывы, галерея, настольные игры).
- Заявки и отзывы приходят владельцу в Telegram с кнопками «Связались / Подтвердить / Отклонить» и «Опубликовать / Отклонить».

---

## 1. Локальный запуск

Нужно: PHP 8.3+ (gd, pdo_pgsql, intl, exif), Composer, Node 20+, PostgreSQL 14+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
createdb izumrud && createdb izumrud_test     # БД для сайта и для тестов
php artisan migrate --seed                    # таблицы + коллекция настольных игр из ТЗ
php artisan storage:link
php artisan admin:create owner@example.com    # пароль спросит интерактивно (мин. 12 символов)
npm run build                                 # или `npm run dev` при разработке
php artisan serve                             # http://127.0.0.1:8000
php artisan queue:work                        # отдельный терминал — отправка в Telegram
```

> `php artisan serve` не поддерживает HTTP Range, поэтому видео в hero на нём не перематывается. Для проверки видео используйте Herd/Valet/nginx (`herd link izumrud` → http://izumrud.test).

## 2. Архитектура

| Слой | Где |
|---|---|
| Конфиг объекта (контакты, координаты, медиа, интеграции) | `config/izumrud.php` + `.env` |
| Тексты сайта (UZ/RU/EN) | `lang/{uz,ru,en}/site.php`, ошибки форм — `lang/*/form.php` |
| Страницы | `resources/views/site/**`, layout `resources/views/layouts/site.blade.php` |
| JS (видеоэкскурсия, галерея, формы, карта, аналитика) | `resources/js/app.js` |
| Стили и дизайн-токены | `resources/css/app.css` |
| API | `routes/api.php`, `app/Http/Controllers/Api/*` |
| Бронирования | `app/Services/BookingService.php`, `app/Http/Requests/StoreBookingRequest.php` |
| Telegram | `app/Services/Telegram/*`, `app/Jobs/Send*Notification.php` |
| Выбор языка по стране | `app/Services/LocaleResolver.php`, `app/Http/Controllers/RootController.php` |
| Админка | `app/Http/Controllers/Admin/*`, `resources/views/admin/**` |

Источник правды: статический контент хранится в конфиге и lang-файлах, а изменяемый (отзывы, фото галереи, игры, заявки) — в БД. Данные не дублируются.

### API

| Method | Path | Назначение |
|---|---|---|
| POST | `/api/bookings` | Создать заявку (201; повтор с тем же `idempotency_key` → 200 и тот же ID) |
| GET | `/api/reviews` | Только опубликованные отзывы, безопасные поля (маска номера только при согласии) |
| POST | `/api/reviews` | Отзыв на модерацию |
| GET | `/api/gallery?locale=&category=` | Активные фото |
| GET | `/api/board-games?locale=` | Активные игры |
| GET | `/api/social/instagram` | Кешированная лента |
| POST | `/api/telegram/webhook` | Callback-кнопки бота (проверка секретного заголовка) |

Коды ответов: 201/200, 422 (локализованные ошибки), 429 (rate limit), 5xx.

### Надёжность заявок

1. Валидация на бэкенде: телефон нормализуется в E.164; дата заезда — сегодня или позже (Asia/Tashkent); выезд строго позже заезда; не больше 30 ночей; обязательное согласие; honeypot; rate limit.
2. Заявка сохраняется в транзакции, и только после коммита задача уходит в очередь. Пользователь видит «Спасибо + номер заявки» только после записи в БД.
3. Дубли исключены: клиентский `idempotency_key` (UUID, уникальный индекс) плюс окно 15 минут для того же телефона и тех же дат.
4. Сбой Telegram не теряет заявку. Задача повторяется с backoff (до 8 попыток, вплоть до часа). Статус доставки хранится в `notification_status`. `notifications:retry` по расписанию каждые 15 минут переотправляет недоставленные, а в админке есть кнопка «Отправить повторно».
5. Callback-и идемпотентны: дубликат `update_id` игнорируется, повторное нажатие не меняет статус. Каждая смена пишется в `status_histories`: кто, когда, старый и новый статус.

## 3. Языки и автоопределение

- `/uz`, `/ru`, `/en` — отдельные индексируемые страницы с `hreflang` (uz/ru/en + `x-default` = `/`), self-canonical и своими title/description.
- На `/` язык выбирается так:
  1. Явный выбор посетителя (cookie `locale` ставится при клике на UZ/RU/EN) — важнее всего.
  2. Страна посетителя: **Узбекистан → UZ**, **СНГ** (RU, KZ, KG, TJ, TM, BY, AZ, AM, MD, GE, UA) **→ RU**, **остальной мир** (Европа, Америка, Африка, Азия и т.д.) **→ EN**.
  3. Если страну определить не удалось — язык браузера (`Accept-Language`).
  4. Иначе — UZ.
- Откуда берётся страна (настраивается в `.env`):
  - заголовок CDN: Cloudflare `CF-IPCountry` (включите *Network → IP Geolocation*), CloudFront `CloudFront-Viewer-Country` или ваш `X-Country-Code` от nginx;
  - **или** офлайн-база MaxMind GeoLite2: бесплатно зарегистрируйтесь на maxmind.com, скачайте `GeoLite2-Country.mmdb` в `storage/app/geoip/` (или укажите путь в `GEOIP_DATABASE`) и обновляйте её ежемесячно.
- Список стран СНГ меняется в `config/izumrud.php → geo.cis_countries`.
- Редирект `302` с `Vary`, чтобы кеши не отдавали всем один язык.
- Добавить ещё один язык: создайте `lang/xx/*.php`, добавьте код в `locales` и `locale_meta` в `config/izumrud.php`.

## 4. Контент: как менять

**Тексты** правятся в `lang/{uz,ru,en}/site.php`. Структура ключей одинаковая во всех языках.

**Контакты, соцсети, адрес, координаты, модель PlayStation** задаются в `.env`:
`PROPERTY_PHONE`, `PROPERTY_TELEGRAM_URL`, `INSTAGRAM_PROFILE_URL`, `PROPERTY_ADDRESS_UZ/RU/EN`, `PROPERTY_LATITUDE/LONGITUDE`, `PLAYSTATION_MODEL` (`PS4`, `PS5` или пусто → «PlayStation»). После изменения выполните `php artisan config:cache` на проде.

> Координаты (41.609184, 69.761745), ссылка на карточку в Яндекс Картах (`PROPERTY_MAP_URL`) и Instagram `@izumrud_oqtosh` заданы по умолчанию в `config/izumrud.php`; `.env` их переопределяет. Без `YANDEX_MAPS_API_KEY` на сайте встроенная карта Яндекса (iframe, ключ не нужен).

**Фотографии секций** (о даче, спальни, бассейны, холл, кухня, развлечения, «для семей»). Положите файлы в `public/media/sections/` с описательными именами, например `izumrud-oqtosh-winter-pool.webp`, и пропишите пути в `config/izumrud.php → media.sections`:

```php
'pools' => 'media/sections/izumrud-oqtosh-winter-pool.webp',
```

Пока путь пуст, показывается нейтральная заглушка — чужие фотографии не используются.

**Галерея:** `/admin/gallery` — загрузка JPG/PNG/WebP, категория, alt на трёх языках, порядок (↑↓ или число), скрыть или удалить. Файлы перекодируются в WebP 480/960/1600 px, EXIF удаляется, исходник не хранится (загруженный файл нельзя исполнить). На главной показываются первые 12, остальные открываются кнопкой «Смотреть все».

**Настольные игры:** `/admin/games`. Сидер создаёт только названия из ТЗ (Monopoly, Mafia, UNO, Bunker, Лото, Домино, Шахматы, Шашки, Jenga) без фото и без количества игроков. Добавьте реальные фото коробок; игроков указывайте, только если знаете точно.

**Отзывы:** `/admin/reviews` — фильтр по статусу, публикация, отклонение, редактирование, удаление, ручное добавление реального отзыва, отметка «Подтвержденный гость». Модерировать можно и из Telegram.

### Видео для scroll-экскурсии

Первый экран — большое фото дачи (по умолчанию `public/media/photos/fasad-hero.webp`). Чтобы поставить новогоднее фото, положите его в `public/media/photos/` и укажите в `.env`:

```dotenv
HERO_PHOTO=media/photos/new-year-2400.webp
HERO_PHOTO_MOBILE=media/photos/new-year-900.webp
OG_IMAGE=media/photos/og-new-year.jpg
```

Видеоэкскурсия показывается отдельным блоком ниже по странице:

```dotenv
TOUR_VIDEO_DESKTOP=media/hero/izumrud-tour-1920.mp4
TOUR_VIDEO_MOBILE=media/hero/izumrud-tour-720.mp4
TOUR_POSTER=media/hero/izumrud-tour-poster-1920.webp
```

Новогоднее оформление (снег на первом экране, блок «Новогодние каникулы», праздничные тексты и отметка дней каникул в календаре) включается `NEW_YEAR_THEME=true`; после праздников поставьте `false`. Даты каникул — `NEW_YEAR_HOLIDAYS_FROM` / `NEW_YEAR_HOLIDAYS_TO` (Y-m-d).

Кодирование видео: частые ключевые кадры, faststart, без звука.

```bash
ffmpeg -i source.mov -an -vf "scale=1920:-2,fps=30" -c:v libx264 -profile:v high -pix_fmt yuv420p \
  -crf 23 -preset slow -g 10 -keyint_min 10 -sc_threshold 0 -movflags +faststart public/media/hero/izumrud-tour-1920.mp4
ffmpeg -i source.mov -an -vf "scale=720:-2,fps=30" -c:v libx264 -profile:v main -pix_fmt yuv420p \
  -crf 26 -preset slow -g 8 -keyint_min 8 -sc_threshold 0 -movflags +faststart public/media/hero/izumrud-tour-720.mp4
ffmpeg -i public/media/hero/izumrud-tour-1920.mp4 -frames:v 1 -q:v 80 public/media/hero/izumrud-tour-poster-1920.webp
```

Сценарий монтажа: территория → вход → летний бассейн и двор → дом → холл → спальни → зимний бассейн и сауна → развлечения. Подписи экскурсии привязаны к долям прокрутки в `resources/views/site/sections/hero.blade.php` (`$captions`). Подгоните их под фактический монтаж.

Как это работает: секция высотой ~4 экрана, внутри `position: sticky`. Доля прокрутки секции задаёт `video.currentTime` с мягким сглаживанием. Скролл вниз двигает видео вперёд, вверх — назад, без скролла видео стоит. Загружается только одна версия (мобильная или десктопная). Пока видео грузится, виден poster. При `prefers-reduced-motion`, Save-Data/2G или ошибке видео остаётся статичный первый экран. Есть кнопка «Пропустить экскурсию». Тексты и CTA присутствуют в SSR HTML. Видео обязательно отдавать сервером с **HTTP Range** (nginx и CDN это делают).

## 5. Интеграции

### Telegram Bot
1. Создайте бота у @BotFather → `TELEGRAM_BOT_TOKEN`.
2. Создайте **приватную** группу владельцев (сообщения содержат телефоны), добавьте бота.
3. Узнайте ID: после настройки webhook (шаг 5) напишите в группе `/id`, бот ответит `chat_id` и ваш `user_id`.
4. Заполните `.env`:
   ```dotenv
   TELEGRAM_CHAT_ID=-100xxxxxxxxxx
   TELEGRAM_ADMIN_IDS=11111111,22222222      # кто может нажимать кнопки
   TELEGRAM_WEBHOOK_SECRET=длинная_случайная_строка_A-Za-z0-9_-
   ```
5. `php artisan config:cache && php artisan telegram:set-webhook`
6. Заявки, пришедшие до настройки, отправьте так: `php artisan notifications:retry --include-skipped`.

Гостям бот сам ничего не пишет: «Подтвердить» — внутренний статус, владелец связывается с гостем отдельно.

### Telegram-канал (лента постов)
Укажите публичный канал в `TELEGRAM_CHANNEL` (username без @). Последние 6 постов читаются с открытой веб-страницы `https://t.me/s/<канал>` каждые 30 минут (`telegram:channel-refresh`), без бота и ключей; превью сохраняются в своё хранилище. При ошибке остаются последние загруженные посты. Это должен быть именно **канал**: личный аккаунт или группа веб-версии с постами не имеют. `PROPERTY_TELEGRAM_URL` — отдельно, это контакт для кнопок «Написать».

### Instagram
Нужен профессиональный аккаунт (Business/Creator) и приложение Meta с продуктом *Instagram API with Instagram Login*. Получите long-lived access token и пропишите `INSTAGRAM_ACCESS_TOKEN`, `INSTAGRAM_ACCOUNT_ID`, `INSTAGRAM_PROFILE_URL`. Лента обновляется ежечасно (`instagram:refresh`), превью копируются в своё хранилище. При ошибке API показываются последние успешно загруженные публикации, а если их нет — только ссылка на профиль. Long-lived токен живёт 60 дней: продлевайте его через `GET https://graph.instagram.com/refresh_access_token`. Scraping не используется.

### Яндекс Карты
Получите ключ JavaScript API и HTTP Геокодера в кабинете разработчика Яндекса → `YANDEX_MAPS_API_KEY`, задайте `PROPERTY_LATITUDE/LONGITUDE`. Карта грузится отложенно, когда блок приближается к экрану; на ней собственный маркер и только кнопка зума, атрибуция не скрывается. «Построить маршрут» открывает `yandex.ru/maps/?rtext=~lat,lon` — точку старта определяет приложение или браузер пользователя (на мобильных открывается приложение Яндекс Карт, если оно установлено).

### Аналитика
`GA4_MEASUREMENT_ID`, `YANDEX_METRIKA_ID`, `META_PIXEL_ID`. Скрипты загружаются **только после согласия** в cookie-баннере. События: `booking_click`, `booking_form_start`, `booking_submit_success` (один раз на заявку, только после сохранения в БД; в Pixel — `Lead`), `booking_submit_error`, `phone_click`, `telegram_click`, `instagram_click`, `directions_click`, `gallery_open`, `review_submit`, `video_tour_complete`. Имена, телефоны и тексты в аналитику не передаются. UTM-метки и реферер сохраняются вместе с заявкой; без них источник записывается как `direct/unknown`.

### Хранилище медиа (DigitalOcean Spaces / S3)
По умолчанию `MEDIA_DISK=public` (локальный диск). Для Spaces:
```dotenv
MEDIA_DISK=s3
AWS_ACCESS_KEY_ID=… AWS_SECRET_ACCESS_KEY=…
AWS_DEFAULT_REGION=fra1
AWS_BUCKET=izumrud
AWS_ENDPOINT=https://fra1.digitaloceanspaces.com
AWS_URL=https://izumrud.fra1.cdn.digitaloceanspaces.com
```

## 6. Production deployment

1. Сервер: Ubuntu 24.04, PHP-FPM 8.4 (gd, pgsql, intl, exif, opcache), nginx, PostgreSQL 16, Node только для сборки.

   **PHP 8.4 только для этого сайта.** Проекту нужен PHP 8.4.1+ (Laravel 13, Symfony 8). Если на сервере другие сайты на старом PHP, версию по умолчанию не меняйте — поставьте 8.4 рядом:
   ```bash
   sudo add-apt-repository ppa:ondrej/php -y && sudo apt update
   sudo apt install -y php8.4-cli php8.4-fpm php8.4-pgsql php8.4-gd php8.4-intl php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-bcmath php8.4-opcache
   ```
   Не запускайте `update-alternatives` — команда `php` останется старой. Для Izumrud везде явно используется `php8.4`:
   - nginx, только в server-блоке этого сайта: `fastcgi_pass unix:/run/php/php8.4-fpm.sock;`
   - cron: `* * * * * cd /var/www/izumrud && php8.4 artisan schedule:run >> /dev/null 2>&1` (задачи расписания запускаются тем же php8.4);
   - очередь (Supervisor): `command=php8.4 /var/www/izumrud/artisan queue:work ...`;
   - вручную: `php8.4 artisan ...`, `php8.4 $(command -v composer) install`.
2. Деплой — одной командой `./deploy.sh` (вызывает php8.4 сам; другой путь: `PHP_BIN=/путь/к/php ./deploy.sh`). Что он делает:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force && php artisan db:seed --force   # сидер идемпотентен: игры и отзывы гостей без дублей
   php artisan storage:link
   php artisan config:cache route:cache view:cache
   ```
3. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://домен`, `SESSION_SECURE_COOKIE=true`. Только в production сайт открыт для индексации: на других окружениях `robots.txt` = Disallow, плюс `noindex`. Staging закройте basic-auth в nginx.
4. HTTPS: Let's Encrypt (certbot) или Cloudflare (Full strict). Если используете Cloudflare, включите IP Geolocation — это нужно для выбора языка.
5. nginx: стандартный конфиг Laravel (`root /var/www/izumrud/public`), `gzip`/`brotli`, долгий кеш для `/build/` и `/media/` (`expires 1y`). Range-запросы для mp4 nginx поддерживает по умолчанию.
6. Очередь (Supervisor):
   ```ini
   [program:izumrud-queue]
   command=php8.4 /var/www/izumrud/artisan queue:work --sleep=3 --tries=8 --max-time=3600
   autostart=true
   autorestart=true
   user=www-data
   ```
7. Планировщик (cron): `* * * * * cd /var/www/izumrud && php8.4 artisan schedule:run >> /dev/null 2>&1`. Он запускает обновление Instagram (ежечасно), ленты Telegram-канала (каждые 30 мин), повтор уведомлений (каждые 15 мин), обезличивание старых заявок (ежедневно) и очистку failed jobs.
8. После деплоя: `php8.4 artisan telegram:set-webhook`.
9. Бэкапы: ежедневный `pg_dump izumrud | gzip` в отдельное хранилище с ротацией 30 дней; медиа — версионирование бакета Spaces или `rclone` для `storage/app/public`.
10. Мониторинг: `failed_jobs` (виден на `/admin`), логи `storage/logs`, uptime-check на `/up`.

## 7. Безопасность и персональные данные

- Секреты (токены, ключи) есть только в `.env` на бэкенде; `.env` в git не попадает. Токен Telegram не пишется в логи.
- Админка: сессии, CSRF, bcrypt, ограничение попыток входа (5/мин), авторизация на каждом маршруте, `noindex`. Пароль задаётся только командой `admin:create`, захардкоженных паролей нет.
- Публичные API и HTML никогда не содержат полный телефон. Маска `+998 90 *** ** 74` показывается только при отдельном согласии автора отзыва.
- Webhook проверяет заголовок `X-Telegram-Bot-Api-Secret-Token`, allowlist user ID и chat ID.
- Пользовательский текст в Telegram экранируется (HTML parse mode), в шаблонах — через Blade `{{ }}`.
- CORS разрешён только для `APP_URL` (+ `CORS_ALLOWED_ORIGINS`). Rate limit: заявки 5/мин и 20/час, отзывы 3/мин и 10/день.
- Срок хранения: `PERSONAL_DATA_RETENTION_MONTHS` (по умолчанию 24). Старые заявки обезличиваются командой `privacy:prune`. Удалить данные по запросу можно через `php artisan tinker` или вручную в БД.
- Фото свидетельств о браке на сайте не собираются.

## 8. Тесты

```bash
php artisan test
```

44 теста на PostgreSQL (`izumrud_test`) покрывают:
- бронирования: сохранение, E.164, атрибуцию, идемпотентность, дубли, отказ при неверных датах, телефоне или без согласия, honeypot, rate limit, локализацию ошибок на трёх языках;
- Telegram: отправку, экранирование, сохранение заявки при сбое, ретраи, повторную отправку, skipped, секрет webhook, allowlist, идемпотентные callback-и, журнал статусов, публикацию отзыва;
- отзывы: модерацию, отсутствие полного телефона в API и HTML, валидацию, empty state;
- админку: доступ, вход, rate limit, модерацию, ручное добавление, загрузку галереи (WebP, отказ для не-изображений), рендер всех экранов;
- SEO: hreflang, canonical, один H1, JSON-LD, SSR-контент, sitemap, robots, 404, noindex для admin и api, выбор языка по стране, cookie и Accept-Language.

## 9. SEO

**Что уже сделано на сайте**
- Заголовки, описания и H1 под запросы «дача Акташ / Октош / Oqtosh dacha», «дача для семьи», «дача с бассейном», «дача на Новый год» — на uz, ru, en; в русских текстах есть оба написания (Акташ и Октош), в узбекских — слово «dacha».
- hreflang + canonical для каждой языковой версии, `x-default` на `/`.
- Schema.org (JSON-LD): `LodgingBusiness` (адрес, координаты, карта, телефон, фото, удобства, дом на 3 спальни / 3 санузла / до 12 гостей, действие «забронировать»), `WebSite`, `WebPage`, `FAQPage` (те же вопросы, что на странице), `VideoObject` (видеоэкскурсия), `BreadcrumbList` на внутренних страницах. Рейтинг в разметку не выводится, пока оценки не поставлены самими гостями.
- `sitemap.xml` с языковыми версиями, датой обновления, фото и видео; `robots.txt` открывает сайт только при `APP_ENV=production`.
- Гео-метки (`geo.position`, `ICBM`), Open Graph с размерами картинки, предзагрузка главного фото, описательные alt у всех фотографий.

**Что нужно сделать после запуска (без этого первых мест не будет)**
- [ ] На сервере `APP_ENV=production` и правильный `APP_URL` с https — иначе сайт закрыт от индексации (`noindex`).
- [ ] Google Search Console и Яндекс Вебмастер: подтвердить домен (`GOOGLE_SITE_VERIFICATION`, `YANDEX_VERIFICATION` или DNS), отправить `https://домен/sitemap.xml`, запросить индексацию `/uz`, `/ru`, `/en`.
- [ ] **Google Business Profile** (карточка в Google Картах): название «Izumrud», категория «Дом для отпуска / Holiday home», тот же телефон и точка на карте, ссылка на сайт, 10+ фото. Для запросов вида «дача Октош» карточка на картах важнее самого сайта.
- [ ] Карточка в Яндекс Бизнесе уже есть — добавить в неё ссылку на сайт, фото и время работы. Добавить объект в 2GIS.
- [ ] Просить гостей оставлять отзывы в Google Картах и Яндекс Картах — это главный фактор местного поиска.
- [ ] Ссылка на сайт в описании Telegram-канала, в профиле Instagram и в закреплённом посте.
- [ ] Одинаковые название, адрес и телефон везде (сайт, карты, соцсети).
- [ ] Проверить разметку: Rich Results Test и validator.schema.org. Rich results Google не гарантирует.
- [ ] Lighthouse Mobile на сервере (цель 90+, LCP ≤ 2.5 с, CLS ≤ 0.1).
- [ ] Заполнить `PROPERTY_ADDRESS_RU/UZ/EN` (улица, ориентир) — появится `streetAddress` в разметке.

## 10. Известные ограничения и что нужно от владельца

- **Нет реальных медиа:** видео, фото секций, галерея и фото игр. До их загрузки показываются аккуратные заглушки.
- **Не подтверждены:** точный адрес, username Telegram-канала, доступ к Instagram API, модель PlayStation, домен.
- **Не публикуются до подтверждения:** цены, время заезда и выезда, предоплата, отмена (в FAQ и правилах вместо них стоит «уточняйте у администрации»).
- Тексты политики конфиденциальности и правил — черновик, его нужно согласовать (юридически).
- Английские тексты переведены разработчиком и требуют вычитки.
- Занятость дат не показывается: выбранный диапазон — это запрос, как и задумано в MVP.
- Публичный звонок автору отзыва не реализован (по ТЗ — только по отдельному согласию и решению владельца).
- Вместо GSAP используется нативный `position: sticky` + scroll listener: легче (~70 КБ меньше) и стабильнее в iOS и встроенных браузерах Instagram/Telegram. Поведение то же, что требует ТЗ.
