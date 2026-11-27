@php
    use App\Support\Site;
    $locale = app()->getLocale();
    $lang = config("izumrud.locale_meta.$locale.html");
    $isHome = $isHome ?? false;
    $base = url('/');
    $home = route('site.home');
    $coords = Site::coordinates();
    $place = [
        'ru' => ['Акташ', 'Ташкентская область'],
        'uz' => ['Oqtosh', 'Toshkent viloyati'],
        'en' => ['Oqtosh', 'Tashkent Region'],
    ][$locale] ?? ['Oqtosh', 'Toshkent viloyati'];
    $address = array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => Site::address($locale),
        'addressLocality' => $place[0],
        'addressRegion' => $place[1],
        'addressCountry' => 'UZ',
    ]);

    // Фото дачи для поисковиков: только существующие файлы.
    $photo = fn (string $slug) => is_file(public_path("media/photos/{$slug}-1600.webp")) ? asset("media/photos/{$slug}-1600.webp") : null;
    $images = collect([Site::media(config('izumrud.media.og_image'))])
        ->concat(collect(['fasad', 'summer-pool', 'hall-dining', 'bedroom-1c', 'winter-pool-2', 'game-zone', 'fasad-night'])->map($photo))
        ->filter()->values()->all();

    $amenities = collect(__('site.schema.amenities'))
        ->map(fn ($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a, 'value' => true])->all();
    $guests = (int) config('izumrud.property.max_guests');

    $lodging = array_filter([
        '@type' => 'LodgingBusiness',
        '@id' => $base.'#lodging',
        'name' => __('site.schema.name'),
        'alternateName' => ['Izumrud', 'Изумруд', 'Izumrud Oqtosh', 'Дача Изумруд Октош', 'Izumrud dacha'],
        'description' => __('site.meta.description'),
        'url' => $home,
        'telephone' => Site::phone(),
        'image' => $images,
        'address' => $address,
        'geo' => $coords ? ['@type' => 'GeoCoordinates', 'latitude' => $coords['lat'], 'longitude' => $coords['lon']] : null,
        'hasMap' => Site::mapUrl(),
        'numberOfRooms' => (int) config('izumrud.property.bedrooms'),
        'smokingAllowed' => false,
        'audience' => ['@type' => 'PeopleAudience', 'audienceType' => 'Families'],
        'availableLanguage' => ['uz', 'ru'],
        'amenityFeature' => $amenities,
        // Сам дом: спальни, санузлы, вместимость.
        'containsPlace' => [
            '@type' => 'House',
            'name' => __('site.schema.house'),
            'numberOfBedrooms' => (int) config('izumrud.property.bedrooms'),
            'numberOfBathroomsTotal' => (int) config('izumrud.property.bathrooms'),
            'occupancy' => ['@type' => 'QuantitativeValue', 'maxValue' => $guests, 'unitText' => 'guests'],
        ],
        'potentialAction' => [
            '@type' => 'ReserveAction',
            'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $home.'#booking', 'inLanguage' => $lang],
            'result' => ['@type' => 'LodgingReservation', 'name' => __('site.booking.eyebrow')],
        ],
        'sameAs' => array_values(array_filter([Site::telegramChannelUrl(), Site::instagramUrl(), Site::mapUrl()])),
    ]);

    $graph = [
        $lodging,
        [
            '@type' => 'WebSite',
            '@id' => $base.'#website',
            'name' => 'Izumrud',
            'alternateName' => __('site.meta.tagline'),
            'url' => $base,
            'inLanguage' => collect(Site::locales())->map(fn ($l) => config("izumrud.locale_meta.$l.html"))->all(),
            'publisher' => ['@id' => $base.'#lodging'],
        ],
        array_filter([
            '@type' => 'WebPage',
            '@id' => url()->current().'#webpage',
            'url' => url()->current(),
            'name' => $title ?? __('site.meta.title'),
            'description' => $description ?? __('site.meta.description'),
            'inLanguage' => $lang,
            'isPartOf' => ['@id' => $base.'#website'],
            'about' => ['@id' => $base.'#lodging'],
            'primaryImageOfPage' => $images[0] ?? null,
        ]),
    ];

    if ($isHome) {
        // Вопросы и ответы — те же, что видны на странице.
        $graph[] = [
            '@type' => 'FAQPage',
            '@id' => $home.'#faq',
            'inLanguage' => $lang,
            'mainEntity' => collect(__('site.faq.items'))->map(fn ($i) => [
                '@type' => 'Question',
                'name' => $i['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']],
            ])->all(),
        ];

        // Главное видео галереи: видеоэкскурсия, а на праздники — новогоднее видео.
        $newYear = config('izumrud.season.new_year');
        $tour = collect(config('izumrud.gallery.videos'))
            ->reject(fn ($v) => $v['autoplay'] ?? true)
            ->first(fn ($v) => $newYear ? ! ($v['hide_on_new_year'] ?? false) : $v['category'] !== 'new_year');
        $tourSrc = $tour ? ($tour['src'] ?? "media/videos/{$tour['slug']}.mp4") : null;
        $tourFile = $tourSrc ? public_path($tourSrc) : null;
        if ($tourFile && is_file($tourFile)) {
            $isTour = $tour['slug'] === 'tour';
            $graph[] = [
                '@type' => 'VideoObject',
                '@id' => $home.'#'.$tour['slug'].'-video',
                'name' => $isTour ? __('site.schema.video') : __('site.gallery.videos.'.$tour['slug']).' — '.__('site.schema.alt_suffix'),
                'description' => $isTour ? __('site.schema.video_desc') : __('site.new_year.text'),
                'thumbnailUrl' => asset($tour['poster'] ?? "media/videos/{$tour['slug']}-poster.webp"),
                'contentUrl' => asset($tourSrc),
                'uploadDate' => date('c', filemtime($tourFile)),
                'duration' => $tour['duration'] ?? 'PT12S',
                'inLanguage' => $lang,
                'publisher' => ['@id' => $base.'#lodging'],
            ];
        }
    } else {
        $graph[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Izumrud', 'item' => $home],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $title ?? '', 'item' => url()->current()],
            ],
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
