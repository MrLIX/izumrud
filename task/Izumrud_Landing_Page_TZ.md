# IZUMRUD — техническое задание на разработку сайта

**Тип проекта:** Premium Family Retreat Landing Page  
**Локация:** Акташ (Oqtosh), Ташкентская область, Узбекистан  
**Языки:** Uzbek (UZ, Latin), Russian (RU)  
**Версия:** 1.0 — MVP  
**Назначение документа:** передача Claude, Codex или другой AI-модели для реализации production-ready проекта.

---

## 0. Инструкция для AI-разработчика

На основании настоящего ТЗ разработай полноценный работающий сайт, а не только UI-прототип. Реализуй frontend, backend, базу данных, локализацию, SEO, сохранение заявок, Telegram-уведомления, модерацию отзывов и интеграции. Используй реальные материалы владельца. Не придумывай адрес, координаты, цены, отзывы, фотографии объекта или условия проживания.

Перед реализацией изучи существующий репозиторий, если он предоставлен. Если репозиторий пуст, создай структуру проекта на рекомендуемом стеке. При отсутствии ключей интеграций используй конфигурацию, `.env.example` и корректные fallback-состояния. Не подменяй настоящую отправку заявки визуальной имитацией успеха. Все секреты должны оставаться на backend. Подготовь README и тесты основных сценариев.

Приоритеты: **бронирования и надежность → мобильный UX и SEO → визуальное качество → дополнительные интеграции**.

## 1. Описание и цели

Izumrud — уютная семейная дача в Акташе, рассчитанная на 10–12 человек. Здесь есть летний и зимний бассейны, сауна, спальни, комфортный холл, детская площадка, летняя кухня, беседка, игровые развлечения и коллекция настольных игр. Дача предназначена исключительно для семейного отдыха.

Сайт должен восприниматься как сайт небольшого премиального загородного курорта, а не объявление об аренде недвижимости.

Цели:

- Привлекать органический трафик из Google и Яндекса по русским и узбекским запросам.
- Демонстрировать атмосферу дачи через интерактивную видеоэкскурсию, реальные фотографии и тексты.
- Получать заявки на бронирование без регистрации и оплаты на сайте.
- Формировать доверие через отзывы реальных гостей и прозрачные условия.
- Продвигать официальные Instagram и Telegram.
- Доставлять заявки владельцу через Telegram Bot без необходимости постоянно открывать админку.

Основное позиционирование: **семейный отдых круглый год, где интересно и взрослым, и детям**.

## 2. Технологический стек

Рекомендуемый вариант (может быть адаптирован к существующему проекту):

| Компонент | Технология |
|---|---|
| Frontend | Nuxt 3/4, Vue 3, TypeScript |
| Rendering | SSR / hybrid rendering |
| Backend | Laravel REST API |
| Database | PostgreSQL |
| CSS | Tailwind CSS |
| Animation | GSAP + ScrollTrigger |
| Media storage | DigitalOcean Spaces / S3-compatible storage |
| Notifications | Telegram Bot API |
| Maps | Yandex Maps |
| Social feed | Official Instagram API |
| Analytics | GA4, Yandex Metrica, Meta Pixel |

Использовать поддерживаемые, совместимые стабильные версии. Для небольшого сайта не вводить сложную инфраструктуру без необходимости. Предусмотреть очереди Laravel для доставки уведомлений, планировщик для обновления Instagram и кеширование.

## 3. Языки и маршрутизация

- Узбекский язык (латиница) — основной.
- Русский язык — дополнительный.
- Независимые индексируемые страницы `/uz/` и `/ru/`.
- `/` ведет на основной язык; предусмотреть корректную SEO-стратегию редиректа или языковой страницы.
- Переключение языка сохраняет текущий раздел, где возможно; выбор запоминается.
- Все публичные тексты, формы, ошибки, подписи, FAQ, alt-тексты, SEO-метаданные локализованы.
- Не скрывать языковые версии за исключительно client-side переключателем.
- Архитектура допускает добавление английского языка в будущем.

## 4. Дизайн и информационная архитектура

### 4.1. Визуальное направление

Modern Luxury Retreat / Premium Family Escape. Спокойствие, близость к природе, уют, теплота, премиальная простота. Крупные фотографии, асимметричные editorial layouts, bento/masonry, свободное пространство, плавные анимации. Избегать шаблонных карточек, чрезмерных градиентов и агрессивных баннеров.

| Роль | Цвет |
|---|---|
| Primary emerald | `#123D32` |
| Dark green | `#10271F` |
| Accent green | `#527B63` |
| Cream | `#F5F2E9` |
| Warm beige | `#E8E1D3` |
| Text | `#202B25` |
| White | `#FFFFFF` |

Шрифты: Cormorant Garamond или аналогичный serif для заголовков; Manrope или аналогичный sans-serif для текста. Проверить кириллицу и узбекские символы. Использовать собственные фотографии Izumrud, не выдавать фотографии других объектов за реальные.

### 4.2. Структура главной страницы

1. Header / Navigation.
2. Hero: scroll-driven video tour.
3. About Izumrud + ключевые преимущества.
4. Accommodation & Amenities: комнаты, холл, бассейны, сауна, кухня, территория.
5. Entertainment: PlayStation, караоке, активные игры и детская площадка.
6. Board Games: самостоятельная коллекция настольных игр.
7. Gallery.
8. Family Only: условия проживания.
9. Reviews + форма отзыва.
10. FAQ.
11. Instagram & Telegram.
12. Location / Yandex Maps.
13. Booking + контакты.
14. Footer.

