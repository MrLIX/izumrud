import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';

const IZ = window.IZ || { locale: 'uz', api: '/api', i18n: { nights: {}, errors: {} }, analytics: {} };

/* ---------------------------------------------------------------- helpers */

const tashkentToday = () => new Intl.DateTimeFormat('en-CA', { timeZone: IZ.timezone || 'Asia/Tashkent' }).format(new Date());

const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

const uuid = () =>
    window.crypto?.randomUUID?.() ||
    'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (crypto.getRandomValues(new Uint8Array(1))[0] & 15) >> 0;
        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });

/** Маска +998 XX XXX XX XX; другие международные номера оставляем как есть (+ и цифры). */
export function formatPhone(value) {
    let v = String(value || '').replace(/[^\d+]/g, '');
    if (!v) return '';
    if (!v.startsWith('+')) v = (v.length <= 9 && !v.startsWith('998') ? '+998' : '+') + v;
    v = '+' + v.slice(1).replace(/\+/g, '');
    if (!v.startsWith('+998')) return v.slice(0, 16);
    const d = v.slice(4, 13);
    const parts = [d.slice(0, 2), d.slice(2, 5), d.slice(5, 7), d.slice(7, 9)].filter(Boolean);
    return ['+998', ...parts].join(' ');
}

/** Первое касание в рамках сессии: UTM и реферер, чтобы сохранить атрибуцию с заявкой. */
function attribution() {
    const KEY = 'iz_attr';
    try {
        const params = new URLSearchParams(location.search);
        const utm = {};
        ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'].forEach((k) => {
            if (params.get(k)) utm[k] = params.get(k).slice(0, 150);
        });
        const ref = document.referrer && !document.referrer.startsWith(location.origin) ? document.referrer.slice(0, 500) : '';
        if (Object.keys(utm).length || (ref && !sessionStorage.getItem(KEY))) {
            sessionStorage.setItem(KEY, JSON.stringify({ ...utm, referrer: ref }));
        }
        return JSON.parse(sessionStorage.getItem(KEY) || '{}');
    } catch {
        return {};
    }
}
const ATTR = attribution();

async function postJson(path, body) {
    const res = await fetch(`${IZ.api}${path}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(body),
    });
    let data = {};
    try {
        data = await res.json();
    } catch {}
    return { status: res.status, ok: res.ok, data };
}

function firstErrors(errors) {
    const out = {};
    Object.entries(errors || {}).forEach(([k, v]) => (out[k] = Array.isArray(v) ? v[0] : v));
    return out;
}

/* --------------------------------------------------------------- analytics */

const CONSENT_KEY = 'cookie_consent';
const hasAnalytics = () => IZ.analytics.ga4 || IZ.analytics.ym || IZ.analytics.pixel;
const consent = () => {
    const m = document.cookie.match(/(?:^|; )cookie_consent=(\w+)/);
    return m ? m[1] : null;
};

function loadScript(src) {
    const s = document.createElement('script');
    s.async = true;
    s.src = src;
    document.head.appendChild(s);
    return s;
}

let analyticsLoaded = false;
function loadAnalytics() {
    if (analyticsLoaded || consent() !== 'granted') return;
    analyticsLoaded = true;
    const { ga4, ym, pixel } = IZ.analytics;
    if (ga4) {
        loadScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4)}`);
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () {
            window.dataLayer.push(arguments);
        };
        window.gtag('js', new Date());
        window.gtag('config', ga4, { anonymize_ip: true });
    }
    if (ym) {
        window.ym =
            window.ym ||
            function () {
                (window.ym.a = window.ym.a || []).push(arguments);
            };
        window.ym.l = Date.now();
        loadScript('https://mc.yandex.ru/metrika/tag.js');
        window.ym(Number(ym), 'init', { clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: false });
    }
    if (pixel) {
        const f = (window.fbq = function () {
            f.callMethod ? f.callMethod.apply(f, arguments) : f.queue.push(arguments);
        });
        f.push = f;
        f.loaded = true;
        f.version = '2.0';
        f.queue = [];
        loadScript('https://connect.facebook.net/en_US/fbevents.js');
        window.fbq('init', pixel);
        window.fbq('track', 'PageView');
    }
}

