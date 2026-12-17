<?php
// ===== Language =====
// PHP по умолчанию шлёт сессиям Cache-Control: no-store. Для публичных страниц
// это лишнее: содержимое не секретное, а no-store выключает мгновенный переход
// «назад» в браузере. Ставим свои заголовки: кэш только у самого посетителя
// (в нём есть CSRF-токен формы) и всегда с проверкой у сервера.
session_cache_limiter('');
// Cookie сессии: только по HTTPS (за Cloudflare смотрим и на его заголовки), недоступна
// из JavaScript, не уходит с чужих сайтов. Ею же входят в админку.
$isHttps = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || str_contains((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), 'https');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
if (!headers_sent()) header_remove('X-Powered-By');
if (!headers_sent()) {
    header('Cache-Control: private, no-cache, must-revalidate');
}
$LANGS = ['ru', 'az', 'en'];
// Язык берём только из адреса: /az/…, /en/…, без приставки — русский
$lang = (isset($FORCE_LANG) && in_array($FORCE_LANG, $LANGS, true)) ? $FORCE_LANG : 'ru';
// приставка языка для ссылок: у русского её нет
$LANG_BASE = $lang === 'ru' ? '' : '/' . $lang;
$t = require __DIR__ . "/../lang/$lang.php";

// Правки текстов из админки (раздел «Страницы») перекрывают lang/*.php.
// Пустое значение = осталось как в переводе по умолчанию.
const TEXTS_FILE = __DIR__ . '/../data/texts.json';
$TEXTS = json_decode((string)@file_get_contents(TEXTS_FILE), true) ?: [];
foreach (($TEXTS[$lang] ?? []) as $k => $v) {
    if ($v === '' || $v === null || $v === []) continue;
    $t[$k] = $v;
}

// CSRF-токен для форм (загрузка дизайна и т.п.)
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// ===== Contacts =====
// Значения по умолчанию; то, что задано через админку (data/settings.json), их перекрывает.
const SETTINGS_FILE = __DIR__ . '/../data/settings.json';
const SETTING_KEYS  = ['phone_display', 'phone_tel', 'wa_number', 'email', 'ig_url', 'ig_handle', 'fb_url', 'map_url', 'map_short', 'map_lat', 'map_lng', 'canon_host', 'review_url', 'ga_id', 'ny_decor', 'ny_slides', 'season_14fevral', 'season_8mart'];
$SETTINGS = (json_decode((string)@file_get_contents(SETTINGS_FILE), true) ?: []) + [
    'phone_display' => '+994 55 215 63 43',
    'phone_tel'     => '+994552156343',
    'wa_number'     => '994552156343',
    'email'         => 'info@vanilla.az',
    'ig_url'        => 'https://www.instagram.com/vanilla_cake_az/',
    'ig_handle'     => '@vanilla_cake_az',
    'fb_url'        => 'https://www.facebook.com/vanillacakeaz',
    'map_url'       => 'https://www.google.com/maps/place/Vanilla/@40.4196217,49.8047583,17z/data=!3m1!4b1!4m6!3m5!1s0x40308751a035afbd:0xb1a83ee0808b7a8d!8m2!3d40.4196217!4d49.8073332!16s%2Fg%2F11rnpg56rn',
    'map_short'     => 'https://maps.app.goo.gl/Nw5EFN6rwUWLDRvB9',
    'map_lat'       => '40.4196217',
    'map_lng'       => '49.8073332',
    'canon_host'    => 'https://vanilla.az',
    'review_url'    => '',
    'ga_id'         => 'G-JN004CMVNS',
    'ny_decor'      => 'auto',   // новогоднее оформление: auto | on | off
    'ny_slides'     => 'auto',   // новогодние слайды на главной: auto | on | off
    'season_14fevral' => 'auto', // сезон 14 февраля (см. SEASONS): auto | on | off
    'season_8mart'    => 'auto', // сезон 8 марта: auto | on | off
];
define('PHONE_DISPLAY', $SETTINGS['phone_display']);
define('PHONE_TEL',     $SETTINGS['phone_tel']);
define('WA_NUMBER',     $SETTINGS['wa_number']);
define('EMAIL',         $SETTINGS['email']);
define('IG_URL',        $SETTINGS['ig_url']);
define('IG_HANDLE',     $SETTINGS['ig_handle']);
define('FB_URL',        $SETTINGS['fb_url']);
define('MAP_URL',       $SETTINGS['map_url']);
// Короткая ссылка на ту же карточку — для сообщений WhatsApp (самовывоз, Bolt):
// длинная занимает в сообщении три строки. Пусто или не https — берём длинную.
define('MAP_SHORT',     preg_match('#^https://#i', trim($SETTINGS['map_short'])) ? trim($SETTINGS['map_short']) : MAP_URL);
define('MAP_LAT',       $SETTINGS['map_lat']);
define('MAP_LNG',       $SETTINGS['map_lng']);
define('CANON_HOST',    rtrim($SETTINGS['canon_host'], '/')); // production domain for canonical/sitemap
// Отзыв в Google: ссылка «Попросить отзыв» из Бизнес-профиля. Пока её нет —
// карточка на Google Картах, там тоже есть кнопка «Написать отзыв»
define('REVIEW_URL',    preg_match('#^https://#i', trim($SETTINGS['review_url'])) ? trim($SETTINGS['review_url']) : MAP_URL);
// ===== Сезоны =====
// Раздел каталога (ключ в data/categories.json), который в своё окно поднимается первым
// на главной и получает строку со ссылкой в шапке. Окно — месяц и день любого года
// (ММДД, по времени Баку, включительно); окно через Новый год (начало позже конца)
// считается через «или». setting — настройка в админке («Контакты и карта» → «Сезоны»):
// auto — по датам, on / off — вручную. У Нового года, как и раньше, две настройки:
// ny_slides — слайды и подъём раздела на главной, ny_decor (bar) — гирлянда, снег и строка
// в шапке. with — секции, которые поднимаются следом (в новогодний сезон — детские).
// Тексты строки в шапке — lang-ключи season_bar_{ключ} (у Нового года — ny_bar).
// Праздничные окна кончаются в последний день, когда к празднику ещё можно заказать
// (минимум за 2 дня): 14 февраля 2027 — воскресенье, торты везём 13-го, заказ до 11-го;
// к 8 марта — до 6-го. Иначе строка «бронируйте дату заранее» звала бы на дату, которой
// в форме уже нет. Даты праздников сверять каждый год.
const SEASONS = [
    'yeniil'   => ['from' => '1115', 'to' => '0110', 'setting' => 'ny_slides', 'bar' => 'ny_decor', 'with' => ['cat:usaq']],
    '14fevral' => ['from' => '0111', 'to' => '0211', 'setting' => 'season_14fevral'],
    '8mart'    => ['from' => '0212', 'to' => '0306', 'setting' => 'season_8mart'],
];