Кнопка бронирования должна быть доступна на протяжении всей страницы. На мобильных устройствах предусмотреть нижнюю панель «Позвонить / Telegram / Забронировать».

## 5. Header / Navigation

Логотип Izumrud, меню «О даче», «Удобства», «Развлечения», «Галерея», «Отзывы», «Контакты», UZ/RU, CTA «Забронировать».

В hero header прозрачный, расположен поверх видео. При прокрутке становится компактным с однотонным или полупрозрачным фоном. На мобильных — hamburger menu, удобные якорные переходы и постоянный доступ к бронированию.

## 6. Hero — интерактивная видеоэкскурсия

### 6.1. Поведение

Главный визуальный эффект — scroll-driven video. Первый кадр отображается сразу на весь экран. Прокрутка вниз перемещает видео вперед, прокрутка вверх — назад. Когда пользователь останавливается, видео останавливается. Это не обычное autoplay-видео.

Сценарий: внешний вид → вход на территорию → летний бассейн и двор → вход в дом → холл → спальни → зимний бассейн и сауна → развлечения. Последовательность адаптировать к фактическому исходному видео.

Реализация: GSAP ScrollTrigger, pinned container, синхронизация normalized scroll progress с `video.currentTime` либо оптимизированной последовательностью кадров. Плавный seeking без блокирования обычной прокрутки. Ориентировочная длина секции — 3–5 высот экрана. Обязательны кнопка пропуска экскурсии и прямой переход к бронированию.

### 6.2. Первый экран — готовый контент

**RU**

- Eyebrow: IZUMRUD — OQTOSH
- H1: Семейная дача с бассейном в Акташе
- Слоган: Место, где семья становится ближе.
- Описание: Уютный загородный отдых для всей семьи среди природы Акташа. Летний и зимний бассейны, комфортные комнаты и развлечения для детей и взрослых.
- CTA: Забронировать отдых
- Secondary CTA: Исследовать Izumrud
- Badge: Только для семейного отдыха

**UZ**

- Eyebrow: IZUMRUD — OQTOSH
- H1: Oqtoshda basseynli oilaviy dala hovli
- Slogan: Oila yanada yaqinlashadigan maskan.
- Description: Oqtosh tabiatida butun oila uchun shinam dam olish. Yozgi va qishki basseynlar, qulay xonalar, bolalar va kattalar uchun ko‘ngilochar mashg‘ulotlar.
- CTA: Dam olishni band qilish
- Secondary CTA: Izumrud bilan tanishing
- Badge: Faqat oilaviy dam olish uchun

### 6.3. Тексты по ходу экскурсии

| Кадр | RU | UZ |
|---|---|---|
| Территория | Вдали от городской суеты. | Shahar shovqinidan uzoqda. |
| Холл | Уют, в который хочется возвращаться. | Yana qaytgingiz keladigan shinam maskan. |
| Бассейны | Ваш отдых в любое время года. | Yilning har qanday faslida maroqli dam oling. |
| Развлечения | Больше времени вместе. Больше счастливых воспоминаний. | Birga o‘tgan ko‘proq vaqt, unutilmas xotiralar. |

### 6.4. Видео и производительность

- Poster image отображается до готовности видео; не показывать пустой экран.
- MP4 H.264, оптимизированное для seeking кодирование, подходящий интервал keyframes, HTTP Range Requests, fast start.
- Отдельная оптимизированная мобильная версия. Проверить Safari/iOS и встроенные браузеры Instagram/Telegram.
- `muted`, `playsinline`, без звука по умолчанию; обработать ошибки загрузки и seeking.
- `prefers-reduced-motion`: статичный hero или обычная последовательность фотографий без pinned анимации.
- Fallback для медленного соединения и неподдерживаемых браузеров.
- Минимизировать одновременную загрузку тяжелых ресурсов; выбор варианта видео по устройству, CDN и кеширование.
- Тексты должны присутствовать в HTML при SSR, а не внутри видео/canvas. Информация и CTA доступны независимо от прокрутки.

## 7. About Izumrud — о даче

**H2 RU:** Ваше семейное место в Акташе

Izumrud — уютная семейная дача в Акташе, созданная для тех, кто хочет отдохнуть от городской суеты, провести время с близкими и насладиться природой. Здесь можно плавать в бассейне, устраивать семейные обеды на свежем воздухе, играть с детьми и проводить теплые вечера за любимыми настольными играми. В Izumrud комфортно отдыхать в любое время года.

**H2 UZ:** Oqtoshdagi oilaviy dam olish maskaningiz

Izumrud — shahar shovqinidan uzoqlashib, yaqinlaringiz bilan maroqli vaqt o‘tkazish va tabiatdan bahramand bo‘lish uchun yaratilgan Oqtoshdagi shinam oilaviy dala hovli. Bu yerda basseynda cho‘milish, ochiq havoda oilaviy dasturxon atrofida yig‘ilish, bolalar bilan o‘ynash va sevimli stol o‘yinlari bilan unutilmas oqshomlar o‘tkazish mumkin. Izumrudda yilning har qanday faslida qulay dam olish uchun barcha sharoitlar mavjud.

Показатели: 10–12 гостей / 10–12 mehmon; 3 спальни / 3 yotoqxona; 2 бассейна / 2 basseyn; 3 санузла / 3 sanuzel; 4 сезона отдыха / 4 fasl dam olish.

## 8. Accommodation & Amenities

