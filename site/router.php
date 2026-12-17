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

// Язык в адресе: /az/… и /en/…; русский — основной, живёт без приставки.
// /ru/… ведём на адрес без приставки, чтобы у страницы был один адрес.
$LANG_PREFIX = '';
if (preg_match('#^/(ru|az|en)(/.*)?$#', $uri, $lm)) {
    $rest = '/' . ltrim($lm[2] ?? '', '/\\');   // /ru//evil.com/ → /evil.com/, а не на чужой сайт
    if ($lm[1] === 'ru') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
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

// Метки товаров WooCommerce (/product-tag/…) — в подходящий раздел
if (preg_match('#^/product-tag/([^/]+)/$#', $path, $m)) {
    $tagMap = [
        'mini-tort'    => '/bolme/cake-to-go/',
        'bento-bantik' => '/bolme/bento-tort-bantik/',
    ];
    router_301(u($tagMap[$m[1]] ?? '/bolme/bento-tort/'));
}

// Подкатегории старого каталога: /bolme/bento-tort/usaq-tortlari/ и т.п.
if (preg_match('#^/bolme/bento-tort/([^/]+)/$#', $path, $m) && $m[1] !== 'page') {
    // старые адреса подкатегорий WordPress ведут на новые страницы
    $subMap = [
        'bento-bantik-tort' => '/bolme/bento-tort-bantik/',
        'usaq-tortlari'     => '/bolme/usaq-tortlari/',
    ];
    router_301(u($subMap[$m[1]] ?? '/bolme/bento-tort/'));
}
if (preg_match('#^/bolme/cake-to-go/[^/]+/$#', $path)) {
    router_301(u('/bolme/cake-to-go/'));
}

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

if (preg_match('#^/bolme/bento-tort/page/\d+/$#', $path)) {
    router_301(u('/bolme/bento-tort/'));   // каталог теперь на одной странице
}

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
    $ROUTE_SLUG = $m[1];
    require __DIR__ . '/mehsul.php';
    exit;
}

// 404
http_response_code(404);
$page = '404';
require_once __DIR__ . '/includes/config.php';
$page_title  = 'Vanilla Cake — 404';
$page_meta   = '';
$page_robots = 'noindex, follow';
require __DIR__ . '/includes/header.php';
echo '<section class="page-hero"><div class="container"><h1>404</h1><p class="lead">' . e($t['nf_text'] ?? 'Səhifə tapılmadı') . '</p>'
   . '<p style="margin-top:24px"><a class="btn btn-primary" href="' . e(u('/')) . '">' . e($t['nav_home']) . '</a></p></div></section>';
require __DIR__ . '/includes/footer.php';