// Сегодняшняя дата (ММДД по Баку) внутри окна сезона
function season_window(string $from, string $to): bool
{
    $md = (new DateTime('now', new DateTimeZone('Asia/Baku')))->format('md');
    return $from <= $to ? ($md >= $from && $md <= $to) : ($md >= $from || $md <= $to);
}

// Новый год: «auto» — с 15 ноября по 10 января по времени Баку, «on»/«off» — вручную
// в админке («Контакты и карта» → «Сезоны»). $key — ny_decor или ny_slides.
function ny_on(string $key): bool
{
    global $SETTINGS;
    $v = (string)($SETTINGS[$key] ?? 'auto');
    if ($v === 'on') return true;
    if ($v === 'off') return false;
    return season_window(SEASONS['yeniil']['from'], SEASONS['yeniil']['to']);
}

// Сезон, который сейчас идёт: ключ раздела или null. $what — 'setting' (подъём на главной)
// или 'bar' (строка в шапке). Включённый вручную сезон важнее автоматического; окна
// сезонов не пересекаются. Раздел должен быть со своей страницей и с тортами.
function season_active(string $what = 'setting'): ?string
{
    global $SETTINGS;
    $auto = null;
    foreach (SEASONS as $key => $s) {
        $c = categories()[$key] ?? null;
        if (!$c || ($c['page'] ?? '') !== 'own' || !products_of($key)) continue;
        $v = (string)($SETTINGS[$s[$what] ?? $s['setting']] ?? 'auto');
        if ($v === 'on') return $key;
        if ($v !== 'off' && $auto === null && season_window($s['from'], $s['to'])) $auto = $key;
    }
    return $auto;
}

// Состояние сезона для админки: включён ли он сейчас (по настройке или по датам)
function season_on(string $key, string $what = 'setting'): bool
{
    global $SETTINGS;
    $s = SEASONS[$key] ?? null;
    if (!$s) return false;
    $v = (string)($SETTINGS[$s[$what] ?? $s['setting']] ?? 'auto');
    return $v === 'on' || ($v !== 'off' && season_window($s['from'], $s['to']));
}

// ===== Главная: порядок секций =====
// Под слайдером, плитками разделов и преимуществами секции идут в порядке home_order().
// Свой порядок задаётся в админке («Контакты и карта» → «Главная: порядок секций») и
// хранится в data/settings.json (home_order). Без него — порядок по умолчанию: детские
// бенто-торты повыше. Сезонный раздел поднимается наверх только при выводе страницы
// (home_order_view()), поэтому стрелки в админке сезонный порядок не сохраняют.
function home_sections(): array
{
    $s = ['occasions' => 'Торты для любого повода', 'bento' => 'Бенто-торты', 'bantik' => 'Бенто-бантики', 'set' => 'Бенто-сеты'];
    foreach (own_categories() as $c) {
        if (!in_array($c['key'], ['bantik', 'set'], true)) $s['cat:' . $c['key']] = (string)($c['name'] ?? $c['key']);
    }
    return $s + ['ctg' => 'Cake to go', 'sizes' => 'Размеры и цены', 'flavors' => 'Бисквиты и начинки',
        'chat' => 'Одно сообщение — один торт', 'about' => 'О кондитерской', 'greview' => 'Отзыв в Google', 'instagram' => 'Instagram'];
}