H2 RU: Всё для комфортного отдыха  
H2 UZ: Qulay dam olish uchun barcha sharoitlar

Использовать фотографии каждого пространства и короткие эмоциональные заголовки. Не показывать неподтвержденные размеры или оборудование.

### 8.1. Спальные комнаты / Yotoqxonalar

RU: Уютные комнаты для всей семьи. Одна отдельная спальня с собственным санузлом, одна комната с тремя кроватями, одна — с пятью. Всего три санузла. Дача рассчитана на 10–12 гостей.

UZ: Butun oila uchun shinam xonalar. Bitta alohida yotoqxona o‘z sanuzeli bilan, bitta xonada uchta, yana bir xonada beshta karavot mavjud. Jami uchta sanuzel. Dala hovli 10–12 kishiga mo‘ljallangan.

### 8.2. Летний и зимний бассейны / Yozgi va qishki basseynlar

RU: Купальный сезон круглый год. Летом наслаждайтесь открытым бассейном, а в прохладное время года — уютом закрытого бассейна и сауны.

UZ: Yilning har faslida basseynda dam oling. Yozda ochiq basseyndan, salqin kunlarda esa yopiq basseyn va saunadan bahramand bo‘ling.

### 8.3. Холл / Mehmonxona

RU: Пространство, которое объединяет. Просторный холл с мягким диваном, TV-зоной, игровой консолью, караоке и кухней — место для семейных вечеров.

UZ: Oilani birlashtiradigan makon. Keng mehmonxona, yumshoq divan, televizor, o‘yin konsoli, karaoke va oshxona — oilaviy oqshomlar uchun qulay joy.

### 8.4. Кухня и территория / Oshxona va hovli

RU: Семейные обеды на свежем воздухе. Внутренняя и летняя кухни, барбекю, беседка, зеленый двор, детская площадка.

UZ: Ochiq havoda oilaviy dasturxon. Uy ichidagi va yozgi oshxona, barbekyu, ayvon, ko‘kalamzor hovli va bolalar maydonchasi.

### 8.5. Комфорт круглый год / Har faslda qulaylik

Теплый пол / issiq pol; радиаторы / isitish radiatorlari; кондиционеры / konditsionerlar; Wi-Fi; сауна / sauna. Не заявлять температуру воды, круглосуточность или дополнительные услуги без подтверждения.

## 9. Entertainment — развлечения

**H2 RU:** Здесь никто не скучает

Izumrud — это не только бассейн и загородный отдых. Здесь каждый член семьи найдет занятие по душе: от активных игр до уютных семейных вечеров.

**H2 UZ:** Bu yerda hech kim zerikmaydi

Izumrud — faqat basseyn va tabiat qo‘ynidagi dam olish emas. Bu yerda oilaning har bir a’zosi o‘ziga yoqadigan mashg‘ulotni topadi.

| RU | UZ | Визуальный материал |
|---|---|---|
| PlayStation | PlayStation | Консоль и TV-зона |
| Караоке | Karaoke | Микрофоны и зона отдыха |
| Настольный теннис | Stol tennisi | Реальный стол |
| Настольный футбол | Stol futboli | Реальный кикер |
| Аэрохоккей | Aeroxokkey | Реальный игровой стол |
| Детская площадка | Bolalar maydonchasi | Реальная площадка |

Каждый элемент — фото, название, короткое описание. PlayStation: в исходных данных встречаются PS4 и PS5, поэтому до уточнения использовать общее название; модель сделать настраиваемой.

## 10. Board Games Collection

**H2 RU:** Самые теплые вечера — за одним столом

Отложите телефоны, соберитесь всей семьей и проведите вечер за любимыми настольными играми. Смех, азарт, живое общение и моменты, которые запоминаются надолго.

**H2 UZ:** Eng fayzli oqshomlar — bir davrada

Telefonlarni bir chetga qo‘yib, butun oila bilan sevimli stol o‘yinlarini o‘ynang. Quvonch, samimiy suhbatlar va uzoq vaqt esda qoladigan unutilmas lahzalar.

Коллекция: Monopoly (или фактически имеющийся аналог), Mafia, UNO, Bunker, Лото / Loto, Домино / Domino, Шахматы / Shaxmat, Шашки / Shashka, Jenga и другие игры.

Карточка игры: реальная фотография коробки/комплекта, название, категория, необязательные количество игроков и описание. Категории: все, семейные, стратегические, классические, для компании. Игры можно относить к нескольким категориям при необходимости. Desktop: выразительная сетка или горизонтальная коллекция; mobile: swipe-карусель. Не выдумывать количество игроков или наличие конкретных изданий.

## 11. Gallery — фотогалерея

H2 RU: Познакомьтесь с Izumrud ближе  
H2 UZ: Izumrud bilan yaqindan tanishing

- 8–12 лучших фотографий на главной; кнопка «Смотреть все фотографии / Barcha suratlarni ko‘rish».
- Категории: все, территория, бассейны, интерьер, спальни, развлечения, настольные игры.
- Masonry/bento grid, фильтрация, полноэкранный lightbox, swipe, стрелки, Escape и клавиатурная навигация.
- Хранение в собственном файловом хранилище; не зависеть от Instagram.
- WebP/AVIF, responsive sizes, lazy loading вне первого экрана, реальные alt-тексты на двух языках.
- Загрузка владельцем через защищенный интерфейс или документированный способ управления контентом; удаление и сортировка фотографий.

## 12. Family Only — правила проживания

**H2 RU:** Создано специально для семей

