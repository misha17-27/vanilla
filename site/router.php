<?php
// Front controller: URL-структура повторяет vanilla.az (WordPress), чтобы сохранить SEO.
// Dev:  php -S 127.0.0.1:8123 -t site site/router.php
// Prod: Apache + .htaccess переписывает все не-файловые запросы сюда.

$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$reqPath = $uri;                     // как запросили, с приставкой языка и без правок
// Обратные слэши — в обычные, в начале — один слэш. Иначе «/\data/orders.json» проходил мимо
// запрета служебных папок, а «//evil.com/» в Location браузер понял бы как другой сайт.
// Сам адрес с такими знаками ниже переадресуется на чистый ($reqPath остаётся как был).
$uri = '/' . ltrim(str_replace('\\', '/', $uri), '/');

// Служебные каталоги и скрытые файлы наружу не отдаём
if (preg_match('#^/(uploads/ratelimit|data|includes|lang|content)[. ]*(/|$)#i', $uri) || str_contains($uri, '/.')) {
    http_response_code(404);
    exit;
}

// Под php -S: существующие файлы отдаёт сам сервер
if (php_sapi_name() === 'cli-server') {
    $file = __DIR__ . $uri;
    if ($uri !== '/' && is_file($file)) {
        return false;
    }
}

// sitemap
if ($uri === '/sitemap.php') {
    header('Location: /sitemap.xml', true, 301);
    exit;
}
if ($uri === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    exit;
}

// админ-панель: /admin, /admin/products, /admin/settings …
if ($uri === '/admin' || str_starts_with($uri, '/admin/')) {
    if (!preg_match('#^/admin/assets/#', $uri)) {
        require __DIR__ . '/admin/index.php';
        exit;
    }
}

// Русские адреса товаров старого сайта (WPML), у которых был свой слаг: пары взяты из
// таблицы переводов WordPress (icl_translations). /ru/mehsul/<ключ>/ ведём сразу на этот торт.
const RU_OLD_PRODUCTS = [
    'bento-tort'                                       => 'bento-tort-ag-ayi',
    'bento-tort-begemot'                               => 'bento-tort-beqemot',
    'bento-tort-grass-2'                               => 'bento-tort-lion',      // только /ru/: у нас grass-2 — другой торт
    'bento-tort-grass-3'                               => 'bento-tort-grass-2',
    'bento-tort-happy-birthday-4-xbento-tort-cat-copy' => 'bento-tort-happy-birthday-4-x',
    'bento-tort-lyubim'                                => 'bento-tort-sevgilim',
    'bento-tort-lyubvi'                                => 'bento-tort-sevgi',
    'bento-tort-serdechki'                             => 'bento-tort-urek-2',
    'bento-tort-serdtse'                               => 'bento-tort-urek',
    'bento-tort-ty-luchshe-vseh'                       => 'bento-tort-sen-hamidan-yaxsisan',
    'bento-tort-vinni-puh'                             => 'bento-tort-vinni-pux',
];

// Язык в адресе: /az/… и /en/…; русский — основной, живёт без приставки.
// /ru/… ведём на адрес без приставки, чтобы у страницы был один адрес.
$LANG_PREFIX = '';
if (preg_match('#^/(ru|az|en)(/.*)?$#', $uri, $lm)) {
    $rest = '/' . ltrim($lm[2] ?? '', '/\\');   // /ru//evil.com/ → /evil.com/, а не на чужой сайт
    if ($lm[1] === 'ru') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        if (preg_match('#^/mehsul/([a-z0-9_-]+)/?$#i', $rest, $rm) && isset(RU_OLD_PRODUCTS[strtolower($rm[1])])) {
            $rest = '/mehsul/' . RU_OLD_PRODUCTS[strtolower($rm[1])] . '/';
        }
        header('Location: ' . $rest . ($qs !== '' ? '?' . $qs : ''), true, 301);
        exit;
    }
    $LANG_PREFIX  = $lm[1];
    $FORCE_LANG   = $lm[1];
    $uri = $rest;
}