function home_order(): array
{
    global $SETTINGS;
    $all = array_keys(home_sections());
    $saved = array_values(array_unique(array_intersect((array)($SETTINGS['home_order'] ?? []), $all)));
    if (!$saved) {
        $order = array_values(array_diff($all, ['cat:usaq']));
        if (in_array('cat:usaq', $all, true)) array_splice($order, (int)array_search('bento', $order, true) + 1, 0, ['cat:usaq']);
        return $order;
    }
    // Разделы, которых не было, когда порядок сохраняли, встают после соседа по умолчанию.
    // Если сосед — сезонный раздел (или секция из его with), новый раздел встаёт перед
    // следующим несезонным соседом: порядок могли сохранить в сезон, когда сезонный
    // раздел стоял первым, и новый раздел (например, «14 февраля» рядом с новогодним)
    // иначе оказался бы наверху главной.
    $lifted = [];
    foreach (SEASONS as $sk => $s) $lifted = array_merge($lifted, ['cat:' . $sk], $s['with'] ?? []);
    foreach ($all as $i => $k) {
        if (in_array($k, $saved, true)) continue;
        if ($i && in_array($all[$i - 1], $lifted, true)) {
            $next = null;
            foreach (array_slice($all, $i + 1) as $n) {
                if (!in_array($n, $lifted, true) && in_array($n, $saved, true)) { $next = $n; break; }
            }
            if ($next !== null) { array_splice($saved, (int)array_search($next, $saved, true), 0, [$k]); continue; }
        }
        $pos = $i ? array_search($all[$i - 1], $saved, true) : -1;
        array_splice($saved, $pos === false ? count($saved) : $pos + 1, 0, [$k]);
    }
    return $saved;
}

// Порядок секций для вывода на главной: home_order(), но в сезон его раздел (и секции
// из with) — первыми. Ничего не сохраняет: после сезона порядок возвращается сам.
function home_order_view(): array
{
    $order = home_order();
    $s = season_active();
    if ($s === null) return $order;
    $lift = array_values(array_intersect(array_merge(['cat:' . $s], SEASONS[$s]['with'] ?? []), $order));
    return array_merge($lift, array_values(array_diff($order, $lift)));
}

// Google Analytics: пусто — счётчик не выводится
define('GA_ID', (string)($SETTINGS['ga_id'] ?? ''));

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Локальные пути к ассетам делаем корневыми (важно для страниц вида /mehsul/slug/)
function asset(string $p): string
{
    return preg_match('#^(https?:)?//#', $p) ? $p : '/' . ltrim($p, '/');
}

// WhatsApp link with prefilled message (optionally for a specific product).
// $url — ссылка на страницу товара: WhatsApp показывает по ней превью с фото (og:image).
function wa_link(?string $product = null, ?string $url = null): string
{
    global $t;
    $msg = $product ? sprintf($t['wa_msg_p'], $product) : $t['wa_msg'];
    if ($url !== null) {
        $msg .= "\n" . $t['wa_link_lbl'] . ': ' . $url;
    }
    return 'https://wa.me/' . WA_NUMBER . '?text=' . rawurlencode($msg);
}

// Current path (без query), для language switcher и canonical
// Путь страницы без языковой приставки
function current_path(): string
{
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $p = preg_replace('#^/(ru|az|en)(?=/|$)#', '', $p);
    return $p === '' ? '/' : $p;
}

// Внутренняя ссылка с приставкой языка: /az/bolme/… для не-русских версий
function u(string $path): string
{
    global $LANG_BASE;
    return ($LANG_BASE ?? '') . $path;
}

// Тот же адрес на другом языке
function lang_path(string $l, ?string $path = null): string
{
    $path = $path ?? current_path();
    return ($l === 'ru' ? '' : '/' . $l) . ($path === '/' && $l !== 'ru' ? '/' : $path);
}

function lang_url(string $l): string
{
    return lang_path($l);
}

// Канонический адрес: язык по умолчанию — на чистом URL, остальные — с ?lang=
function canonical_url(?string $l = null): string
{
    global $lang;
    return CANON_HOST . lang_path($l ?? $lang);
}

// ===== Разметка schema.org =====
// Страницы добавляют свои узлы через schema_add(); футер печатает их одним @graph.
$SCHEMA = [];

function schema_add(array $node): void
{
    global $SCHEMA;
    $SCHEMA[] = $node;
}