Izumrud — территория спокойного и комфортного семейного отдыха. Мы принимаем только семьи. При заселении необходимо предъявить свидетельство о браке. Коллективы и несемейные компании не принимаются. Курение внутри дома запрещено.

**H2 UZ:** Faqat oilaviy dam olish uchun

Izumrud — tinch va qulay oilaviy dam olish maskani. Dala hovlimiz faqat oilalar uchun mo‘ljallangan. Joylashish vaqtida nikoh guvohnomasi taqdim etilishi kerak. Jamoalar va oilaviy bo‘lmagan guruhlar qabul qilinmaydi. Uy ichida chekish taqiqlanadi.

Правило отображается в hero, отдельном блоке, FAQ и форме бронирования. Оформить спокойно и четко, без агрессивных предупреждений. Не собирать фотографии свидетельств о браке на сайте. До запуска владельцу следует проверить применимые правовые требования к условиям размещения и обработке персональных данных.

## 13. Reviews — отзывы гостей

H2 RU: Воспоминания наших гостей  
H2 UZ: Mehmonlarimizning taassurotlari

Показывать только реальные, прошедшие модерацию отзывы. Карточка: имя, рейтинг 1–5, текст, дата посещения, дата публикации; фото гостя — опционально с согласия. Частично скрытый телефон (например `+998 90 *** ** 74`) — только с отдельного согласия. Полный номер доступен только авторизованному владельцу/модератору; не передавать его в публичный HTML/API. Публичное раскрытие номера или возможность звонка гостю по умолчанию не реализовывать — это дополнительная функция, требующая отдельного согласия автора и уточнения владельца.

Форма: имя, телефон, дата посещения, оценка 1–5, текст, согласие на обработку данных, отдельное необязательное согласие на отображение маски номера. Проверять дату посещения, длину текста и рейтинг на backend.

Success RU: Спасибо за ваш отзыв! Он будет опубликован после модерации.  
Success UZ: Fikringiz uchun rahmat! Izohingiz tekshiruvdan so‘ng e’lon qilinadi.

Статусы: `pending`, `published`, `rejected`. Новый отзыв вызывает Telegram-уведомление. Модерация через защищенный интерфейс и/или Telegram inline-кнопки. Возможность ручного добавления реального отзыва. Отметка «Подтвержденный гость» только после проверки проживания. Не добавлять фиктивные отзывы или рейтинги. Если отзывов пока нет, показывать корректный empty state.

## 14. FAQ — готовые тексты

H2 RU: Всё, что нужно знать перед отдыхом  
H2 UZ: Dam olishdan oldin bilishingiz kerak bo‘lgan ma’lumotlar

| Вопрос RU | Ответ RU | Savol UZ | Javob UZ |
|---|---|---|---|
| Где находится Izumrud? | В Акташе, Ташкентская область. Маршрут доступен в разделе «Как нас найти». | Izumrud qayerda joylashgan? | Toshkent viloyatining Oqtosh hududida. Yo‘nalishni «Bizni qanday topish mumkin» bo‘limidan ko‘ring. |
| Сколько человек может разместиться? | Дача рассчитана на 10–12 гостей. | Necha kishi joylashishi mumkin? | Dala hovli 10–12 kishiga mo‘ljallangan. |
| Можно ли отдыхать зимой? | Да, есть зимний бассейн, сауна, теплые полы и отопление. | Qishda ham dam olish mumkinmi? | Ha, qishki basseyn, sauna, issiq pol va isitish tizimi mavjud. |
| Есть ли развлечения для детей? | Да, детская площадка, игровая консоль, настольные игры и другие развлечения. | Bolalar uchun o‘yinlar bormi? | Ha, bolalar maydonchasi, o‘yin konsoli, stol o‘yinlari va boshqa mashg‘ulotlar mavjud. |
| Можно ли приехать с друзьями или коллективом? | Izumrud предназначен только для семей. Несемейные компании и коллективы не принимаются. | Do‘stlar yoki jamoa bilan kelish mumkinmi? | Izumrud faqat oilalar uchun. Oilaviy bo‘lmagan guruhlar va jamoalar qabul qilinmaydi. |
| Сколько стоит аренда? | Оставьте заявку или свяжитесь с нами для уточнения цены на выбранные даты. | Ijara narxi qancha? | Tanlangan sanalar uchun narxni bilish maqsadida ariza qoldiring yoki biz bilan bog‘laning. |
| Можно ли курить внутри дома? | Нет, курение внутри дома запрещено. | Uy ichida chekish mumkinmi? | Yo‘q, uy ichida chekish taqiqlanadi. |
| Как забронировать дачу? | Выберите даты, оставьте имя и телефон. Мы свяжемся для подтверждения. | Dala hovlini qanday band qilish mumkin? | Sanalarni tanlang, ism va telefon raqamingizni qoldiring. Bandlovni tasdiqlash uchun siz bilan bog‘lanamiz. |

После подтверждения владельцем добавить вопросы о времени заезда/выезда, предоплате и отмене. FAQ должен быть доступен в SSR HTML и через accessible accordion; не обещать FAQ rich results в поиске.

## 15. Instagram & Telegram

H2 RU: Больше моментов из Izumrud  
H2 UZ: Izumruddagi unutilmas lahzalar

Instagram: показать последние 3–6 публикаций официального профессионального аккаунта, фото, карусели и Reels с кликабельными превью, ссылками на оригиналы и кнопкой подписки. Использовать разрешенный официальный API, backend-кеш, плановое обновление, настройку access token. При отсутствии API/ошибке показывать последние успешно загруженные публикации либо скрывать ленту с сохранением ссылки на профиль. Не использовать несанкционированный scraping.