// Старый вид ?lang=xx — переводим на адрес с приставкой
if (isset($_GET['lang']) && in_array($_GET['lang'], ['ru', 'az', 'en'], true)) {
    $qs = $_GET;
    $to = $qs['lang'];
    unset($qs['lang']);
    $tail = $qs ? '?' . http_build_query($qs) : '';
    header('Location: ' . ($to === 'ru' ? '' : '/' . $to) . $uri . $tail, true, 301);
    exit;
}

// нормализуем завершающий слэш; адреса с расширением оставляем как есть
$isFileUri = (bool)preg_match('~\.[a-z0-9]{2,5}$~i', $uri);
$path = ($uri === '/' || $isFileUri) ? $uri : rtrim($uri, '/') . '/';
$pfx  = $LANG_PREFIX !== '' ? '/' . $LANG_PREFIX : '';
$isGet = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
// Все адреса сайта в нижнем регистре: /MEHSUL/Love/ → /mehsul/love/ (иначе копии страниц).
// Коды %D0%B0 не трогаем: это те же символы, а не заглавные буквы.
$lcPath = $isFileUri ? $path : (string)preg_replace_callback('/%[0-9A-Fa-f]{2}|[^%]+/', fn($m) => $m[0][0] === '%' ? $m[0] : strtolower($m[0]), $path);
// Хвосты архивов старого WordPress: /tortlar/page/3/, /product-tag/mini-tort/feed/, а за ними
// иногда мусорный сегмент из значков шрифта темы (%EE%85%8D…26). Постраничных архивов и лент
// у нас нет — срезаем хвост сразу, в том же переходе, что убирает ?per_page=… и чинит регистр;
// куда вести сам раздел (/tortlar/ → /bolme/bento-tort/), решают правила ниже.
if (!$isFileUri) {
    do {
        $prevPath = $lcPath;
        $lcPath = (string)preg_replace('#^(.*/)(?:%e[ef]%[0-9a-f]{2}%[0-9a-f]{2})+[^/]*/$#i', '$1', $lcPath);
        $lcPath = (string)preg_replace('#^(.*/)(?:page/\d+|feed|amp)/$#', '$1', $lcPath);
    } while ($lcPath !== $prevPath);
}

// Публичная часть работает без параметров: единственный, что мы понимаем, — lang,
// и он обработан выше. Всё остальное (?p=, ?s=, ?add-to-cart=, ?orderby= и прочее
// наследие WordPress) уводим на чистый адрес, чтобы не плодить копии страниц.
// Исключение — метки рекламы и аналитики (utm_*, gclid, fbclid…): с ними страница
// открывается как есть, а canonical и так указывает на адрес без параметров.
const TRACK_RE = '/^(utm_[a-z_]+|gad_[a-z_]+|gclid|gclsrc|gbraid|wbraid|dclid|fbclid|srsltid|yclid|ysclid|msclkid|ttclid|twclid|igshid|igsh|_openstat|_ga|_gl|mc_cid|mc_eid)$/i';
// Поиск по каталогу (/axtaris/) — единственная страница со своими параметрами:
// q — запрос, json=1 — короткий ответ для подсказок в шапке. Их не отбрасываем, в том
// числе на /AZ/axtaris/ и /RU/axtaris/ (приставку в другом регистре выше не узнали).
$ownKeys = preg_match('#^(?:/(?:az|en|ru))?/axtaris/$#', $lcPath) ? ['q', 'json'] : [];
$keepKey = fn($k) => in_array((string)$k, $ownKeys, true) || preg_match(TRACK_RE, (string)$k);
$qsKeys = array_keys($_GET);
$onlyTracking = $qsKeys && !array_filter($qsKeys, fn($k) => !$keepKey($k));
if (($_SERVER['QUERY_STRING'] ?? '') !== '' && $isGet && !$onlyTracking) {
    // убираем только лишнее, метки рекламы оставляем; сразу в нижний регистр — без второго перехода
    $keep = array_filter($_GET, $keepKey, ARRAY_FILTER_USE_KEY);
    header('Location: ' . $pfx . $lcPath . ($keep ? '?' . http_build_query($keep) : ''), true, 301);
    exit;
}
// Переадресация внутри сайта: метки рекламы переносим на новый адрес, иначе визит
// в аналитике теряет источник (реклама, Instagram), а Google Ads — gclid.
$TRACK_QS = ($onlyTracking && ($_SERVER['QUERY_STRING'] ?? '') !== '') ? '?' . $_SERVER['QUERY_STRING'] : '';
function router_301(string $to): void
{
    global $TRACK_QS;
    header('Location: ' . $to . (str_starts_with($to, '/') ? $TRACK_QS : ''), true, 301);
    exit;
}