// Хлебные крошки: [[название, адрес], …] — «Главная» подставляется сама
function schema_breadcrumbs(array $items): void
{
    global $t, $lang;
    $list = [['@type' => 'ListItem', 'position' => 1, 'name' => $t['breadcrumb_home'], 'item' => CANON_HOST . lang_path($lang, '/')]];
    foreach ($items as $i => [$name, $url]) {
        $node = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name];
        // путь без приставки языка (/faq/) — на /az/ и /en/ ведём на свою языковую версию
        if ($url && !preg_match('#^/(az|en)(/|$)#', $url)) $url = lang_path($lang, $url);
        if ($url) $node['item'] = CANON_HOST . $url;
        $list[] = $node;
    }
    schema_add(['@type' => 'BreadcrumbList', '@id' => canonical_url() . '#breadcrumb', 'itemListElement' => $list]);
}

// Список товаров раздела для разметки CollectionPage ($ctx — раздел, см. product_name())
function schema_item_list(array $products, string $name, ?string $ctx = null): array
{
    $items = [];
    foreach (array_values($products) as $i => $p) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'url'      => CANON_HOST . product_url($p),
            'name'     => product_name($p, $ctx),
            'image'    => CANON_HOST . asset($p['img']),
        ];
    }
    return [
        '@type'           => 'ItemList',
        '@id'             => canonical_url() . '#items',
        'name'            => $name,
        'numberOfItems'   => count($items),
        'itemListElement' => $items,
    ];
}

// Цены товара: из строки «35 – 60 ₼» получаем минимум и максимум
function price_range(string $price): array
{
    preg_match_all('/\d+(?:[.,]\d+)?/u', $price, $m);
    $nums = array_map(fn($n) => (float)str_replace(',', '.', $n), $m[0] ?: ['0']);
    return [min($nums), max($nums)];
}

// ===== Выходные дни =====
// Отмечаются в админке («Календарь»). weekly — постоянные выходные (0 = воскресенье),
// closed — разовые даты в виде ГГГГ-ММ-ДД.
const SCHEDULE_FILE = __DIR__ . '/../data/schedule.json';

// Особые часы в отдельные дни: дата => [с, до] (выдача в часовых интервалах внутри).
// Перекрывают обычные правила дня (понедельник — с 17:00, суббота — до 14:00) и открывают
// день, даже если он постоянный выходной; разовый выходной из календаря важнее.
// data/schedule.json при деплое на сервер не переносится, поэтому праздничные дни
// задаём здесь, в коде. Поле special в schedule.json, если оно есть, их дополняет
// и перекрывает (та же дата — значение из файла).
const SPECIAL_HOURS = [
    '2027-03-08' => ['14:00', '19:00'],   // 8 Марта (понедельник, праздник): с 14:00 до 19:00
];

function load_schedule(): array
{
    $d = json_decode((string)@file_get_contents(SCHEDULE_FILE), true) ?: [];
    $weekly = array_values(array_filter(array_map('intval', (array)($d['weekly'] ?? [0])), fn($n) => $n >= 0 && $n <= 6));
    $closed = array_values(array_filter((array)($d['closed'] ?? []), fn($x) => is_string($x) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)));
    sort($closed);
    $special = [];
    foreach ((array)($d['special'] ?? []) + SPECIAL_HOURS as $date => $hrs) {
        $hrs = array_values((array)$hrs);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date) || count($hrs) !== 2) continue;
        [$from, $to] = array_map('strval', $hrs);
        if (!preg_match('/^([01]\d|2[0-3]):00$/', $from) || !preg_match('/^([01]\d|2[0-4]):00$/', $to) || $from >= $to) continue;
        $special[(string)$date] = [$from, $to];
    }
    ksort($special);
    return ['weekly' => $weekly ?: [0], 'closed' => $closed, 'special' => $special];
}

// Часовые интервалы выдачи считаются в двух местах — refreshSlots() в assets/site.js
// (форма заказа) и OrderBot::slots() в includes/bot.php: будни 11–20, суббота до 14,
// понедельник с 17, особые часы (special) — свои. Правило меняется — в обоих.

// Закрыт ли день для заказа: разовый выходной, иначе особые часы открывают день,
// иначе — постоянный выходной по дню недели
function day_closed(string $ymd, ?array $sch = null): bool
{
    $sch = $sch ?? load_schedule();
    if (in_array($ymd, $sch['closed'], true)) return true;
    if (isset($sch['special'][$ymd])) return false;
    return in_array((int)date('w', (int)strtotime($ymd . ' 12:00:00')), $sch['weekly'], true);
}

// ===== Капча Cloudflare Turnstile =====
// Ключи задаются в админке (раздел «Безопасность»). Пусто — капча выключена.
const SECURITY_FILE = __DIR__ . '/../data/security.json';

function load_security(): array
{
    $d = json_decode((string)@file_get_contents(SECURITY_FILE), true) ?: [];
    return [
        'turnstile_site'   => trim((string)($d['turnstile_site'] ?? '')),
        'turnstile_secret' => trim((string)($d['turnstile_secret'] ?? '')),
    ];
}

function turnstile_on(): bool
{
    $s = load_security();
    return $s['turnstile_site'] !== '' && $s['turnstile_secret'] !== '';
}