/** События без персональных данных: только имя события и безопасные параметры. */
export function track(name, params = {}) {
    const safe = { locale: IZ.locale, ...params };
    if (consent() !== 'granted') return;
    try {
        window.gtag?.('event', name, safe);
        if (IZ.analytics.ym) window.ym?.(Number(IZ.analytics.ym), 'reachGoal', name, safe);
        if (window.fbq) {
            name === 'booking_submit_success' ? window.fbq('track', 'Lead') : window.fbq('trackCustom', name, safe);
        }
    } catch {}
}
window.izTrack = track;

/* -------------------------------------------------------------------- snow */

/** Лёгкий снегопад: ~70 снежинок, кадры только пока hero виден и вкладка активна. */
function letItSnow(canvas, host) {
    const ctx = canvas.getContext('2d');
    let w = 0;
    let h = 0;
    let flakes = [];
    let raf = null;
    let visible = true;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const resize = () => {
        w = canvas.clientWidth;
        h = canvas.clientHeight;
        canvas.width = w * dpr;
        canvas.height = h * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const count = Math.round(Math.min(90, Math.max(35, w / 18)));
        flakes = Array.from({ length: count }, () => spawn(true));
    };
    const spawn = (anywhere) => {
        const r = Math.random() * 2.4 + 0.8;
        return {
            x: Math.random() * w,
            y: anywhere ? Math.random() * h : -10,
            r,
            vy: 0.35 + r * 0.32,
            phase: Math.random() * Math.PI * 2,
            sway: 0.3 + Math.random() * 0.7,
            a: 0.55 + Math.random() * 0.4,
        };
    };
    const frame = (t) => {
        ctx.clearRect(0, 0, w, h);
        ctx.fillStyle = '#ffffff';
        for (const f of flakes) {
            f.y += f.vy;
            f.x += Math.sin(t / 1600 + f.phase) * f.sway * 0.5;
            if (f.y > h + 10) Object.assign(f, spawn(false));
            ctx.globalAlpha = f.a;
            ctx.beginPath();
            ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
            ctx.fill();
        }
        raf = visible && !document.hidden ? requestAnimationFrame(frame) : null;
    };
    const start = () => {
        if (!raf && visible && !document.hidden) raf = requestAnimationFrame(frame);
    };
    resize();
    window.addEventListener('resize', resize, { passive: true });
    document.addEventListener('visibilitychange', start);
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([e]) => {
            visible = e.isIntersecting;
            start();
        }).observe(host);
    }
    start();
}

/* ------------------------------------------------------------- components */