if ($isGet && !$isFileUri && $lcPath !== $path) {
    router_301($pfx . $lcPath);
}

// У страницы один адрес: со слэшем на конце и с приставкой языка. Без этого
// /az/konstruktor уводило на русскую версию, а /bolme/xxx открывалось и со
// слэшем, и без — двумя копиями одной страницы.
if ($isGet && !$isFileUri && $pfx . $path !== $reqPath) {
    router_301($pfx . $path);
}

// Спам-страницы, оставшиеся от WordPress: убираем из индекса совсем
if (preg_match('#^/melbet-#i', $path)) {
    http_response_code(410);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "410 Gone";
    exit;
}

// Старые карты сайта (sitemap_index.xml и файлы Yoast) — на нашу
if (preg_match('#^/(sitemap_index|page-sitemap|product-sitemap|product_cat-sitemap|product_tag-sitemap|pa_[a-z]+-sitemap)\.xml$#i', $uri)) {
    header('Location: /sitemap.xml', true, 301);
    exit;
}

// Короткие адреса под поводы — для ссылок в Instagram, рекламе и на визитках.
// Ведут в подходящий раздел и сохраняют язык: /az/ad-gunu-tortu/ -> /az/bolme/...
$shortcuts = [
    '/ad-gunu-tortu/'   => '/bolme/bento-tort/',
    '/1-yas-tortu/'     => '/bolme/usaq-tortlari/',
    '/korporativ-tort/' => '/bolme/cake-to-go/',
];
if (isset($shortcuts[$path])) {
    $pfx = $LANG_PREFIX !== '' ? '/' . $LANG_PREFIX : '';
    router_301($pfx . $shortcuts[$path]);
}

// 301-редиректы со старых WP-адресов, которые мы не переносим
$redirects = [
    '/tortlar/'      => '/bolme/bento-tort/',
    '/video/'        => 'https://www.instagram.com/vanilla_cake_az/',
    '/instagram/'    => '/',
    '/my-account/'   => '/',
    '/cart/'         => '/',
    '/checkout/'     => '/',
    '/track-order/'  => '/',
    '/wishlist/'     => '/',
];
if (isset($redirects[$path])) {
    // свои адреса — с той же языковой приставкой: /az/tortlar/ → /az/bolme/bento-tort/
    router_301(str_starts_with($redirects[$path], '/') ? $pfx . $redirects[$path] : $redirects[$path]);
}
foreach (['/biskvit/', '/terkib/', '/olcu/'] as $prefix) {
    if (strpos($path, $prefix) === 0) {
        router_301($pfx . '/terkibler/');
    }
}

// Страницы категорий каталога: адрес берём из самой категории
require_once __DIR__ . '/includes/config.php';
foreach (categories() as $catKey => $catRow) {
    if (($catRow['page'] ?? '') === 'own' && cat_path($catRow) === $path) {
        $CAT_KEY = $catKey;
        require __DIR__ . '/category.php';
        exit;
    }
}