// Виджет на форме: подключаем скрипт один раз
function turnstile_widget(string $extraClass = ''): string
{
    if (!turnstile_on()) return '';
    static $script = false;
    $out = $script ? '' : '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    $script = true;
    return $out . '<div class="cf-turnstile ' . e($extraClass) . '" data-sitekey="'
        . e(load_security()['turnstile_site']) . '" data-size="flexible"></div>';
}

// Проверка ответа. Если Cloudflare недоступен — пропускаем, чтобы не терять заказы.
function turnstile_ok(string $token): bool
{
    if (!turnstile_on()) return true;
    if ($token === '') return false;
    $body = http_build_query([
        'secret'   => load_security()['turnstile_secret'],
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]);
    $res = false;
    if (function_exists('curl_init')) {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
        $res = curl_exec($ch);
        curl_close($ch);
    } else {
        $res = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false,
            stream_context_create(['http' => ['method' => 'POST', 'timeout' => 8,
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $body]]));
    }
    if ($res === false) return true;                 // не достучались — не блокируем
    return (bool)(json_decode((string)$res, true)['success'] ?? false);
}

// ===== SEO (снято с vanilla.az, чтобы сохранить позиции) =====
$SEO = json_decode((string)@file_get_contents(__DIR__ . '/../data/seo.json'), true) ?: [];

// Заголовки и описания по языкам страницы. Пока выключено (false): русские и английские
// адреса показывают те же азербайджанские заголовки, что и раньше — по ним сайт находят
// по «bento tort», «tort sifarişi». Включать после новогоднего сезона, когда закончится
// обновление Google и будут данные Search Console; до включения поправить одинаковые
// сгенерированные заголовки у товаров с одним названием (Baby 1 month и Baby 1 month-2).
// Поля _ru/_en, заполненные в админке вручную, работают и при false.
const SEO_LANG_TITLES = false;

// Заголовок и описание для поиска — на языке страницы. Общее поле (title/desc,
// seo_title/seo_desc у товара) со старого сайта одно на все языки: показываем его
// только на том языке, на котором оно написано (кириллица — ru, иначе az). Для
// остальных — поле этого языка (title_ru, seo_title_en…), иначе перевод по умолчанию.
function seo_text_lang(string $s): string
{
    // Надпись на торте в кавычках («С Новым Годом!») не в счёт: азербайджанский текст
    // с русской цитатой остаётся азербайджанским. Если весь текст — цитата, смотрим его целиком.
    $bare = (string)preg_replace('/«[^»]*»|“[^”]*[”“]|„[^“”]*[“”]|‘[^’]*’|‹[^›]*›|"[^"]*"|\'[^\']*\'/u', ' ', $s);
    if (!preg_match('/\p{L}/u', $bare)) $bare = $s;
    return preg_match('/\p{Cyrillic}/u', $bare) ? 'ru' : 'az';
}

function seo_pick(array $row, string $field, string $fallback): string
{
    global $lang;
    $own = trim((string)($row[$field . '_' . $lang] ?? ''));
    if ($own !== '') return $own;
    $shared = trim((string)($row[$field] ?? ''));
    if (!SEO_LANG_TITLES) return $shared !== '' ? $shared : $fallback;   // как раньше: общее поле на всех языках
    return ($shared !== '' && seo_text_lang($shared) === $lang) ? $shared : $fallback;
}

function seo_title(string $key, string $fallback): string
{
    global $SEO;
    return seo_pick((array)($SEO[$key] ?? []), 'title', $fallback);
}

function seo_desc(string $key, string $fallback): string
{
    global $SEO;
    return seo_pick((array)($SEO[$key] ?? []), 'desc', $fallback);
}

// Первый шаблон из переводов, с которым заголовок не длиннее $max символов
function seo_fit(array $tpls, string $name, int $max = 60): string
{
    foreach ($tpls as $tpl) {
        $s = sprintf($tpl, $name);
        if (mb_strlen($s) <= $max) return $s;
    }
    return $name;
}

// Описание не длиннее $max символов: режем по слову
function seo_clip(string $s, int $max = 158): string
{
    $s = trim((string)preg_replace('/\s+/u', ' ', $s));
    if (mb_strlen($s) <= $max) return $s;
    // 1) Целое предложение: последняя точка (! ?) перед пробелом, если предложение занимает
    //    хотя бы половину места и скобки с кавычками в нём закрыты.
    $win = mb_substr($s, 0, $max + 1);
    if (preg_match_all('/[.!?](?= )/u', $win, $mm, PREG_OFFSET_CAPTURE)) {
        foreach (array_reverse($mm[0]) as $hit) {
            $cand = substr($win, 0, $hit[1] + 1);
            $len  = mb_strlen($cand);
            if ($len > $max) continue;
            if ($len < $max * 0.5) break;
            if (!seo_unclosed($cand)) return $cand;
        }
    }
    // 2) По словам. Незакрытую скобку или кавычку не оставляем: режем перед ней, если
    //    останется хотя бы 40% места, иначе закрываем её после многоточия: «…надпись…»
    $trim = fn(string $x): string => (string)preg_replace('/[\s,.;:—–\-(«“„"‘‹\']+$/u', '', $x);   // rtrim() режет байты
    $cut = mb_substr($s, 0, $max - 1);
    $sp  = mb_strrpos($cut, ' ');
    if ($sp !== false && $sp > $max * 0.6) $cut = mb_substr($cut, 0, $sp);
    $open = seo_unclosed($cut);
    if ($open && $open[0][0] >= $max * 0.4) $cut = mb_substr($cut, 0, $open[0][0]);
    $cut = $trim($cut);
    $close = implode('', array_reverse(array_column(seo_unclosed($cut), 1)));
    while ($close !== '' && mb_strlen($cut) + 1 + mb_strlen($close) > $max) {   // каждый круг короче
        $cut = mb_substr($cut, 0, $max - 1 - mb_strlen($close));
        $sp  = mb_strrpos($cut, ' ');
        if ($sp !== false && $sp > $max * 0.5) $cut = mb_substr($cut, 0, $sp);
        $cut = $trim($cut);
        $close = implode('', array_reverse(array_column(seo_unclosed($cut), 1)));
    }
    return $cut . '…' . $close;
}