Telegram: https://t.me/izumrud_oqtosh

RU: Подписывайтесь на наш Telegram, чтобы первыми узнавать о новостях и специальных предложениях.

UZ: Yangiliklar va maxsus takliflardan birinchilardan bo‘lib xabardor bo‘lish uchun Telegram kanalimizga obuna bo‘ling.

Ссылка Instagram пока не предоставлена; хранить в конфигурации. Не публиковать placeholder как настоящий аккаунт.

## 16. Location / Yandex Maps

H2 RU: Ваш отдых ближе, чем кажется  
H2 UZ: Dam olish maskaningiz siz o‘ylagandan ham yaqin

Показывать Акташ (Oqtosh), Ташкентская область, точный адрес после подтверждения, минималистичную карту Яндекса и собственный маркер Izumrud. По возможности убрать лишние controls и визуальные слои средствами официального API, не скрывая обязательную атрибуцию и элементы по условиям сервиса.

Кнопки: «Построить маршрут / Yo‘nalishni tuzish», «Открыть в Яндекс Картах / Yandex Xaritalarda ochish», «Позвонить нам / Qo‘ng‘iroq qilish». При нажатии на маршрут открывается Яндекс Карты с конечной точкой из конфигурации; начальную точку определяет приложение пользователя. Проверить mobile deep-link и web fallback. Загружать интерактивную карту отложенно, дать прямую ссылку даже при ошибке виджета.

Точные координаты, адрес и ключ API должны быть предоставлены владельцем. Не размещать произвольную точку.

## 17. Booking — основная конверсия

**H2 RU:** Ваш следующий семейный отдых начинается здесь

Выберите удобные даты и оставьте свои контактные данные. Мы свяжемся с вами в ближайшее время, уточним детали и подтвердим бронирование.

**H2 UZ:** Navbatdagi oilaviy dam olishingiz shu yerdan boshlanadi

O‘zingizga qulay sanalarni tanlang va aloqa ma’lumotlaringizni qoldiring. Tez orada siz bilan bog‘lanib, tafsilotlarni aniqlashtiramiz va bandlovingizni tasdiqlaymiz.

### 17.1. Поля

| Поле | RU | UZ | Validation |
|---|---|---|---|
| name | Ваше имя | Ismingiz | required, разумная длина |
| phone | Номер телефона | Telefon raqamingiz | required, нормализация номера |
| check_in | Дата заезда | Kelish sanasi | required, сегодня или позже |
| check_out | Дата выезда | Ketish sanasi | required, строго позже check_in |
| consent | Согласие с условиями | Shartlarga rozilik | required |

Маска `+998 XX XXX XX XX` с возможностью поддержать другие корректные международные номера. Использовать E.164 в базе. Календарь диапазона дат, локализация, timezone Asia/Tashkent. Прошедшие даты запрещены. Дополнительно можно показать число ночей. Не требовать регистрации, email, пароля, предоплаты или платежной интеграции.

На первом этапе не показывать занятые/свободные даты. Выбранный диапазон — запрос, а не подтвержденная доступность.

Consent RU: Я ознакомился с условиями семейного отдыха и согласен на обработку контактных данных.  
Consent UZ: Oilaviy dam olish shartlari bilan tanishdim va aloqa ma’lumotlarimga ishlov berilishiga roziman.

CTA RU: Отправить заявку на бронирование  
CTA UZ: Bandlov uchun ariza yuborish

### 17.2. Success state

RU: Спасибо! Ваша заявка получена. Мы свяжемся с вами в ближайшее время для уточнения деталей. Бронирование считается подтвержденным только после согласования с администрацией Izumrud.

UZ: Rahmat! Arizangiz qabul qilindi. Tafsilotlarni aniqlashtirish uchun tez orada siz bilan bog‘lanamiz. Bandlov Izumrud ma’muriyati bilan kelishilganidan so‘ng tasdiqlanadi.

После сохранения показывать идентификатор заявки и альтернативные способы связи: телефон и Telegram. При ошибке не терять введенные данные, выводить локализованное сообщение. Защитить от повторной отправки, блокировать кнопку на время запроса. Успех показывать после фактического сохранения в БД, а не после отправки сообщения в Telegram.

## 18. Telegram Bot Notifications

Основной интерфейс обработки бронирований — Telegram, без отдельной полноценной CRM. Все заявки сохраняются в PostgreSQL; после успешной транзакции ставится задача доставки уведомления. Ошибка Telegram не должна приводить к потере заявки.

### 18.1. Пример сообщения владельцу

```text
🏡 IZUMRUD — Новая заявка #1042
👤 Имя: [имя клиента]
📱 Телефон: [полный номер, только в приватном чате владельца]
📅 Заезд: 12.12.2026
📅 Выезд: 14.12.2026
🌙 Количество ночей: 2
🌐 Язык: UZ
📣 Источник: Instagram Ads
🕐 Получено: [Asia/Tashkent]
```

Inline-кнопки: «Связались», «Подтвердить», «Отклонить». Статусы: `new`, `contacted`, `confirmed`, `rejected`. Сохранять изменения в БД, показывать актуальный статус в сообщении, обрабатывать повторные callback без повторного изменения. Подтверждение в боте — внутреннее действие: владелец отдельно связывается с гостем. Автоматически не отправлять гостю сообщение через Telegram, если он не инициировал общение с ботом.