// Метки товаров WooCommerce (/product-tag/…) — в подходящий раздел.
// У русских копий меток (WPML) на конце -ru: /ru/product-tag/mini-tort-ru/.
if (preg_match('#^/product-tag/(?:([^/]+)/)?#', $path, $m)) {
    $tag = preg_replace('/-ru$/', '', $m[1] ?? '');
    $tagMap = [
        'mini-tort'    => '/bolme/cake-to-go/',
        'bento-bantik' => '/bolme/bento-tort-bantik/',
    ];
    // «month-cake», «10-months», «3-years» — торты на возраст малыша
    $to = $tagMap[$tag] ?? (preg_match('/month|year/', $tag) ? '/bolme/usaq-tortlari/' : '/bolme/bento-tort/');
    router_301(u($to));
}

// Есть ли у нас раздел с таким адресом (свои страницы категорий)
$ownCatPath = function (string $p): bool {
    foreach (categories() as $c) {
        if (($c['page'] ?? '') === 'own' && cat_path($c) === $p) {
            return true;
        }
    }
    return false;
};

// маршруты
$routes = [
    '/'                    => 'index.php',
    '/bolme/bento-tort/'   => 'bento.php',
    '/bolme/cake-to-go/'   => 'cake-to-go.php',
    '/terkibler/'          => 'fillings.php',
    '/reyler/'             => 'reviews.php',
    '/konstruktor/'        => 'konstruktor.php',
    '/haqqimizda/'         => 'about.php',
    '/faq/'                => 'faq.php',
    '/elaqe/'              => 'contact.php',
    '/tort-catdirilmasi/'  => 'delivery.php',   // доставка по Баку и заказ из другой страны
    '/axtaris/'            => 'search.php',
];

if (isset($routes[$path])) {
    require __DIR__ . '/' . $routes[$path];
    exit;
}

// Блог: список статей и сами статьи. Несуществующая статья — обычная 404
if ($path === '/blog/') {
    require __DIR__ . '/blog.php';
    exit;
}
if (preg_match('#^/blog/([a-z0-9-]+)/$#', $path, $m)) {
    require_once __DIR__ . '/includes/blog.php';
    if (blog_post($m[1])) {
        $ROUTE_SLUG = $m[1];
        require __DIR__ . '/blog-post.php';
        exit;
    }
}

if (preg_match('#^/mehsul/([a-z0-9_-]+)/$#i', $path, $m)) {
    // Старый русский слаг без /ru/ (Google мог запомнить его уже после нашей переадресации)
    // — на тот же торт, но только если товара с таким адресом у нас нет.
    $slugLc = strtolower($m[1]);
    if (!isset($PRODUCTS_BY_SLUG[$slugLc]) && isset(RU_OLD_PRODUCTS[$slugLc])) {
        router_301(u('/mehsul/' . RU_OLD_PRODUCTS[$slugLc] . '/'));
    }
    $ROUTE_SLUG = $m[1];
    require __DIR__ . '/mehsul.php';
    exit;
}