// Незакрытые скобки и кавычки в тексте: [[позиция, закрывающий знак], …] от внешней к внутренней.
// Лишняя закрывающая (смайлик «:)», «1)») пропускается; прямые кавычки "…" — парами.
function seo_unclosed(string $s): array
{
    static $pairs = ['(' => ')', '«' => '»', '“' => '”', '„' => '“', '‹' => '›'];
    $st = [];
    foreach (mb_str_split($s) as $i => $ch) {
        $top = $st ? $st[count($st) - 1][1] : null;
        if ($ch === '"') { if ($top === '"') array_pop($st); else $st[] = [$i, '"']; continue; }
        if ($top !== null && ($ch === $top || ($top === '“' && $ch === '”') || ($top === '”' && $ch === '“'))) { array_pop($st); continue; }
        if (isset($pairs[$ch])) $st[] = [$i, $pairs[$ch]];
    }
    return $st;
}

// ===== Catalog =====
// Единый каталог в data/catalog.json (снят с vanilla.az + новые дизайны).
// Редактируется через админ-панель /admin/.
const CATALOG_FILE = __DIR__ . '/../data/catalog.json';
$CATALOG = json_decode((string)@file_get_contents(CATALOG_FILE), true) ?: ['products' => []];

$PRODUCTS = $CATALOG['products'];
foreach ($PRODUCTS as &$pp) {
    $pp['img'] = asset($pp['img']);
}
unset($pp);

$PRODUCTS_BY_SLUG = [];
foreach ($PRODUCTS as $pp) {
    $PRODUCTS_BY_SLUG[$pp['slug']] = $pp;
}

// Товары раздела: сначала список items из записи раздела (data/categories.json) в его
// порядке — так в раздел попадают торты других разделов, а сами товары не меняются;
// потом товары со своим type и те, кому этот раздел добавлен в also (так новогодние
// Cake to go стоят и в «Новогодних», и в Cake to go). Каждый торт — один раз;
// неизвестные адреса в items пропускаются. Страница товара и крошки остаются по type.
function products_of(string $type): array
{
    global $PRODUCTS, $PRODUCTS_BY_SLUG;
    $out = [];
    foreach ((array)(categories()[$type]['items'] ?? []) as $s) {
        if (is_string($s) && isset($PRODUCTS_BY_SLUG[$s]) && !isset($out[$s])) $out[$s] = $PRODUCTS_BY_SLUG[$s];
    }
    foreach ($PRODUCTS as $p) {
        if (isset($out[$p['slug']])) continue;
        if ($p['type'] === $type || in_array($type, (array)($p['also'] ?? []), true)) $out[$p['slug']] = $p;
    }
    return array_values($out);
}

// Товары, которые раздел перечисляет у себя в items: slug => [ключи разделов]
function cat_items_index(): array
{
    static $idx = null;
    if ($idx === null) {
        $idx = [];
        foreach (categories() as $k => $c) {
            foreach ((array)($c['items'] ?? []) as $s) {
                if (is_string($s) && $s !== '' && !in_array((string)$k, $idx[$s] ?? [], true)) $idx[$s][] = (string)$k;
            }
        }
    }
    return $idx;
}

// Все разделы товара: свой type, also и разделы, в чьём списке items он стоит
function product_cats(array $p): array
{
    return array_values(array_unique(array_merge(
        [(string)$p['type']],
        array_map('strval', (array)($p['also'] ?? [])),
        cat_items_index()[$p['slug']] ?? []
    )));
}

// ===== Категории каталога =====
// Четыре базовые (bento / bantik / set / ctg) повторяют структуру vanilla.az —
// их можно переименовать, но не удалить. Новые добавляются через админку и
// выводятся отдельным блоком на своей странице раздела.
const CATEGORIES_FILE = __DIR__ . '/../data/categories.json';