### 18.2. Отзывы

Новый отзыв отправляет владельцу имя, рейтинг, дату посещения, текст, телефон и ID. Кнопки «Опубликовать», «Отклонить». После публикации обновить статус и время публикации; защитить от повторных callback.

### 18.3. Технические требования

- Bot token только на backend; webhook secret проверяется по заголовку Telegram.
- Allowlist разрешенных Telegram user IDs и проверка chat ID для операций.
- Приватный чат/группа с ограниченным доступом, поскольку сообщения содержат персональные данные.
- Экранирование пользовательского текста для выбранного Telegram parse mode.
- Очередь и retry/backoff, учет статуса доставки, failed jobs, возможность повторной отправки.
- Idempotency для заявок, delivery и callback; учитывать, что при неопределенном сетевом ответе Telegram возможны повторные сообщения.
- Журнал смены статусов: кто, когда, прежнее и новое состояние.
- Не включать токены или полные телефоны в общедоступные логи.

Environment variables:

```dotenv
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
TELEGRAM_ADMIN_IDS=
TELEGRAM_WEBHOOK_SECRET=
```

## 19. Управление контентом и минимальная админка

Не разрабатывать полноценную CMS и отдельную CRM бронирований в MVP. Статический контент хранить в структурированных конфигурациях и файлах локализации. Предусмотреть документированный способ изменения контактов, соцсетей, координат, SEO, правил, удобств и видео.

Минимальный защищенный раздел `/admin/reviews`: список, фильтры по статусу, просмотр, ручное добавление реальных отзывов, редактирование, публикация, отклонение, удаление. Модерация доступна также через Telegram. Для загрузки и сортировки фотографий и карточек игр допустим компактный административный экран; если он не реализуется, предоставить однозначную инструкцию загрузки в S3 и изменения данных. Не создавать большую CMS без отдельного согласования.

Администратор: защищенная аутентификация, ограничение попыток входа, CSRF где применимо, авторизация на каждом административном endpoint. Не использовать hardcoded пароль.

## 20. Database schema

Рекомендуемая схема; разработчик может расширить ее при необходимости. Использовать migrations, foreign keys где применимо, индексы по статусам/датам, timestamps. Хранить даты проживания как `date`, события — timestamps с корректной timezone.

### bookings

```text
id, name, phone, check_in, check_out, status, locale, source,
utm_source, utm_medium, utm_campaign, utm_content, utm_term,
consent_at, telegram_message_id, notification_status,
idempotency_key, created_at, updated_at
```

### reviews

```text
id, name, phone, rating, review_text, visit_date, status,
locale, is_verified, consent_at, show_masked_phone,
published_at, created_at, updated_at
```

### gallery_images

```text
id, image_url, category, alt_ru, alt_uz, sort_order,
is_active, created_at, updated_at
```

### board_games

```text
id, name_ru, name_uz, description_ru, description_uz,
image_url, category, min_players, max_players, sort_order,
is_active, created_at, updated_at
```

Дополнительно: `users` для админов; `status_history`/audit log; Laravel jobs/failed_jobs либо другой механизм outbox; кеш Instagram-публикаций. Выбор структур хранения контента должен быть последовательным: не дублировать один источник истины одновременно в конфигурации и БД.

### 20.1. Предлагаемые API endpoints

| Method | Path | Назначение |
|---|---|---|
| POST | `/api/bookings` | Создать заявку, сохранить и инициировать уведомление |
| GET | `/api/reviews` | Только опубликованные отзывы с безопасными публичными полями |
| POST | `/api/reviews` | Отправить отзыв на модерацию |
| GET | `/api/gallery` | Активные фотографии |
| GET | `/api/board-games` | Активные игры |
| GET | `/api/social/instagram` | Кешированная публичная лента |
| POST | `/api/telegram/webhook` | Защищенные callback и updates |

SSR может обращаться к внутреннему API. Публичные GET endpoints не должны раскрывать телефоны, токены, черновики или данные бронирований. Для админских CRUD использовать отдельные защищенные endpoints. Возвращать согласованные коды 201/200, 422, 429 и 5xx; локализованные ошибки.

## 21. SEO — обязательный приоритет

### 21.1. Ключевые запросы

**RU:** дача в Акташе; дача Акташ аренда; семейная дача в Акташе; снять дачу в Акташе; дача с бассейном Акташ; дача с зимним бассейном; дача с сауной в Акташе; дача для семейного отдыха; дача на 10–12 человек; дача недалеко от Ташкента; семейная дача с бассейном; дача для отдыха с детьми.

**UZ:** Oqtosh dacha; Oqtoshda dacha; Oqtosh dacha ijarasi; Oqtoshda dala hovli; oilaviy dacha; basseynli dacha; qishki basseynli dacha; Oqtoshda oilaviy dam olish; Toshkent viloyatida dacha; 10–12 kishilik dacha.

Это гипотезы семантического ядра, а не подтвержденная статистика частотности. При дальнейшем продвижении проверять реальный спрос и поисковые запросы. Не применять keyword stuffing, скрытые ключевые слова или дублированные страницы.

### 21.2. Готовые метаданные главной

**RU Title:** Дача в Акташе с бассейном — Izumrud | Семейный отдых

**RU Description:** Семейная дача Izumrud в Акташе на 10–12 человек. Летний и зимний бассейны, сауна, 3 спальни, детская площадка и развлечения. Оставьте заявку на бронь.

**UZ Title:** Oqtoshda oilaviy dacha va basseyn — Izumrud