// Адреса старого каталога. Сами разделы (/bolme/bento-tort/, /bolme/usaq-tortlari/ …) уже
// открылись выше, сюда доходит только то, чего у нас нет:
//  - подразделы: /bolme/bento-tort/usaq-tortlari/, /bolme/bento-tort/boy-or-girl/, /bolme/cake-to-go/x/;
//  - /product-category/… — база WooCommerce по умолчанию;
//  - русские копии WPML с -ru на конце: /ru/bolme/bento-tort-ru/usaq-tortlari-ru/;
//  - бывшие разделы (десерты, «для женщин» …) и голые /bolme/, /product-category/.
if (preg_match('#^/(?:bolme|product-category)/(?:([^/]+)/)?(?:([^/]+)/)?#', $path, $m)) {
    $deRu  = fn(string $s): string => (string)preg_replace('/-ru$/', '', $s);
    $top   = $deRu($m[1] ?? '');
    $sub   = $deRu($m[2] ?? '');
    $known = fn(string $p): bool => isset($routes[$p]) || $ownCatPath($p);
    $oldCats = [
        'desertler'             => '/bolme/cake-to-go/',
        'xanimlar-ucun-tortlar' => '/bolme/8-mart-tortlari/',
        'nisan-tortlari'        => '/bolme/14-fevral-tortlari/',
        'kisiler-ucun-tortlar'  => '/bolme/bento-tort/',
        'bento-bantik-tort'     => '/bolme/bento-tort-bantik/',
    ];
    $pick = fn(string $s): ?string => $s === '' ? null
        : ($oldCats[$s] ?? ($known('/bolme/bento-tort-' . $s . '/') ? '/bolme/bento-tort-' . $s . '/'
        : ($known('/bolme/' . $s . '/') ? '/bolme/' . $s . '/' : null)));
    // подраздел бенто-тортов ищем по своему имени, иначе ведём в сам раздел
    $to = ($top === 'bento-tort' ? $pick($sub) : null) ?? $pick($top) ?? '/bolme/bento-tort/';
    router_301(u($to));
}

// Одиночный адрес, совпавший с товаром, статьёй или разделом (/bento-tort-urek/, /kebin-tortu/,
// /usaq-tortlari/), и пара очевидных имён — туда, где это теперь живёт.
if (!$isFileUri && preg_match('#^/([a-z0-9-]+)/$#', $path, $m)) {
    $aliases = [
        'bento-tort' => '/bolme/bento-tort/', 'cake-to-go' => '/bolme/cake-to-go/', 'mehsul' => '/bolme/bento-tort/',
        'shop'       => '/bolme/bento-tort/', 'katalog'    => '/bolme/bento-tort/', 'catalog' => '/bolme/bento-tort/',
        'menu'       => '/bolme/bento-tort/', 'about'      => '/haqqimizda/',
        'contact'    => '/elaqe/',            'contacts'   => '/elaqe/',            'delivery' => '/tort-catdirilmasi/',
    ];
    $to = $aliases[$m[1]] ?? (isset($PRODUCTS_BY_SLUG[$m[1]]) ? '/mehsul/' . $m[1] . '/' : null);
    if ($to === null && $ownCatPath('/bolme/' . $m[1] . '/')) {
        $to = '/bolme/' . $m[1] . '/';
    }
    if ($to === null) {
        require_once __DIR__ . '/includes/blog.php';
        $to = blog_post($m[1]) ? '/blog/' . $m[1] . '/' : null;
    }
    if ($to !== null) {
        router_301(u($to));
    }
}

// Остальные одиночные адреса вида /какой-то-текст/, а также /category/…, /author/…, /tag/… —
// записи и архивы старого WordPress. Все такие адреса, что видит Google, — спам, оставшийся
// после взлома (казино, ставки). Отвечаем 410 «удалено навсегда»: такие страницы Google
// убирает из индекса быстрее, чем с 404. Посетитель видит ту же страницу «не найдено».
// Голые /mehsul/, /blog/ и служебные папки — обычная 404.
$gone = !$isFileUri && !preg_match('#^/(?:mehsul|blog|assets|uploads|admin)/$#', $path)
    && (preg_match('#^/[^/]+/$#', $path) || preg_match('#^/(?:category|author|tag)/#', $path));

// 404
http_response_code($gone ? 410 : 404);
$page = '404';
require_once __DIR__ . '/includes/config.php';
$page_title  = 'Vanilla Cake — 404';
$page_meta   = '';
$page_robots = 'noindex, follow';
require __DIR__ . '/includes/header.php';
echo '<section class="page-hero"><div class="container"><h1>404</h1><p class="lead">' . e($t['nf_text'] ?? 'Səhifə tapılmadı') . '</p>'
   . '<p style="margin-top:24px"><a class="btn btn-primary" href="' . e(u('/')) . '">' . e($t['nav_home']) . '</a></p></div></section>';
require __DIR__ . '/includes/footer.php';