function categories(): array
{
    static $cats = null;
    if ($cats === null) {
        $raw = json_decode((string)@file_get_contents(CATEGORIES_FILE), true);
        $cats = [];
        foreach ($raw['categories'] ?? [] as $c) {
            if (!empty($c['key'])) $cats[$c['key']] = $c;
        }
    }
    return $cats;
}

// Обложка раздела в меню, списке разделов и плитках на главной: поле cover
// (адрес фото, задаётся в админке), иначе фото первого торта раздела
function cat_cover(string $key): string
{
    $c = categories()[$key] ?? [];
    $cover = trim((string)($c['cover'] ?? ''));
    if ($cover !== '' && is_file(__DIR__ . '/..' . '/' . ltrim($cover, '/'))) return asset($cover);
    $items = products_of($key);
    return $items ? asset($items[0]['img']) : '';
}

// Название категории на текущем языке
function cat_name(string $key): string
{
    global $lang;
    $c = categories()[$key] ?? null;
    if (!$c) return $key;
    $loc = trim((string)($c['name_' . $lang] ?? ''));
    return $loc !== '' ? $loc : (string)$c['name'];
}

// Свои категории (не базовые), закреплённые за страницей раздела
function extra_categories(string $page): array
{
    return array_values(array_filter(categories(), fn($c) => empty($c['builtin']) && ($c['page'] ?? '') === $page));
}

// Категории со своей страницей /bolme/{slug}/
function own_categories(): array
{
    return array_values(array_filter(categories(), fn($c) => ($c['page'] ?? '') === 'own'));
}

// Текст раздела на текущем языке: абзацы разделены пустой строкой
function cat_text(string $key): string
{
    global $lang;
    $c = categories()[$key] ?? [];
    $v = trim((string)($c['text_' . $lang] ?? ''));
    return $v !== '' ? $v : trim((string)($c['text'] ?? ''));
}

// Вопросы раздела на языке страницы: faq (русский; можно и faq_ru), faq_az, faq_en —
// списки {"q": …, "a": …}. Перевода нет — на этом языке блока нет: русские вопросы на
// азербайджанской странице не показываем. Ответ понимает **жирный** и [ссылки](/путь/).
function cat_faq(string $key): array
{
    global $lang;
    $c = categories()[$key] ?? [];
    $list = $c['faq_' . $lang] ?? ($lang === 'ru' ? ($c['faq'] ?? []) : []);
    $out = [];
    foreach ((array)$list as $qa) {
        $q = trim((string)(is_array($qa) ? ($qa['q'] ?? '') : ''));
        $a = trim((string)(is_array($qa) ? ($qa['a'] ?? '') : ''));
        if ($q !== '' && $a !== '') $out[] = [$q, $a];
    }
    return $out;
}

// Заголовок H1 страницы раздела: h1 (русский; можно и h1_ru), h1_az, h1_en — если
// заголовок должен отличаться от названия в меню; иначе название раздела
function cat_h1(string $key): string
{
    global $lang;
    $c = categories()[$key] ?? [];
    $v = trim((string)($c['h1_' . $lang] ?? ($lang === 'ru' ? ($c['h1'] ?? '') : '')));
    return $v !== '' ? $v : cat_name($key);
}

// Адрес категории без языковой приставки — для сравнения в роутере и карты сайта
function cat_path(array $c): string
{
    // path — если у категории закреплён адрес со старого сайта
    return $c['path'] ?? ('/bolme/' . ($c['slug'] ?? $c['key']) . '/');
}

function cat_url(array $c): string
{
    return u(cat_path($c));
}

// Ссылка на раздел по ключу. Разделы, кроме встроенных, можно удалить в админке —
// тогда ведём в общий каталог, а не роняем страницу.
function cat_link(string $key, string $fallback = '/bolme/bento-tort/'): string
{
    $c = categories()[$key] ?? null;
    if ($c && ($c['page'] ?? '') === 'own') return cat_url($c);
    // раздел показывается внутри «Бенто-тортов» или «Cake to go» — ведём туда
    return u(($c['page'] ?? '') === 'ctg' ? '/bolme/cake-to-go/' : $fallback);
}

// Превью 400×400 для карточек; если файла нет — отдаём оригинал
function thumb_url(string $img): string
{
    $t = '/assets/img/thumbs/' . basename($img);
    return is_file(__DIR__ . '/..' . $t) ? asset($t) : asset($img);
}

function product_url(array $p): string
{
    return u('/mehsul/' . $p['slug'] . '/');
}