**UZ Description:** Oqtoshdagi Izumrud oilaviy dala hovlisi. 10–12 kishilik joy, yozgi va qishki basseyn, sauna, 3 yotoqxona va bolalar maydonchasi. Hoziroq bandlov uchun ariza qoldiring.

### 21.3. Technical SEO

- SSR/prerender: полезный контент, H1/H2/H3, ссылки, основной FAQ и метаданные в первоначальном HTML; контент не должен зависеть от скролла, видео или действий пользователя.
- Один основной H1 на страницу; семантическая иерархия заголовков, semantic HTML.
- Уникальные Title/Description для каждой версии; self-referencing canonical; взаимные `hreflang="ru"` и `hreflang="uz"`; при необходимости `x-default`.
- Sitemap.xml с каноническими индексируемыми URL, robots.txt, корректные HTTP status codes, HTTPS, 404.
- Open Graph и social previews с реальной фотографией; favicon.
- Описательные имена файлов (например `izumrud-oqtosh-winter-pool.webp`), локализованные alt-тексты, responsive images.
- Исключить админку, черновики, внутренние страницы и staging из индекса; staging защищать авторизацией.
- Проверить Google Search Console и Яндекс Вебмастер после запуска.

### 21.4. Structured data

JSON-LD: подходящий `VacationRental` или `LodgingBusiness`, `Accommodation`, `Organization`, `PostalAddress`, `GeoCoordinates`; `BreadcrumbList` для будущих внутренних страниц; часы работы только при наличии достоверного графика. Выбрать корректный набор взаимосвязанных сущностей и валидировать его. Для VacationRental отдельно проверить применимость требований Google к специальным поисковым результатам. Не гарантировать rich results или звезды. Не выдумывать AggregateRating, отзывы, цены или координаты. FAQ schema не является обязательной и не гарантирует расширенный результат.

### 21.5. Будущее развитие

При наличии уникального контента добавить страницы `/ru/gallery/`, `/ru/family-vacation/`, `/ru/winter-pool/`, `/ru/entertainment/`, `/ru/contacts/` и эквивалентные `/uz/`. Не создавать тонкие SEO-страницы только ради ключевых слов. В MVP достаточно полноценных языковых landing pages.

### 21.6. Local SEO

Оформить карточки объекта в Google Maps/Яндекс Картах при соответствии требованиям платформ. Единые название, адрес и телефон (NAP) на сайте и внешних ресурсах. Реальные фотографии, настоящие отзывы, актуальные контакты. Подтвердить точное написание адреса. Отслеживать индексацию и запросы после запуска.

## 22. Analytics & Marketing

Интеграции: GA4, Google Search Console, Yandex Metrica, Meta Pixel. Ключи через конфигурацию. Учитывать согласие пользователя на необязательные аналитические и рекламные cookies. Не передавать имена, телефоны и тексты отзывов в обычные события аналитики.

События: `booking_click`, `booking_form_start`, `booking_submit_success`, `booking_submit_error`, `phone_click`, `telegram_click`, `instagram_click`, `directions_click`, `gallery_open`, `review_submit`, `video_tour_complete`.

Главная конверсия: `booking_submit_success` — только после сохранения заявки, один раз на успешную заявку. Сохранять UTM source/medium/campaign/content/term и источник перехода вместе с заявкой; при отсутствии надежного источника использовать `direct/unknown`, не выдумывать attribution.

## 23. Mobile & Accessibility

Фиксированная нижняя панель «Позвонить / Telegram / Забронировать» с учетом safe areas. Не перекрывать формы, контент, системные элементы и клавиатуру. Проверить устройства с небольшими экранами, планшеты и desktop. Проверить Safari/iOS, Chrome/Android, встроенные браузеры Instagram/Telegram.

Обеспечить достаточный контраст, видимый keyboard focus, корректные labels, aria-состояния меню/accordion, доступную модальность lightbox, понятные сообщения об ошибках, поддержку reduced motion и возможность пройти сайт без видеоэффекта.

## 24. Performance

Цели: Lighthouse Mobile Performance 90+ при контролируемом тестировании; LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1 (ориентиры Core Web Vitals, оценка полевых показателей после запуска). Не считать достижения гарантированными без тестирования.

CDN, responsive images, оптимизированные видео и шрифты, poster image, lazy load карты и Instagram, кеш API, ограничение сторонних скриптов, размеры медиа заданы заранее. Первый экран не должен ждать полной загрузки видео. Не загружать тяжелую desktop и mobile версии одновременно.

## 25. Security & Privacy

- Backend validation всех форм; rate limiting, honeypot или подходящая антиспам-защита.
- XSS, CSRF где применимо, параметризованные запросы/ORM, ограниченные CORS, HTTPS.
- Приватные ключи только на backend; `.env` не коммитить.
- Авторизация административных маршрутов, защищенные callback Telegram.
- Ограниченный доступ к персональным данным, документированный срок хранения, удаление данных по применимым требованиям.
- Политика конфиденциальности и правила проживания RU/UZ; юридические формулировки согласовать с владельцем перед запуском.
- Публичный API отзывов возвращает только разрешенные поля, маску номера при отдельном согласии. Полные номера не публикуются.
- Проверять тип, размер и содержимое загружаемых изображений; не допускать исполнения загруженных файлов.
- Резервное копирование БД и медиа, мониторинг failed jobs и ошибок.

## 26. Footer