document.addEventListener('alpine:init', () => {
    Alpine.data('siteHeader', (isHome) => ({
        open: false,
        solid: !isHome,
        init() {
            if (!isHome) return;
            const update = () => (this.solid = window.scrollY > 40);
            update();
            window.addEventListener('scroll', update, { passive: true });
        },
    }));

    Alpine.data('mobileBar', () => ({
        visible: false,
        bookingInView: false,
        init() {
            const update = () => (this.visible = window.scrollY > window.innerHeight * 0.5 && !this.bookingInView);
            const booking = document.getElementById('booking');
            if (booking && 'IntersectionObserver' in window) {
                new IntersectionObserver(([e]) => {
                    this.bookingInView = e.isIntersecting;
                    update();
                }, { threshold: 0.15 }).observe(booking);
            }
            if (!document.body.hasAttribute('data-home')) {
                this.visible = true;
                return;
            }
            update();
            window.addEventListener('scroll', update, { passive: true });
        },
    }));

    Alpine.data('cookieConsent', () => ({
        show: false,
        init() {
            this.show = hasAnalytics() && !consent();
            loadAnalytics();
        },
        set(value) {
            const secure = location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = `${CONSENT_KEY}=${value}; Max-Age=${60 * 60 * 24 * 180}; Path=/; SameSite=Lax${secure}`;
            this.show = false;
        },
        accept() {
            this.set('granted');
            loadAnalytics();
        },
        decline() {
            this.set('denied');
        },
    }));

    /* Hero: отсчёт до Нового года и снег на canvas (без снега при reduced-motion и Save-Data). */
    Alpine.data('hero', (target) => ({
        left: { d: '0', h: '00', m: '00', s: '00' },
        init() {
            if (target) {
                const end = new Date(target).getTime();
                const pad = (n) => String(n).padStart(2, '0');
                const tick = () => {
                    const ms = Math.max(0, end - Date.now());
                    this.left = {
                        d: String(Math.floor(ms / 864e5)),
                        h: pad(Math.floor(ms / 36e5) % 24),
                        m: pad(Math.floor(ms / 6e4) % 60),
                        s: pad(Math.floor(ms / 1e3) % 60),
                    };
                };
                tick();
                setInterval(tick, 1000);
            }
            const canvas = this.$refs.snow;
            const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (canvas && !reduced && !navigator.connection?.saveData) letItSnow(canvas, this.$el);
        },
    }));

    /* Экскурсия по зонам: подсветка текущей зоны в липкой навигации. */
    Alpine.data('stages', () => ({
        active: null,
        init() {
            const stages = [...this.$el.querySelectorAll('[data-stage]')];
            if (!('IntersectionObserver' in window) || !stages.length) return;
            const io = new IntersectionObserver(
                (entries) =>
                    entries.forEach((e) => {
                        if (!e.isIntersecting) return;
                        this.active = e.target.dataset.stage;
                        // Прокручиваем только ленту кнопок, не страницу.
                        const link = this.$refs.pills.querySelector(`[data-stage-link="${this.active}"]`);
                        if (link) this.$refs.pills.scrollTo({ left: link.offsetLeft - 20, behavior: 'smooth' });
                    }),
                { rootMargin: '-45% 0px -50% 0px' },
            );
            stages.forEach((s) => io.observe(s));
        },
    }));

    Alpine.data('gallery', (items, limit) => ({
        items,
        limit,
        category: 'all',
        expanded: false,
        lightbox: null,
        touchX: null,
        filtered() {
            return this.items.map((it, i) => ({ ...it, i })).filter((it) => this.category === 'all' || it.category === this.category);
        },
        isVisible(i) {
            const list = this.filtered();
            const pos = list.findIndex((x) => x.i === i);
            return pos !== -1 && (this.expanded || pos < this.limit);
        },
        setCategory(c) {
            this.category = c;
        },
        visibleList() {
            return this.filtered().filter((x) => this.isVisible(x.i));
        },
        open(i) {
            this.lightbox = i;
            track('gallery_open', { category: this.items[i]?.category });
        },
        close() {
            this.lightbox = null;
        },
        current() {
            return this.lightbox === null ? null : this.items[this.lightbox];
        },
        step(dir) {
            const list = this.visibleList();
            const pos = list.findIndex((x) => x.i === this.lightbox);
            this.lightbox = list[(pos + dir + list.length) % list.length].i;
        },
        next() {
            this.step(1);
        },
        prev() {
            this.step(-1);
        },
        counter() {
            const list = this.visibleList();
            const pos = list.findIndex((x) => x.i === this.lightbox) + 1;
            return (IZ.i18n.counter || ':current / :total').replace(':current', pos).replace(':total', list.length);
        },
        touchStart(e) {
            this.touchX = e.changedTouches[0].clientX;
        },
        touchEnd(e) {
            if (this.touchX === null) return;
            const dx = e.changedTouches[0].clientX - this.touchX;
            if (Math.abs(dx) > 50) dx < 0 ? this.next() : this.prev();
            this.touchX = null;
        },
    }));

    Alpine.data('bookingForm', () => ({
        form: { name: '', phone: '', check_in: '', check_out: '', consent: false, website: '' },
        errors: {},
        errorMessage: '',
        sending: false,
        result: null,
        key: uuid(),
        picker: null,
        today: tashkentToday(),
        formatPhone,
        track,
        async init() {
            const [{ default: flatpickr }, ru, uz] = await Promise.all([
                import('flatpickr'),
                import('flatpickr/dist/l10n/ru.js'),
                import('flatpickr/dist/l10n/uz_latn.js'),
            ]);
            const locales = { ru: ru.Russian, uz: uz.UzbekLatin };
            const max = new Date(this.today + 'T00:00:00');
            max.setDate(max.getDate() + (IZ.maxDaysAhead || 540));
            const display = (fp) => {
                const [a, b] = fp.selectedDates;
                fp.input.value = a ? fp.formatDate(a, 'j M Y') + (b ? ' — ' + fp.formatDate(b, 'j M Y') : ' — …') : '';
            };
            this.picker = flatpickr(this.$refs.dates, {
                mode: 'range',
                locale: locales[IZ.locale] || 'default',
                minDate: this.today,
                maxDate: max,
                dateFormat: 'Y-m-d',
                disableMobile: true,
                showMonths: matchMedia('(min-width: 768px)').matches ? 2 : 1,
                onChange: (dates, _str, fp) => {
                    const [a, b] = dates;
                    this.form.check_in = a ? ymd(a) : '';
                    this.form.check_out = b && ymd(b) !== ymd(a) ? ymd(b) : '';
                    delete this.errors.check_in;
                    delete this.errors.check_out;
                    display(fp);
                },
                onValueUpdate: (_d, _s, fp) => display(fp),
                onDayCreate: (_d, _s, _fp, day) => {
                    const h = IZ.holidays;
                    const d = ymd(day.dateObj);
                    if (h && d >= h[0] && d <= h[1]) day.classList.add('is-holiday');
                },
                onClose: (_d, _s, fp) => display(fp),
            });
        },
        nights() {
            if (!this.form.check_in || !this.form.check_out) return 0;
            return Math.round((new Date(this.form.check_out) - new Date(this.form.check_in)) / 86400000);
        },
        nightsLabel() {
            const n = this.nights();
            return IZ.i18n.nights[n] || `${n}`;
        },
        async submit() {
            if (this.sending) return;
            this.errorMessage = '';
            this.errors = {};
            this.sending = true;
            try {
                const { status, data } = await postJson('/bookings', {
                    ...this.form,
                    locale: IZ.locale,
                    idempotency_key: this.key,
                    ...ATTR,
                });
                if (status === 200 || status === 201) {
                    this.result = data;
                    // Конверсия — один раз на заявку и только после сохранения в БД.
                    const sent = JSON.parse(sessionStorage.getItem('iz_conv') || '[]');
                    if (!sent.includes(data.id)) {
                        track('booking_submit_success', { nights: data.nights });
                        sessionStorage.setItem('iz_conv', JSON.stringify([...sent, data.id]));
                    }
                    this.$nextTick(() => {
                        this.$refs.success?.focus();
                        this.$root.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    });
                    return;
                }
                track('booking_submit_error', { status });
                if (status === 422) {
                    this.errors = firstErrors(data.errors);
                    this.errorMessage = data.message || IZ.i18n.errors.fix_fields;
                } else if (status === 429) {
                    this.errorMessage = data.message || IZ.i18n.errors.rate_limit;
                } else {
                    this.errorMessage = IZ.i18n.errors.generic;
                }
            } catch {
                track('booking_submit_error', { status: 0 });
                this.errorMessage = IZ.i18n.errors.network; // ключ не меняем — повтор не создаст дубль
            } finally {
                this.sending = false;
            }
        },
        reset() {
            this.result = null;
            this.key = uuid();
            this.form = { name: this.form.name, phone: this.form.phone, check_in: '', check_out: '', consent: false, website: '' };
            this.picker?.clear();
        },
    }));

    Alpine.data('reviews', ({ page, lastPage, locale }) => ({
        page,
        lastPage,
        extra: [],
        loading: false,
        formOpen: false,
        form: { name: '', phone: '', visit_date: '', rating: 0, review_text: '', consent: false, show_masked_phone: false, website: '' },
        errors: {},
        errorMessage: '',
        sending: false,
        success: false,
        key: uuid(),
        today: tashkentToday(),
        formatPhone,
        async loadMore() {
            this.loading = true;
            try {
                const res = await fetch(`${IZ.api}/reviews?page=${this.page + 1}`, { headers: { Accept: 'application/json' } });
                const json = await res.json();
                const fmt = new Intl.DateTimeFormat(locale === 'uz' ? 'uz-Latn' : locale, { month: 'long', year: 'numeric' });
                this.extra.push(
                    ...json.data.map((r) => ({
                        ...r,
                        ratingLabel: `${r.rating}/5`,
                        meta: [r.visit_date ? fmt.format(new Date(r.visit_date)) : null, r.masked_phone].filter(Boolean).join(' · '),
                    })),
                );
                this.page = json.meta.current_page;
                this.lastPage = json.meta.last_page;
            } catch {
            } finally {
                this.loading = false;
            }
        },
        async submit() {
            if (this.sending) return;
            this.sending = true;
            this.errors = {};
            this.errorMessage = '';
            try {
                const { status, data } = await postJson('/reviews', { ...this.form, locale, idempotency_key: this.key });
                if (status === 200 || status === 201) {
                    this.success = true;
                    track('review_submit', { rating: this.form.rating });
                } else if (status === 422) {
                    this.errors = firstErrors(data.errors);
                    this.errorMessage = data.message;
                } else if (status === 429) {
                    this.errorMessage = data.message || IZ.i18n.errors.rate_limit;
                } else {
                    this.errorMessage = IZ.i18n.errors.generic;
                }
            } catch {
                this.errorMessage = IZ.i18n.errors.network;
            } finally {
                this.sending = false;
            }
        },
    }));

    /* Яндекс Карта: загружается при приближении к блоку; при ошибке остаются прямые ссылки. */
    Alpine.data('yandexMap', ({ lat, lon, key, lang }) => ({
        state: 'idle',
        init() {
            const load = () => {
                if (this.state !== 'idle') return;
                this.state = 'loading';
                const s = loadScript(`https://api-maps.yandex.ru/2.1/?apikey=${encodeURIComponent(key)}&lang=${lang}`);
                s.onerror = () => (this.state = 'error');
                s.onload = () =>
                    window.ymaps.ready(() => {
                        try {
                            const map = new window.ymaps.Map(this.$refs.map, { center: [lat, lon], zoom: 14, controls: ['zoomControl'] }, { suppressMapOpenBlock: false });
                            map.behaviors.disable('scrollZoom');
                            const icon =
                                'data:image/svg+xml;charset=utf-8,' +
                                encodeURIComponent(
                                    '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="60" viewBox="0 0 48 60"><path d="M24 58S4 38 4 22a20 20 0 0 1 40 0c0 16-20 36-20 36Z" fill="#123D32"/><path d="M24 10l9 8-9 15-9-15Z" fill="none" stroke="#F5F2E9" stroke-width="1.6"/><path d="M15 18h18" stroke="#F5F2E9" stroke-width="1.2"/></svg>',
                                );
                            map.geoObjects.add(new window.ymaps.Placemark([lat, lon], { hintContent: 'Izumrud' }, { iconLayout: 'default#image', iconImageHref: icon, iconImageSize: [48, 60], iconImageOffset: [-24, -58] }));
                            this.state = 'ready';
                        } catch {
                            this.state = 'error';
                        }
                    });
            };
            if (!('IntersectionObserver' in window)) return load();
            const io = new IntersectionObserver(([e]) => {
                if (e.isIntersecting) {
                    io.disconnect();
                    load();
                }
            }, { rootMargin: '300px' });
            io.observe(this.$el);
        },
    }));
});