// Локализованное отображаемое имя из WP-названия товара.
// $ctx — раздел, на странице которого показан торт (карточка, alt, разметка ItemList).
// Торт сезонного раздела (SEASONS: 8 марта, Новый год…) в чужом разделе называется
// нейтрально — «Бенто-торт «Ürək Love»», без «на 8 марта». Так же — детский торт на странице
// праздника (не «Детский бенто-торт» среди тортов к 8 Марта). Страница товара — без $ctx.
function product_name(array $p, ?string $ctx = null): string
{
    global $t, $lang;
    $title = $p['title'];
    $neutral = $ctx !== null && $ctx !== $p['type']
        && (isset(SEASONS[$p['type']]) || ($p['type'] === 'usaq' && isset(SEASONS[$ctx])));
    // kind — формат товара, если он отличается от категории (Cake to go в «8 марта»)
    switch ($p['kind'] ?? $p['type']) {
        case 'bantik':
            $rest = trim(preg_replace('/^Bento tort bantik\s*/iu', '', $title));
            return $t['p_bantik'] . ($rest !== '' ? ' «' . $rest . '»' : '');
        case 'set':
            $rest = trim(preg_replace('/^(Bento tort|Bento set)\s*/iu', '', $title));
            return $t['p_set'] . ($rest !== '' ? ' «' . $rest . '»' : '');
        case 'ctg':
            $rest = trim(preg_replace('/^Cake to go\s*[–—-]?\s*/iu', '', $title));
            return 'Cake to go' . ($rest !== '' ? ' — ' . $rest : '');
        default:
            // своя категория — берём её название в единственном числе
            $c = categories()[$p['type']] ?? null;
            if ($c && empty($c['builtin'])) {
                $label = $neutral ? $t['p_bento'] : (trim((string)($c['name_one_' . $lang] ?? $c['name_one'] ?? '')) ?: cat_name($p['type']));
                $strip = (string)($c['strip'] ?? 'Bento tort');
                $rest  = trim(preg_replace('/^' . preg_quote($strip, '/') . '\s*/iu', '', $title));
                return $label . ($rest !== '' ? ' «' . $rest . '»' : '');
            }
            $rest = trim(preg_replace('/^Bento tort\s*/iu', '', $title));
            return $t['p_bento'] . ($rest !== '' ? ' «' . $rest . '»' : '');
    }
}

// ===== Fillings photos (порядок = fl{i}_items в lang-файлах) =====
$FILLING_IMGS = [
    1 => ['fill-v-banan', 'fill-v-ciyelek', 'fill-v-visne', 'fill-v-malina', 'fill-v-karamel', 'fill-v-karamel-banan', 'fill-v-krem'],
    2 => ['fill-s-ciyelek', 'fill-s-malina', 'fill-s-visne', 'fill-s-banan', 'fill-s-karamel', 'fill-s-snikers', 'fill-s-krem'],
    3 => ['fill-r-ciyelek', 'fill-r-visne', 'fill-r-malina'],
];

function filling_img(int $sponge, int $idx): string
{
    global $FILLING_IMGS;
    $f = $FILLING_IMGS[$sponge][$idx] ?? '';
    return $f !== '' ? '/assets/img/fillings/' . $f . '.jpg' : '';
}

// Photo rows list for one sponge
function filling_rows(int $sponge): void
{
    global $t;
    echo '<div class="fill-rows">';
    foreach ($t["fl{$sponge}_items"] as $idx => $label) {
        $img = filling_img($sponge, $idx);
        echo '<span class="fr">';
        if ($img !== '') {
            echo '<img loading="lazy" src="' . e($img) . '" alt="' . e($label) . '" width="480" height="480">';
        }
        echo '<i>' . e($label) . '</i></span>';
    }
    echo '</div>';
}

// Render one product card. $cat — data-cat для фильтра плиток (ключи разделов через
// пробел), $ctx — раздел страницы, на которой стоит карточка (см. product_name()).
function product_card(array $p, bool $lazy = true, ?string $cat = null, ?string $ctx = null): void
{
    $name = product_name($p, $ctx);
    $url  = product_url($p);
    $wa   = wa_link($name, CANON_HOST . $url);
    $loading = $lazy ? 'loading="lazy"' : 'fetchpriority="high"';
    $thumb = thumb_url($p['img']);
    $srcset = $thumb !== $p['img'] ? ' srcset="' . e($thumb) . ' 400w, ' . e($p['img']) . ' 800w" sizes="(max-width:1060px) 46vw, 280px"' : '';
    echo '<article class="pcard reveal"' . ($cat !== null ? ' data-cat="' . e($cat) . '"' : '') . '>
      <a class="pcard-ph" href="' . e($url) . '" aria-label="' . e($name) . '">
        <img ' . $loading . ' decoding="async" src="' . e($thumb) . '"' . $srcset . ' alt="' . e($name) . '" width="600" height="600">
      </a>
      <div class="pcard-body">
        <h3><a href="' . e($url) . '">' . e($name) . '</a></h3>
        <div class="pcard-row">
          <span class="price">' . e($p['price']) . '</span>
          <a class="pcard-wa" href="' . e($wa) . '" target="_blank" rel="noopener" aria-label="WhatsApp">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.5 15.3L2 22l4.9-1.4A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .3-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.5.5c-.2.2-.3.4-.1.7.2.3.9 1.5 1.9 2.4 1.3 1.2 2.4 1.5 2.7 1.7.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4.1.2.1.7-.2 1.2Z"/></svg>
          </a>
        </div>
      </div>
    </article>';
}