Логотип Izumrud, описание «Семейная дача в Акташе / Oqtoshdagi oilaviy dala hovli», телефон **+998 90 143 47 74**, кликабельный `tel:+998901434774`, Telegram **@izumrud_oqtosh**, ссылка Instagram из конфигурации, подтвержденный адрес, навигация, политика конфиденциальности, правила проживания, Copyright © Izumrud.

## 27. Acceptance criteria / тестирование

- [ ] Русская и узбекская версии работают, локализованы и индексируются независимо.
- [ ] Hero управляется скроллом вперед и назад, корректно останавливается; работает skip и fallback.
- [ ] Основные тексты и CTA доступны без воспроизведения видео.
- [ ] Галерея: категории, сортировка, реальные фото, lightbox, mobile swipe.
- [ ] Отдельная коллекция настольных игр и активных развлечений.
- [ ] Форма бронирования валидирует данные, сохраняет заявку в PostgreSQL и не создает дубликаты при повторной отправке.
- [ ] Неверная дата, отсутствие согласия и некорректный телефон отклоняются backend.
- [ ] Telegram получает уведомление; при сбое Telegram заявка остается в БД и доставка повторяется.
- [ ] Только авторизованные владельцы могут изменять статусы через бота.
- [ ] Отзывы не публикуются без модерации; публичный API не раскрывает полный телефон.
- [ ] Ручное добавление реальных отзывов и управление галереей/играми доступно предусмотренным способом.
- [ ] Яндекс Карты открывают корректный маршрут после настройки координат.
- [ ] Instagram Feed поддерживает кеш и fallback.
- [ ] Семейные правила и контакты доступны на всех языках.
- [ ] SEO: canonical, hreflang, sitemap, robots, OG, JSON-LD, корректные статусы.
- [ ] Аналитика не передает персональные данные; конверсия не дублируется.
- [ ] Мобильная версия, accessibility, клавиатура, slow network и reduced motion проверены.
- [ ] Нет фиктивных отзывов, неподтвержденных цен, неверных координат и фотографий других объектов.
- [ ] Автоматизированные тесты бронирований, отзывов, авторизации и Telegram callback проходят.

## 28. Deliverables

- Полный frontend/backend source code.
- Database migrations, безопасные начальные настройки, `.env.example` без секретов.
- README: локальный запуск, архитектура, тестирование.
- Production deployment guide (HTTPS, storage, queue worker, scheduler, webhook, backups).
- Инструкции подключения Telegram Bot, Instagram API и Yandex Maps.
- Инструкции загрузки фото, видео, добавления игр, изменения текстов и контактов.
- SEO checklist и инструкция подключения Search Console/Яндекс Вебмастер.
- Тесты ключевых сценариев и список известных ограничений.

Сайт должен быть готов к production deployment после предоставления реальных материалов и секретов интеграций, а не представлять собой только визуальный прототип.

## 29. Данные владельца и открытые вопросы

| Данные | Значение / статус |
|---|---|
| Название | Izumrud / Изумруд |
| Локация | Акташ / Oqtosh, Ташкентская область |
| Телефон | +998 90 143 47 74 |
| Telegram | https://t.me/izumrud_oqtosh |
| Instagram | Предоставить точную ссылку и доступ API |
| Вместимость | 10–12 человек |
| Спальни / санузлы | 3 / 3 |
| Бассейны | Летний и зимний |
| Сауна | Есть |
| PlayStation | Уточнить PS4, PS5 или обе модели |
| Координаты / точный адрес | Предоставить |
| Домен | Предоставить |
| Видео для scroll tour | Предоставить исходники, адаптировать монтаж |
| Фотографии | Предоставить реальные фото объекта и игр |
| Цены, заезд/выезд, предоплата, отмена | Уточнить, не публиковать вымышленные данные |
| Публичный телефон автора отзыва | По умолчанию только маска с согласия; отдельно уточнить идею возможности звонка |
| Telegram credentials | Настроить приватно через environment |
| Правила и privacy | Проверить перед публикацией |

Дополнительные поля `.env.example` (имена могут быть адаптированы):

```dotenv
APP_URL=
APP_TIMEZONE=Asia/Tashkent
DB_CONNECTION=pgsql
DB_HOST=
DB_PORT=5432
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=
AWS_BUCKET=
AWS_ENDPOINT=
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
TELEGRAM_ADMIN_IDS=
TELEGRAM_WEBHOOK_SECRET=
INSTAGRAM_ACCESS_TOKEN=
INSTAGRAM_ACCOUNT_ID=
INSTAGRAM_PROFILE_URL=
YANDEX_MAPS_API_KEY=
PROPERTY_LATITUDE=
PROPERTY_LONGITUDE=
GA4_MEASUREMENT_ID=
YANDEX_METRIKA_ID=
META_PIXEL_ID=
```

## 30. Справочная документация

- Nuxt: https://nuxt.com/docs
- Laravel: https://laravel.com/docs
- GSAP ScrollTrigger: https://gsap.com/docs/v3/Plugins/ScrollTrigger/
- Telegram Bot API: https://core.telegram.org/bots/api
- Instagram Platform: https://developers.facebook.com/docs/instagram-platform/
- Yandex Maps API: https://yandex.ru/maps-api/
- Google Search Central: https://developers.google.com/search/docs
- VacationRental structured data: https://developers.google.com/search/docs/appearance/structured-data/vacation-rental

Проверить актуальные версии и требования официальных API при реализации.

---

**Основной слоган бренда:**

**RU:** Место, где семья становится ближе.  
**UZ:** Oila yanada yaqinlashadigan maskan.