/* ---------------------------------------------------------- global events */

document.addEventListener('click', (e) => {
    const lang = e.target.closest('[data-set-locale]');
    if (lang) {
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `locale=${lang.dataset.setLocale}; Max-Age=${60 * 60 * 24 * 365}; Path=/; SameSite=Lax${secure}`;
        // Сохраняем текущий раздел страницы при смене языка.
        if (location.hash && !lang.href.includes('#')) lang.href += location.hash;
    }
    const t = e.target.closest('[data-track]');
    if (t) track(t.dataset.track);
});

/* Плавное появление блоков */
if ('IntersectionObserver' in window && !document.documentElement.classList.contains('reduced-motion')) {
    const io = new IntersectionObserver(
        (entries) =>
            entries.forEach((en) => {
                if (en.isIntersecting) {
                    en.target.classList.add('is-visible');
                    io.unobserve(en.target);
                }
            }),
        { rootMargin: '0px 0px -8% 0px', threshold: 0.05 },
    );
    document.querySelectorAll('.reveal').forEach((el) => io.observe(el));
} else {
    document.querySelectorAll('.reveal').forEach((el) => el.classList.add('is-visible'));
}

/* Видеоклипы: грузятся и играют без звука, только пока видны; при reduced-motion/Save-Data — обложка и кнопка. */
(function clips() {
    const vids = document.querySelectorAll('video[data-autoplay]');
    if (!vids.length) return;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const conn = navigator.connection;
    const slow = conn && (conn.saveData || /(^|-)2g$/.test(conn.effectiveType || ''));
    const load = (v) => {
        if (!v.getAttribute('src')) v.src = v.dataset.src;
    };
    if (reduced || slow || !('IntersectionObserver' in window)) {
        vids.forEach((v) => {
            v.controls = true;
            v.preload = 'none';
            v.addEventListener('play', () => load(v), { once: true });
            v.src = v.dataset.src;
        });
        return;
    }
    const io = new IntersectionObserver(
        (entries) =>
            entries.forEach(({ target: v, isIntersecting }) => {
                if (isIntersecting) {
                    load(v);
                    v.play().catch(() => {});
                } else if (!v.paused) v.pause();
            }),
        { threshold: 0.35 },
    );
    vids.forEach((v) => io.observe(v));
})();

Alpine.plugin(focus);
Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
