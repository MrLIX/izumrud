<?php

/*
|--------------------------------------------------------------------------
| Izumrud — настройки объекта
|--------------------------------------------------------------------------
| Единственный источник правды для контактов, соцсетей, координат, медиа
| и интеграций. Тексты сайта лежат в lang/{uz,ru,en}/site.php.
| Отзывы, галерея и настольные игры хранятся в базе (админка /admin).
*/

$csv = static fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));

return [

    // Первый язык — основной (на него ведёт "/", он же x-default).
    'locales' => ['uz', 'ru', 'en'],
    'default_locale' => 'uz',

    'locale_meta' => [
        'uz' => ['label' => 'UZ', 'name' => 'O‘zbekcha', 'html' => 'uz', 'og' => 'uz_UZ'],
        'ru' => ['label' => 'RU', 'name' => 'Русский', 'html' => 'ru', 'og' => 'ru_RU'],
        'en' => ['label' => 'EN', 'name' => 'English', 'html' => 'en', 'og' => 'en_US'],
    ],

    /*
    | Автовыбор языка на "/" по стране посетителя: UZ → uz, СНГ → ru, остальные → en.
    | Страна берётся из заголовка CDN (Cloudflare: включите "IP Geolocation") либо из
    | офлайн-базы MaxMind GeoLite2-Country.mmdb (путь в GEOIP_DATABASE).
    */
    'geo' => [
        'cis_countries' => ['RU', 'KZ', 'KG', 'TJ', 'TM', 'BY', 'AZ', 'AM', 'MD', 'GE', 'UA'],
        'country_headers' => $csv(env('GEOIP_COUNTRY_HEADERS', 'CF-IPCountry,CloudFront-Viewer-Country,X-Country-Code')),
        'geolite_db' => env('GEOIP_DATABASE') ?: storage_path('app/geoip/GeoLite2-Country.mmdb'),
    ],

    'contacts' => [
        // E.164, без пробелов.
        'phone' => env('PROPERTY_PHONE', '+998901434774'),
        'telegram_url' => env('PROPERTY_TELEGRAM_URL', 'https://t.me/izumrud_oqtosh'),
        'instagram_url' => env('INSTAGRAM_PROFILE_URL') ?: 'https://www.instagram.com/izumrud_oqtosh/',
        // Публичный Telegram-канал (username без @). Его посты показываются на сайте; пусто — блок без ленты.
        'telegram_channel' => env('TELEGRAM_CHANNEL') ?: 'izumrud_oqtosh_dacha',
        // Страница ссылок /links (для профиля Instagram): карточка на Google Maps и объявление на Bronla.uz.
        'google_maps_url' => env('PROPERTY_GOOGLE_MAPS_URL') ?: 'https://maps.app.goo.gl/Y6hXghKQo5j5MHXe6',
        'bronla_url' => env('BRONLA_URL') ?: 'https://bronla.uz/house/izumrud-oqtosh',
    ],

    'property' => [
        // Координаты — из карточки Izumrud в Яндекс Картах. Точный адрес можно добавить в .env.
        'address' => [
            'ru' => env('PROPERTY_ADDRESS_RU'),
            'uz' => env('PROPERTY_ADDRESS_UZ'),
            'en' => env('PROPERTY_ADDRESS_EN'),
        ],
        'latitude' => env('PROPERTY_LATITUDE') ?: '41.609184',
        'longitude' => env('PROPERTY_LONGITUDE') ?: '69.761745',
        // Ссылка «Открыть в Яндекс Картах» — карточка Izumrud с отзывами и фото.
        'map_url' => env('PROPERTY_MAP_URL') ?: 'https://yandex.uz/maps/-/CXg6FBlH',
        'max_guests' => 12,
        'bedrooms' => 3,
        'bathrooms' => 3,
        // "PS4", "PS5" или пусто — тогда пишем просто "PlayStation".
        'playstation_model' => env('PLAYSTATION_MODEL'),
    ],

    /*
    | Медиа. Пути относительно public/ (например "media/photos/fasad-1600.webp")
    | или абсолютные URL (CDN / Spaces). Пустое значение = аккуратная заглушка,
    | чужие фотографии не используются.
    */
    'media' => [
        // Первый экран — большое фото дачи. Новогоднее фото можно подставить через .env без правки кода.
        // Сейчас стоят новогодние версии (fasad-ny, kachelya-ny). После праздников верните fasad / kachelya
        // здесь, в house.territory и в gallery.fallback — старые файлы лежат в public/media/photos.
        'hero' => [
            'photo' => env('HERO_PHOTO') ?: 'media/photos/fasad-ny-hero.webp',
            'photo_mobile' => env('HERO_PHOTO_MOBILE') ?: 'media/photos/fasad-ny-800.webp',
        ],
        'og_image' => env('OG_IMAGE') ?: 'media/photos/og-fasad-ny.jpg',
        // Фотографии секций: ключ => путь/URL. См. README, раздел «Фотографии секций».
        'sections' => [
            'about' => 'media/photos/fasad-night-1600.webp',
            'new_year' => 'media/photos/ny-yelka-2-1600.webp',
            'air' => 'media/photos/dvor-1600.webp',
            'family' => 'media/photos/tapchan-1600.webp',
            'board_games' => null,
        ],
    ],

    /*
    | Экскурсия по даче: зоны по порядку, у каждой — фото (slug из public/media/photos,
    | файлы <slug>-800.webp и <slug>-1600.webp) и видеоклипы (slug из public/media/videos:
    | <slug>.mp4 и <slug>-poster.webp). Тексты зон — в lang/{uz,ru,en}/site.php, ключ house.stages.
    */
    'house' => [
        'territory' => ['icon' => 'leaf', 'photos' => ['fasad-ny', 'dvor', 'tapchan', 'playground-2', 'summer-kitchen', 'kachelya-ny'], 'videos' => ['summer-pool', 'facade']],
        'hall' => ['icon' => 'sofa', 'photos' => ['hall-dining', 'hall', 'ny-stol', 'board-games'], 'videos' => []],
        // Комнаты: число мест, фото и (по желанию) видеоклип вместо фото.
        'bedrooms' => ['icon' => 'bed', 'rooms' => [
            ['places' => 2, 'photo' => 'bedroom-1c', 'video' => null, 'ensuite' => true],
            ['places' => 3, 'photo' => 'bedroom-2', 'video' => 'bedroom-3beds', 'ensuite' => false],
            ['places' => 5, 'photo' => 'bedroom-3b', 'video' => 'bedroom-5beds', 'ensuite' => false],
        ]],
        'games' => ['icon' => 'gamepad', 'photos' => ['game-zone', 'game-room', 'mini-football'], 'videos' => []],
        'winter_pool' => ['icon' => 'pool', 'photos' => ['winter-pool-2', 'winter-pool'], 'videos' => []],
        'bathrooms' => ['icon' => 'check', 'photos' => ['bathroom-1', 'bathroom-2', 'bathroom-3'], 'videos' => []],
    ],

    /*
    | Сезонное оформление. Новогодняя тема: снег на первом экране,
    | блок «Новогодние каникулы», праздничные тексты. После праздников — NEW_YEAR_THEME=false.
    */
    'season' => [
        'new_year' => (bool) env('NEW_YEAR_THEME', true),
        // Даты каникул для подсказки в блоке и календаре (Y-m-d).
        'holidays_from' => env('NEW_YEAR_HOLIDAYS_FROM', '2026-12-28'),
        'holidays_to' => env('NEW_YEAR_HOLIDAYS_TO', '2027-01-20'),
    ],

    'gallery' => [
        'categories' => ['new_year', 'territory', 'pools', 'interior', 'bedrooms', 'entertainment', 'board_games'],
        'home_limit' => 12,
        // Пока в админке нет ни одного фото, галерея показывает эти снимки (public/media/photos).
        // Фото категории new_year показываются, только пока включена новогодняя тема (season.new_year),
        // а с пометкой hide_on_new_year — наоборот, только вне праздников.
        'fallback' => [
            ['slug' => 'fasad-ny', 'category' => 'territory'],
            ['slug' => 'ny-yelka-2', 'category' => 'new_year'],
            ['slug' => 'summer-pool', 'category' => 'pools'],
            ['slug' => 'ny-ded-moroz', 'category' => 'new_year'],
            ['slug' => 'hall-dining', 'category' => 'interior'],
            ['slug' => 'ny-olen', 'category' => 'new_year'],
            ['slug' => 'winter-pool-2', 'category' => 'pools'],
            ['slug' => 'bedroom-1c', 'category' => 'bedrooms'],
            ['slug' => 'fasad-night', 'category' => 'territory'],
            ['slug' => 'game-zone', 'category' => 'entertainment'],
            ['slug' => 'dvor', 'category' => 'pools'],
            ['slug' => 'hall', 'category' => 'interior'],
            ['slug' => 'bedroom-3b', 'category' => 'bedrooms'],
            ['slug' => 'swing', 'category' => 'territory'],
            ['slug' => 'board-games', 'category' => 'board_games'],
            ['slug' => 'tapchan-night', 'category' => 'territory'],
            ['slug' => 'bedroom-2', 'category' => 'bedrooms'],
            ['slug' => 'winter-pool', 'category' => 'pools'],
            ['slug' => 'game-room', 'category' => 'entertainment'],
            ['slug' => 'tapchan', 'category' => 'territory'],
            ['slug' => 'bedroom-1', 'category' => 'bedrooms'],
            ['slug' => 'playground-2', 'category' => 'entertainment'],
            ['slug' => 'summer-kitchen', 'category' => 'territory'],
            ['slug' => 'kachelya-ny', 'category' => 'territory'],
            ['slug' => 'mini-football', 'category' => 'entertainment'],
            ['slug' => 'bedroom-3', 'category' => 'bedrooms'],
            ['slug' => 'bedroom-1b', 'category' => 'bedrooms'],
            ['slug' => 'bathroom-1', 'category' => 'interior'],
            ['slug' => 'bathroom-2', 'category' => 'interior'],
            ['slug' => 'bathroom-3', 'category' => 'interior'],
            ['slug' => 'ny-yelka', 'category' => 'new_year'],
            ['slug' => 'ny-domovoy', 'category' => 'new_year'],
            ['slug' => 'ny-stol', 'category' => 'new_year'],
        ],
        // Видео в галерее показываются всегда (и вместе с фото из админки). Клипы играют сами без звука,
        // видеоэкскурсия — по клику. Размеры нужны, чтобы плитка не прыгала при загрузке.
        'videos' => [
            // На праздники первой в галерее вместо видеоэкскурсии идёт новогоднее видео (со звуком, по клику).
            ['slug' => 'new-year', 'category' => 'new_year', 'autoplay' => false, 'duration' => 'PT18S', 'width' => 720, 'height' => 1290],
            ['slug' => 'tour', 'src' => 'media/videos/tour-1920.mp4', 'src_mobile' => 'media/videos/tour-720.mp4', 'poster' => 'media/videos/tour-poster.webp', 'category' => 'territory', 'autoplay' => false, 'hide_on_new_year' => true, 'width' => 1920, 'height' => 1088],
            ['slug' => 'summer-pool', 'category' => 'pools', 'width' => 714, 'height' => 1280],
            ['slug' => 'facade', 'category' => 'territory', 'width' => 1280, 'height' => 714],
            ['slug' => 'bedroom-5beds', 'category' => 'bedrooms', 'width' => 1280, 'height' => 714],
            ['slug' => 'bedroom-3beds', 'category' => 'bedrooms', 'width' => 1280, 'height' => 714],
        ],
        // Ширины адаптивных WebP-версий, которые создаются при загрузке.
        'widths' => [480, 960, 1600],
        'max_upload_kb' => 15360,
    ],

    'board_games' => [
        'categories' => ['family', 'strategy', 'classic', 'party'],
    ],

    'reviews' => [
        'min_length' => 20,
        'max_length' => 1500,
        'per_page' => 6,
    ],

    'booking' => [
        'max_nights' => 30,
        'max_days_ahead' => 540,
        // Повтор той же заявки (телефон + даты) в течение N минут считается дублем.
        'duplicate_window_minutes' => 15,
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'admin_ids' => array_map('intval', $csv(env('TELEGRAM_ADMIN_IDS'))),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'api_base' => env('TELEGRAM_API_BASE', 'https://api.telegram.org'),
    ],

    // Лента публичного канала: читается с веб-страницы t.me/s/<канал> по расписанию, превью сохраняются у себя.
    'telegram_feed' => [
        'limit' => 6,
        'refresh_minutes' => 30,
    ],

    'instagram' => [
        'access_token' => env('INSTAGRAM_ACCESS_TOKEN'),
        'account_id' => env('INSTAGRAM_ACCOUNT_ID'),
        'api_base' => env('INSTAGRAM_API_BASE', 'https://graph.instagram.com/v23.0'),
        'limit' => 6,
    ],

    'yandex_maps' => [
        'api_key' => env('YANDEX_MAPS_API_KEY'),
    ],

    'analytics' => [
        'ga4' => env('GA4_MEASUREMENT_ID'),
        'yandex_metrika' => env('YANDEX_METRIKA_ID'),
        'meta_pixel' => env('META_PIXEL_ID'),
        'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
        'yandex_verification' => env('YANDEX_VERIFICATION'),
    ],

    'privacy' => [
        'retention_months' => (int) env('PERSONAL_DATA_RETENTION_MONTHS', 24),
    ],
];
